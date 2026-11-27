# 魔方云（mf_cloud）接入指南

本文说明本系统（伏笔云 Fubi）作为下游代理商接入**智简魔方云**的三种方式、后台配置步骤，
以及下单 / 开通 / 续费链路的接口对照。

参考：官方文档 <https://docs.idcsmart.com/docs>、财务系统 3.8.0 的 `servers/mf_cloud` 插件、
V10（10.7.2）的 `plugins/server/mf_cloud` 模块。

---

## 一、三种接入方式怎么选

| 方式 | 适用场景 | 供应商类型 | 说明 |
| --- | --- | --- | --- |
| **魔方云直连** | 魔方云已开放 `/api/v1`、`console/v1` | `cloud` | 本系统直接调魔方云接口，链路最短 |
| **V10 中转** | 上游是智简魔方 V10 业务系统，代理了魔方云商品 | `v10` | 走 V10 的 `api/v1` + `console/v1`，商品是 mf_cloud 模块 |
| **财务中转** | 上游是魔方财务，且财务已接入魔方云 | `finance` | 财务把魔方云商品导出为 local_proxy 商品，本系统按财务接口同步 |

> 三种方式最终拿到的都是同一套魔方云商品（区域/线路/规格/镜像/计价表），
> 区别只是中间多一层系统。选择时按「你实际拿到的上游地址」来定，不要混用。

---

## 二、后台配置步骤

### 1. 新增供应商

后台 → **上游供应商 → 新增供应商**：

| 字段 | 填法 |
| --- | --- |
| 供应商名称 | 自定义，如「XX云」 |
| 上游类型 | 按上表选择 `cloud` / `v10` / `finance` |
| 接口地址 | 上游站点根地址，如 `https://cloud.example.com`，**不要带 `/api`** |
| API 账号 / 密钥 | 上游「API 管理」里创建，账号需具备**代理商**权限 |
| 结算币种 / 汇率 | 上游结算币种，汇率用于折算人民币 |
| 取价方式 | 代理价（推荐）/ 标准价 |
| 加价规则 | 新购与续费可分别设置百分比或固定值 |
| 支付后自动开通 | 建议开启 |

保存后点卡片上的 **连接测试**。

预期结果：

- 魔方云直连：提示「连接成功，可代理商品 N 个（魔方云商品 M 个）」
- V10：提示「连接成功」，商品数 > 0
- 财务：提示「连接成功」，商品数 > 0

### 2. 同步商品

供应商详情 → **立即同步**：

- 「同步分组+商品」：首次建议全量
- 新同步进来的商品默认**下架**，确认价格后再上架

也可以在 **批量上架商品（/admin/shelf）** 里按分组勾选上架，上架时统一设置加价。

### 3. 定价与上架

- 商品售价 = 上游周期价 ÷ 周期月数 × 汇率 × (1 + 加价%)
- 优先级：商品 > 分组 > 供应商
- 商品直接填写售价后即「锁价」，后续同步不会覆盖

### 4. 商品配置项

前台商品卡点「立即购买」会读取上游真实购买选项（区域、操作系统、CPU、内存、磁盘、
带宽、IP、数据盘、主机名规则等），并按上游 `qty_minimum / qty_maximum / qty_stage` 校验，
越界值会被自动收敛。

---

## 三、接口对照

### 魔方云直连 / V10（同一套）

| 动作 | 接口 | 关键参数 |
| --- | --- | --- |
| 鉴权 | `POST /api/v1/auth` | `username`、`password`，返回 JWT |
| 商品列表 | `GET /api/v1/product` | — |
| 商品详情 | `GET /api/v1/product/{id}?mode=sync&self_defined_field_sync_all=1` | 取 `other_params` |
| 分组 | `GET /api/v1/group/product` | — |
| 购物车清空 | `DELETE /console/v1/cart` | — |
| 加入购物车 | `POST /console/v1/cart` | `product_id`、`qty`、`config_options`、`customfield`、`host`、`password` |
| 结算 | `POST /console/v1/cart/settle` | `positions: [0]` |
| 余额抵扣 | `POST /console/v1/credit` | `id`（订单ID）、`use: 1` |
| 支付 | `POST /console/v1/pay` | `id`、`gateway: credit` |
| 续费 | `POST /console/v1/host/{id}/renew` | `billing_cycle`（英文周期，如 `monthly` / `annually`） |
| 开关机等 | `POST /console/v1/mf_cloud/{id}/{on|off|reboot|hard_off|hard_reboot|vnc|reinstall|reset_password|rescue|rescue/exit}` | — |

## VNC 控制台

VNC 采用「应用缓存 + 本站页面」方式，和 10.7.2 / 3.8.0 一致：

1. 打开控制台时调用上游 VNC 接口，拿到 `vnc_url` 和密码。
2. 把 VNC 上下文和临时 token 写入应用缓存 `fubi_vnc_{service_id}`，有效期 10 分钟。
3. 返回本站页面 `/account/services/{id}/vnc-page?tmp_token=...`。
4. 页面校验 token 后服务端渲染 noVNC，浏览器直接连接上游 VNC WebSocket。

不再使用独立中转进程和 `storage/vnc` token 文件，`storage` 目录保持 750 即可。上游 WebSocket 地址会出现在 noVNC 页面源码中（10.7.2 / 3.8.0 也是这样）；如果要求页面源码也不出现上游地址，需要额外运行一个以 www 用户启动的本地 WebSocket 中转。
| 暂停/恢复 | `POST /console/v1/host/{id}/module/suspend`、`.../unsuspend` | — |
| 删除 | `POST /console/v1/refund` | `host_id`、`type: Immediate` |
| 主机详情 | `GET /console/v1/mf_cloud/{id}` | — |
| 监控 | `GET /console/v1/mf_cloud/{id}/chart` | `type=cpu|memory|disk|flow` |
| 快照 | `GET/POST /console/v1/mf_cloud/{id}/snapshot` | `name`、`description` |
| 备份 | `GET/POST /console/v1/mf_cloud/{id}/backup` | 同上 |
| 安全组 | `GET/POST /console/v1/security_group` | `host_id` |

### 财务中转

| 动作 | 接口 |
| --- | --- |
| 鉴权 | `POST /zjmf_api_login` |
| 商品列表 / 详情 | `GET /api/product/list`、`GET /api/product/{id}` |
| 加入购物车 | `POST /cart/add_to_shop` |
| 结算 | `POST /cart/settle` |
| 余额支付 | `POST /apply_credit`（成功返回 `status=1001`） |
| 信用额度回退 | `POST /apply_credit_limit` |
| 续费 | `POST /host/renew` |
| 暂停/恢复 | `POST /provision/default`（`func=suspend/unsuspend`） |
| 删除 | `POST /host/cancel` |

---

## 四、下单 / 开通 / 续费链路

```
客户选配置 → /api/products/{id}/quote（报价，含配置加价）
          → /api/cart/add（加购物车，写入上游周期名与配置快照）
          → /api/cart/checkout（生成订单 + 账单）
          → 余额支付 / 后台确认收款
          → onInvoicePaid()
          → 创建本地服务（周期已归一化为 monthly/quarterly/annual…）
          → ProvisioningService::provision()
              → 上游加购物车 → 结算 → 余额抵扣 → 支付
              → 回写 upstream_host_id / order / invoice
          → 状态 active，写入实例快照
```

续费：

```
客户续费 → 本地续费账单 → 支付
        → 延长本地到期时间
        → ProvisioningService::renewUpstream()
        → 上游 /host/{id}/renew（billing_cycle 用上游周期名）
        → 若产生未支付账单，自动用上游余额支付
```

**周期名必须逐跳转换**：本系统内部统一用 `monthly / quarterly / semiannual / annual`，
上游 V10 / 魔方云用 `monthly / quarterly / semiannually / annually`。
`BillingService::normalizeCycle()` 负责归一化，`ProvisioningService::upstreamCycle()`
负责在提交上游时还原成上游写法。

---

## 五、常见问题

**「验证并查看」到底验证什么？需要定期去点吗？**

结论：不需要定期去点。上游的「验证并查看」只是**客户端身份校验后显示 API 密钥**：
输入当前账户密码（有 OTP 时还要验证码）后，密钥明文显示 60 秒，然后重新变回 `********`。
它不会给 API 开一个「限期调用权限」，也不会因为你不点就停掉 API。

真正会过期的是登录令牌：`/zjmf_api_login` 返回的 JWT `exp` 固定为 **7200 秒（2 小时）**，
令牌失效后上游返回 `status=405 / 请登陆后再试`。3.8.0 的对接方式很直接——
每次请求上游前都重新 `POST /zjmf_api_login` 拿新 JWT，再带 `Authorization: Bearer`，
所以它永远不会踩到令牌过期，代码里也没有任何「人工验证」逻辑。

本系统按同样的语义做了兼容，但更省请求：

- JWT 解析 `exp` 后缓存，**到期前 10 分钟主动重新登录**；
- 上游返回 401/405 或「请登陆/令牌/鉴权」类错误时，自动清缓存重新登录并重试一次；
- `bin/supplier-keepalive.php` 每 20 分钟强制刷新一次，并写入后台卡片健康状态。

因此只有下面两种情况才需要人工去上游：

1. 上游**重置了 API**（密钥变了）或**关闭了 API**——把新密钥更新到本系统供应商配置；
2. 上游账号被锁定/取消代理商权限——需要在上游处理。

如果保活卡片提示「上游拒绝当前 API 凭证」，再按卡片上的链接去上游「API 管理」核对密钥即可。

**连接测试失败：401 / 403**
API 账号没有代理商权限，或密钥填错。用同一个账号登录上游后台确认能进入「代理商品」页面。

**连接测试成功但商品数为 0**
账号在该上游没有可代理商品；或商品处于下架/隐藏状态。

**商品同步成功，但前台购买弹窗没有配置项**
商品详情需要 `mode=sync` 才返回完整 `other_params`。在供应商详情点一次「重算价格 / 重新同步商品」刷新缓存。

**自动开通提示「上游扣款失败：余额不足」**
上游代理商账户余额或信用额度不足。本地不会重复扣客户款，服务会停在 `pending`，
充值后可在服务详情点「重新开通」。

**续费后上游到期时间没变**
检查服务的 `cycle` 是否与上游周期名匹配（`annual` ↔ `annually`）。
本系统已在 `upstreamCycle()` 做归一化匹配；若仍异常，先看服务详情的 `sync_error`。

**数据盘上限显示 1000G，但我知道上游是固定的**
本系统的磁盘范围完全读取上游 `qty_minimum / qty_maximum / qty_stage`：
- 上游把范围放在子项上时，会合并子项区间；
- 上游只给固定规格（子项没有数量区间）时，会显示为下拉选择而不是数量输入。
如果显示 1000，说明该上游商品自身配置就是 0–1000G（魔方云/财务的默认模板值），
需要在上游商品里改成实际限制，本系统重新同步即可。

**快照/备份提示「该实例不是魔方云主机」**
财务中转链路下，只有 mf_cloud 商品支持这些能力，普通 KVM 商品不支持。

---

## 六、直连实现对照（3.8.0 财务 / 10.7.2 V10）

**鉴权**

| 上游类型 | 登录接口 | 后续请求头 | 令牌 |
| --- | --- | --- | --- |
| 魔方财务 3.8.0 | `POST /zjmf_api_login` | `Authorization: Bearer <jwt>` | JWT，`exp` 7200 秒 |
| V10 / 魔方云 console | `POST /api/v1/auth` | `Authorization: Bearer <jwt>` | JWT，2 小时 |
| 10.7.2 平台驱动（直连云节点） | `POST /v1/login?a=a` | `access-token: <token>` | 12 小时（内部接口，不用于转售对接） |

3.8.0 的 mf_cloud 插件每次请求前都重新登录，所以不会遇到令牌过期；
本系统按 `exp` 缓存并提前 10 分钟续期，401/405 时自动重登重试。

**商品详情**

`GET api/v1/product/{id}?mode=sync&self_defined_field_sync_all=1&price_basis=standard`。
只有 `mode=sync` 才返回完整的 `other_params`（区域/线路/规格/镜像/磁盘/限制规则）。

**下单 / 开通**

1. `DELETE console/v1/cart` 清空上游购物车；
2. `POST console/v1/cart`，body：`product_id`、`qty=1`、`config_options`、`self_defined_field`、`customfield`；
3. `POST console/v1/cart/settle`，body：`positions=[0]`；
4. 金额大于 0 时：`POST console/v1/credit {id,use:1}` →（如 `customfields.agent_use_coin`）`POST console/v1/coin/pay` → `POST console/v1/pay {id,gateway:'credit'}`；
5. 支付结果不确定时：`GET console/v1/pay/{id}/status`，`code=Paid` 才算成功。

`config_options` 是模块配置，不是产品字段：必须带 `duration_id`、`data_center_id`、`line_id`/`line_spec_id`、`image_id`、`cpu`、`memory`、`system_disk`、`network_type`、`hostname`、`password`；
数据盘是数组 `[{size,disk_type,disk_limit_id}]`，系统盘是对象 `{size,disk_type,disk_limit_id}`。
`network_type` 必填（`normal`/`vpc`），本系统在商品支持经典网络时自动补 `normal`。

**续费**

`POST console/v1/host/{id}/renew`，body：`billing_cycle`、`price_basis:'agent'`。
响应 `code=Paid` 直接完成；`code=Unpaid` 才走 credit → coin/pay → pay；
支付结果不确定时查 `console/v1/pay/{id}/status`，不能仅凭金额判断，避免重复扣款。

**主机操作**

`console/v1/mf_cloud/{id}/{action}`：`status`、`on`、`off`、`reboot`、`hard_off`、`hard_reboot`、`vnc`、`reinstall`、`reset_password`、`rescue`、`rescue/exit`；
快照 `.../snapshot`、备份 `.../backup`（列表 GET、创建 POST、恢复 POST `/restore`、删除 DELETE `/{id}`）；
创建快照/备份必须带 `disk_id`，本系统会自动读取磁盘列表并选择系统盘（`type2=system`）。
安全组 `console/v1/security_group`（创建带 `auto_create_rule=0`，规则 `direction/protocol/port/ip`）。

**购买页已支持的模块能力**

- 套餐模式：商品有推荐配置时显示「套餐」，与自定义配置可切换；选择套餐后只提交
  `recommend_config_id`（+ 镜像/周期/网络/密码），CPU/内存/系统盘/带宽由套餐固定；
- VPC：`network_type` 支持经典网络/VPC；选 VPC 时可填名称与网段，
  开通前自动调用 `console/v1/product/{id}/mf_cloud/vpc_network` 创建并注入 `vpc_network_id`；
- 额外备份/快照：按 `backup_config` / `snap_config` 的数量档位生成下拉，
  提交 `backup_num` / `snap_num`，价格按周期倍率计入；
- 多数据盘：数据盘改为可添加多块（上限取商品 `disk_limit_num`），
  提交 `data_disk: [{size,disk_type,disk_limit_id}, ...]`。

升级代码后需要到后台对魔方云商品**重新同步一次**，旧的 `purchase_options` 快照才会带上这些新选项。
财务中转链路能否使用这四项，取决于财务上游是否把对应配置导出到 `cart/set_config`；
魔方云直连（`cloud` 类型）始终支持。

---

## 七、用户端高级管理

服务详情页「高级管理」卡片（仅已开通、有上游主机 ID 的服务显示）包含：

| 功能 | 前端 | 上游接口 |
| --- | --- | --- |
| 配置升级 | CPU/内存/带宽/流量/防御询价与提交 | `GET/POST console/v1/mf_cloud/{id}/common_config[/order]` |
| 磁盘列表/挂载/卸载 | 磁盘表格 | `GET .../disk`、`POST .../disk/{id}/mount|unmount` |
| 购买磁盘 | 容量+类型询价与下单 | `POST .../disk/price`、`POST .../disk/order` |
| 磁盘扩容 | 选盘+新容量询价与下单 | `POST .../disk/resize`、`POST .../disk/resize/order` |
| IP 数量 | IPv4/IPv6 增量询价与下单 | `GET/POST .../ip_num[/order]` |
| 备份/快照数量 | 类型+数量询价与下单 | `GET/POST .../backup_config[/order]` |
| VPC 管理 | 列表、创建、切换、删除 | `GET/POST/PUT/DELETE .../vpc_network` |
| 镜像购买 | 镜像列表、价格检查、购买 | `GET console/v1/product/{pid}/mf_cloud/image`、`.../image/check`、`.../image/order` |
| 退订 | 立即退订并更新本地状态 | V10 `POST console/v1/refund`；财务 `POST host/cancel` |

所有写操作都会先走询价（除镜像/退订），下单后自动用上游余额/代币支付；
失败原因直接显示在卡片提示区。

**仍然受上游限制的能力**

- **定时快照**：V10 的 console 插件路由没有开放定时快照，只有云平台自身的
  `/v1/clouds/{id}/cron_snap` 接口（提供方内部用），转售 console API 无法调用；
- **流量包购买**：可以读取 `.../traffic_package` 列表，但 console 没有公开下单契约，
  本系统未开放购买按钮；
- **财务中转**：财务系统自己前台/后台有产品升降级（`UpgradeController`、升级订单），
  其 mf_cloud 代理插件也实现了 `product_upgrade_price/order`、`common_config_order`、
  `disk_order` 等 local_proxy 动作；但这些动作只对「通过 local_proxy 导入的代理商品」有效，
  且财务的**标准代理商 API**（`api/*`、`cart/*`、`host/*`）没有开放通用升降级入口。
  实测当前财务供应商的主机在 local_proxy 表中查不到（返回 `local_proxy_host_not_found`），
  所以配置升级、磁盘购买/扩容、IP/备份数量、镜像购买在财务链路上会提示改用魔方云直连；
  磁盘列表/挂载、VPC、退订在财务侧可用。


## 八、批量上架：从购物车页面补充分组名称

部分财务站点（如春风云）通过 API 只返回「分组 1 / 分组 2」这类名称，
但前台 `/cart` 页面会展示一级（fid）、二级（gid）分组的真实名称。

「批量上架商品」页面提供两种方式：

1. 自动：拉取目录时如果发现分组名都是「分组 N」，会自动访问
   `{站点}/cart` 及 `{站点}/cart?fid=X` 解析真实名称（结果缓存 6 小时）；
2. 手动：点「爬取页面分组」强制重新读取，随后目录名称立即更新。

上架时会按抓取结果自动创建本地两级分组：一级 = fid 名称，二级 = gid 名称，
商品挂到二级分组；API 不可用时也会退回使用已拉取目录里的商品数据完成导入。

抓取同时会读取每个二级分组页面的商品 pid，用于区分：

- **上游已上架**：购物车页面能看到的商品；
- **上游隐藏/下架**：API 仍返回、但购物车页面不展示的商品。

批量上架页面顶部提供两排按钮：按一级分组归类的二级分组按钮、以及
「全部 / 上游已上架 / 上游隐藏下架」状态按钮，可组合筛选。
