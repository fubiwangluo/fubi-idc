# 上下游对接（智简魔方云 / V10 / 魔方财务）

本系统作为下游代理商，向上游采购商品并完成开通、续费、暂停、恢复与删除。
首批接入：

- **智简魔方财务系统（ZJMF）**
- **智简魔方 V10**
- **智简魔方云（mf_cloud）**

## 关于魔方云

魔方云本身就是一套 V10 业务系统，直连时使用与 V10 相同的接口：

- 鉴权 `POST /api/v1/auth`
- 商品列表 `GET /api/v1/product`
- 商品详情 `GET /api/v1/product/{id}?mode=sync&self_defined_field_sync_all=1`
- 分组 `GET /api/v1/group/product`
- 购物车/结算/支付 `console/v1/cart`、`console/v1/cart/settle`、`console/v1/credit`、`console/v1/pay`
- 主机详情/电源 `console/v1/mf_cloud/{id}`、`console/v1/mf_cloud/{id}/{action}`
- 续费 `console/v1/host/{id}/renew`、删除 `console/v1/refund`

与普通 V10 商品的区别在于，魔方云商品的购买配置位于详情 `other_params` 中：

| 配置 | 说明 |
| --- | --- |
| `duration` | 可选周期与周期价（`num` + `unit` + `price` + `price_factor`） |
| `data_center` | 数据中心（国家/城市/区域） |
| `line` | 线路（`bill_type` 区分带宽/流量，`defence_enable`/`ip_enable` 等） |
| `option` | 规格与资源项：`rel_type` 0=CPU、1=内存、2=带宽、3=流量、4=防御、5=IPv4、6=系统盘、7=数据盘、9=IPv6、10=GPU、13=线路规格 |
| `image` / `image_group` | 操作系统镜像与分组 |
| `price` | 计价表（`duration_id` + `rel_type` + `rel_id` + `price`） |

`CloudClient` 会把上述配置转换为前台购买弹窗可渲染的选项：

- 数据中心、线路、规格、系统盘/数据盘、操作系统使用下拉选择；
- CPU、内存、带宽、流量、防御、IP、GPU 使用数量输入；
- 自定义字段（`self_defined_field`）追加为文本/下拉项。

同步商品时只使用商品列表的价格与周期；上架后打开购买弹窗才拉取商品详情并缓存
购买选项，避免同步阶段对每个商品都发一次详情请求。

### 两种对接方式

1. **直连魔方云**：供应商类型选「智简魔方云」，填魔方云站点根地址与具备代理权限的
   API 账号/密钥。适合魔方云已开放 `/api/v1` 的版本（3.7.2 / 3.8.0 均使用该契约）。
2. **经魔方财务中转**：先把魔方云接入魔方财务，再用「魔方财务」类型对接。财务系统
   会把魔方云商品导出为 `local_proxy` 商品，本系统按财务接口同步。

两种方式最终同步到的都是魔方云商品，区别只是中间是否经过财务系统。


## 1. 代码结构

```
app/service/
├── MofangService.php           上游客户端门面，按 type 选择驱动
├── upstream/
│   ├── BaseClient.php          鉴权、HTTP、周期换算、错误归一化
│   ├── FinanceClient.php       魔方财务驱动
│   └── V10Client.php           智简魔方 V10 驱动
├── MarkupService.php           百分比/固定值加价，三级覆盖
├── ProductSyncService.php      分组/商品同步、批量定价、上下架
└── ProvisioningService.php     开通、续费、暂停、恢复、删除
```

## 2. 数据库

一次性执行：

```bash
mysql -uroot fubi < docs/sql/20261026_upstream.sql
```

新增/变更：

- `fa_suppliers`：汇率、取价方式、默认/续费加价、同步开关、最近同步时间等
- `fa_product_groups`：上游分组 + 本地自定义分组、前台分类、分组级加价
- `fa_products`：上游分组/周期/代理价、三级加价、锁价、各周期价、本地周期总价（`cycle_price`）、原始数据、同步状态
- `fa_orders` / `fa_invoices`：上游订单号、账单号、上游状态、同步错误
- `fa_services`：上游订单/账单号、同步状态与错误、最近同步时间
- 新增权限：`supplier.manage`、`supplier.sync`、`product.price.manage`

## 3. 后台使用

1. 进入 **后台 → 上游供应商 → 新增供应商**。
2. 选择类型：
   - 魔方财务：接口地址填财务系统站点根地址，API 账号/密钥来自财务后台 API 管理。
   - 智简魔方 V10：接口地址填 V10 站点根地址，API 账号/密钥使用可代理商品的客户账号。
3. 保存后点 **测试连接**，确认能读到商品。
4. 进入供应商详情，点 **立即同步**：
   - 同步分组（财务系统按商品 `gid` 归并，V10 使用官方分组接口）
   - 同步商品，新商品默认 **下架**
5. 在供应商详情里：
   - 修改分组名称、前台分类、分组加价
   - 单商品设置加价或直接填售价（填售价即锁价，后续同步不覆盖）
   - 批量上架/下架、批量归组、批量加价
   - **重算价格** 按当前规则覆盖未锁价商品
6. 供应商开启 **支付后自动开通/续费** 后，本地账单支付成功会自动向上游下单并支付。

## 4. 定价规则

```
月成本 = 上游周期价 / 周期月数 × 汇率
售价   = 月成本 × (1 + 百分比/100)   或   月成本 + 固定值
```

优先级：**商品 > 分组 > 供应商**。

- 百分比与固定值都支持，新购与续费可分别设置。
- 商品直接填写售价时 `price_locked=1`，同步与批量重算都不会覆盖。
- 上游周期不是月付时（季付/年付/十年付等），会先折算成月成本再展示。

## 5. 上游接口（已按官方实现核对）

### 魔方财务

| 动作 | 接口 |
| --- | --- |
| 鉴权 | `POST /zjmf_api_login` |
| 商品列表 | `GET /api/product/list` |
| 商品详情 | `GET /api/product/{id}?price_basis=agent` |
| 加入购物车 | `POST /cart/add_to_shop` |
| 结算 | `POST /cart/settle` |
| 支付 | `POST /apply_credit`，失败回退 `POST /apply_credit_limit` |
| 续费 | `POST /host/renew` |
| 暂停/恢复 | `POST /provision/default`（`func=suspend/unsuspend`） |
| 删除 | `POST /host/cancel` |

> 财务系统 `apply_credit` 返回 `status=1001` 才表示扣款成功，`status=200` 表示失败，
> 驱动层已按此处理。

### 智简魔方 V10

| 动作 | 接口 |
| --- | --- |
| 鉴权 | `POST /api/v1/auth` |
| 商品列表 | `GET /api/v1/product` |
| 分组商品 | `GET /api/v1/group/product` |
| 商品详情 | `GET /api/v1/product/{id}?price_basis=agent` |
| 加入购物车 | `POST /console/v1/cart` |
| 结算 | `POST /console/v1/cart/settle` |
| 占用余额 | `POST /console/v1/credit` |
| 支付 | `POST /console/v1/pay`（`gateway=credit`） |
| 续费 | `POST /console/v1/host/{id}/renew` |
| 暂停/恢复 | `POST /console/v1/host/{id}/module/suspend|unsuspend` |
| 删除 | `POST /console/v1/refund` |

## 6. 订单与续费链路

```
客户下单 → 本地订单/账单（零售价）
        → 余额支付/后台确认收款
        → onInvoicePaid()
        → 创建本地服务
        → ProvisioningService::provision()
        → 上游下单 + 上游余额支付
        → 回写 upstream_host_id / upstream_order_id / upstream_invoice_id
```

续费：

```
客户续费 → 本地续费账单 → 支付
        → 本地到期时间延长
        → ProvisioningService::renewUpstream()
        → 上游续费 + 上游余额支付
```

同步失败不会回滚本地支付，但会写 `fa_services.sync_status=failed` 与
`sync_error`，后台可手动重试「开通」，或到上游处理后重新同步。

## 7. 周期、配置项与实时报价

上游商品不一定只有一个周期，也不一定只有一个固定价格。购买流程分三步：

1. `GET /api/products/{id}/options`
   读取上游 `cart/set_config`，返回：
   - `cycles`：可用周期与本地价（月付/季付/半年/年付/两年付…）
   - `options`：配置项，`kind` 分为
     - `select`：单选（区域、内存、网络类型、快照数量…）
     - `quantity`：数量型（带宽 Mbps、IP 个数、数据盘 G），提交的是数量而非子项 ID
     - `grouped`：分组下拉（操作系统 → Debian/Ubuntu 下的具体版本）
   - `host` / `password`：上游是否需要主机名与密码
   结果缓存 10 分钟。
2. `POST /api/products/{id}/quote`
   把当前周期与配置提交到上游 `cart?action=ordersummary`，拿到上游实际金额，
   再套用本地加价规则，返回 `local_unit_total` / `local_total`（含数量）。
   上游不可用时自动回退到本地已存周期价，`source` 字段标识来源（`upstream` / `stored`）。
3. `POST /api/orders`
   下单前会再算一次报价，账单金额以报价为准；所选配置、主机名、密码一并存入
   订单项与服务记录，自动开通时透传给上游 `cart/add_to_shop`。

> 数量型配置项必须传数量（例如 `configoption[带宽ID]=30`）。
> 如果误传子项 ID，上游会把 ID 当数量计算，价格会虚高数十倍。

## 8. 客户中心资源操作（快照 / 备份 / 安全组）

服务详情页（`/account/services/{id}`）的「快照与备份」「安全组」按需加载，
后端入口：

| 动作 | 本地接口 |
| --- | --- |
| 读取快照/备份/安全组 | `GET /account/services/{id}/storage?group_id=` |
| 快照创建/恢复/删除 | `POST /account/services/{id}/storage`（`action=snapshot_*`） |
| 备份创建/恢复/删除 | `POST /account/services/{id}/storage`（`action=backup_*`） |
| 安全组创建/绑定/解绑/删除 | `POST /account/services/{id}/storage`（`action=sg_*`） |
| 安全组规则增删 | `POST /account/services/{id}/storage`（`action=sg_rule_*`） |

驱动层统一在 `BaseClient` 定义方法，`V10Client` / `CloudClient` / `FinanceClient`
分别实现：

### 智简魔方云 / V10

| 动作 | 接口 |
| --- | --- |
| 快照列表/创建 | `GET|POST console/v1/mf_cloud/{host}/snapshot` |
| 恢复/删除快照 | `POST console/v1/mf_cloud/{host}/snapshot/restore`、`DELETE .../snapshot/{id}` |
| 备份列表/创建 | `GET|POST console/v1/mf_cloud/{host}/backup` |
| 恢复/删除备份 | `POST console/v1/mf_cloud/{host}/backup/restore`、`DELETE .../backup/{id}` |
| 安全组列表/创建 | `GET|POST console/v1/security_group`（带 `host_id`） |
| 删除安全组 | `DELETE console/v1/security_group/{id}?host_id=` |
| 绑定/解绑主机 | `POST|DELETE console/v1/security_group/{id}/host/{hostId}` |
| 规则列表/创建 | `GET|POST console/v1/security_group/{id}/rule` |
| 规则删除 | `DELETE console/v1/security_group/rule/{ruleId}?host_id=` |

### 魔方财务

3.8.0 财务系统对 mf_cloud 商品开放了本地代理接口，快照/备份走
`local_proxy/host/mf_cloud/{hostId}/...`；安全组与 V10 一样走
`console/v1/security_group`。旧版本未开放时自动回退到 `provision/default`：

| 动作 | 接口 |
| --- | --- |
| 快照列表/创建 | `GET|POST local_proxy/host/mf_cloud/{host}/snapshot` |
| 恢复/删除快照 | `POST .../snapshot/restore`、`DELETE .../snapshot/{id}` |
| 备份列表/创建 | `GET|POST local_proxy/host/mf_cloud/{host}/backup` |
| 恢复/删除备份 | `POST .../backup/restore`、`DELETE .../backup/{id}` |
| 安全组列表/创建 | `GET|POST console/v1/security_group`（带 `host_id`） |
| 删除安全组 | `DELETE console/v1/security_group/{id}?host_id=` |
| 绑定/解绑主机 | `POST|DELETE console/v1/security_group/{id}/host/{hostId}` |
| 规则列表/创建 | `GET|POST console/v1/security_group/{id}/rule` |
| 规则删除 | `DELETE console/v1/security_group/rule/{ruleId}?host_id=` |

旧版本回退参数：

| 动作 | provision/default 参数 |
| --- | --- |
| 快照列表/创建/恢复/删除 | `func=snapshot|snapshot_create|snapshot_restore|snapshot_delete` |
| 备份列表/创建/恢复/删除 | `func=backup|backup_create|backup_restore|backup_delete` |
| 安全组/规则 | `func=security_group*` |

> 如果实例不是魔方云主机，财务上游会返回 `local_proxy_host_not_found`，
> 页面会提示「该实例不是魔方云主机，上游未开放快照/备份功能」，不影响其他功能。

## 9. 当前限制


- **财务系统分组名称**：财务 API 不返回分组名称，只能按 `gid` 归并，后台可手动改名。
- **上游支付**：自动开通要求上游代理商账户有余额或信用额度；余额不足时上游订单会保持未支付，
  本地记录失败原因，不会重复扣本地客户款。
- **V10 实时报价**：V10 暂未提供独立询价接口，报价会回退到本地已存周期价
  （`source=stored`），财务系统则走真实上游询价。
- **商品列表价**：列表/卡片显示的是该商品的最小周期基础价（起价），
  实际下单金额以购买弹窗内的实时报价为准。
- **报价缓存**：同一商品同配置的报价缓存 60 秒，避免频繁请求上游。
