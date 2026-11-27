# 代理价格与客户 API

## 代理等级

后台 → 商品与上游 → 代理等级（权限 `product.reseller.view` / `product.reseller.manage`）。

- 等级字段：名称、标识、折扣比例（100 = 原价）、说明、排序、状态。
- 折扣比例按商品基础价计算，例如 90 表示按原价 90% 收费。
- 客户详情页可把客户分配到某个代理等级；删除等级会把已绑定客户恢复为普通客户。

## 代理价格与阶梯价

后台 → 商品与上游 → 代理价格。

- 选择商品后，可为每个等级、每个计费周期设置固定总价；留空/0 表示按等级折扣计算。
- 数量阶梯价：设置等级（通用或指定等级）、周期、起始数量、每台单价。数量达到起始数量后，每台按阶梯单价计算。
- 价格优先级：
  1. 数量阶梯价（等级专属优先，其次通用）
  2. 商品等级固定价
  3. 等级折扣比例
  4. 普通售价

价格会应用到商品页、购买弹窗周期价、报价接口、购物车、下单、续费和客户 API。

## 客户 API Key

用户中心 → 账号 → API 管理：`/account/api`

- 创建 Key 时完整 Key 只显示一次；数据库只保存 SHA-256 哈希和前缀。
- 最多保留 10 个有效 Key；可随时撤销。
- Key 权限等同于账号，可下单、续费、查询订单/账单/服务；请只在可信环境保存。
- 创建 Key 前需要完成法律条款同意。

鉴权头二选一：

```
X-API-Key: fubi_xxx
Authorization: Bearer fubi_xxx
```

限流：每个 Key 每分钟 120 次。

## 客户 API v1

| 方法 | 路径 | 说明 |
| --- | --- | --- |
| GET | `/api/v1/me` | 账号、余额、代理等级、实名状态 |
| GET | `/api/v1/products` | 商品列表（含代理价） |
| GET | `/api/v1/products/{id}` | 商品详情、购买选项、周期价 |
| GET | `/api/v1/orders` | 订单列表 |
| POST | `/api/v1/orders` | 创建订单 |
| GET | `/api/v1/orders/{id}` | 订单详情 |
| GET | `/api/v1/invoices` | 账单列表 |
| GET | `/api/v1/invoices/{id}` | 账单详情 |
| GET | `/api/v1/invoices/{id}/pay-info` | 支付方式与余额 |
| POST | `/api/v1/invoices/{id}/pay` | 发起支付 |
| GET | `/api/v1/services` | 服务列表 |
| GET | `/api/v1/services/{id}` | 服务详情；`?credentials=1` 返回密码 |
| POST | `/api/v1/services/{id}/renew` | 生成续费账单 |
| GET | `/api/v1/api-keys` | 当前账号的 Key 列表（不含完整 Key） |

下单参数示例：

```json
{
  "product_id": 123,
  "cycle": "monthly",
  "qty": 1,
  "config_options": {},
  "custom_fields": {},
  "host": "myhost",
  "password": "********",
  "coupon_code": ""
}
```

续费参数示例：

```json
{"cycle": "monthly"}
```

支付参数示例：

```json
{"method": "balance"}
```

返回格式：

```json
{"ok": true, "message": "", "data": {}}
```

错误时 `ok=false`，并返回 HTTP 状态码和 `message`。

## 数据表

- `fa_reseller_levels`
- `fa_users.reseller_level_id`
- `fa_product_level_prices`
- `fa_product_qty_tiers`
- `fa_api_keys`

迁移脚本：`docs/sql/20261111_reseller_api.sql`。
