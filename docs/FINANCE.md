# 财务明细、导出与分页

## 财务中心标签

后台 → 财务中心：

- 财务概览：今日收入、累计收入、待支付账单、待开通服务，以及最近订单/账单/服务。
- 订单明细：`/admin/finance/orders`
- 账单明细：`/admin/finance/invoices`
- 服务明细：`/admin/finance/services`
- 充值审核：`/admin/recharges`
- 退款审批：`/admin/refunds`
- 发票申请：`/admin/invoice-requests`
- 服务过户：`/admin/service-transfers`

## 筛选

订单/账单/服务/充值/退款列表均支持：

- 关键词：单号、客户、邮箱、商品/服务名、IP、优惠码、备注等。
- 状态筛选。
- 支付方式筛选（订单、账单）。
- 日期字段：创建时间 / 支付时间（服务支持创建时间 / 到期时间，退款支持申请时间 / 审批时间）。
- 开始日期、结束日期。
- 分页，默认每页 20 条。

## CSV 导出

各明细页右上角「导出 CSV」会带上当前筛选条件：

- 订单：`/admin/finance/export/orders`
- 账单：`/admin/finance/export/invoices`
- 服务：`/admin/finance/export/services`
- 充值：`/admin/finance/export/recharges`
- 退款：`/admin/finance/export/refunds`

导出文件为 UTF-8 BOM CSV，可直接用 Excel 打开。文本单元格会做公式注入防护。

订单/账单导出包含商品明细、成本合计和毛利列。新订单在下单时会把商品当时的成本写入订单项（`cost` / `cost_total`）；历史订单没有成本快照时该列为空。

## 客户与审计分页

- 客户管理：默认每页 20 位，保留关键词搜索。
- 审计日志：默认每页 30 条，支持关键词、动作、开始/结束日期筛选。
