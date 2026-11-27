# 权限模型（RBAC）

## 一、结构

权限分两级：

- **菜单权限**（`type=menu`，`parent_id=0`）：控制左侧导航是否可见，
  例如 `product.view`、`customer.view`、`settings.site`。
- **动作权限**（`type=action`，挂在菜单下）：控制具体操作，
  统一使用 `<模块>.<动作>` 命名：
  - `.create` 新增
  - `.edit` 编辑 / 启停
  - `.delete` 删除
  - `.publish` 上架下架
  - `.view` 查看（部分模块的细分视图）
  - 业务动作：`.reply`、`.close`、`.review`、`.confirm`、`.approve`、`.adjust` 等

另外保留 `type=field` 用于字段级隐藏（如 `product.cost.view`、`customer.contact.view`）。

## 二、目录维护

权限目录写在 `app/service/RbacService::permissionCatalog()`。
打开「员工与权限 → 角色」页面时会调用 `syncPermissions()` 幂等补齐：
新增的权限会自动入库，已有角色授权不受影响。

新增功能时只需要：

1. 在 `permissionCatalog()` 对应模块的 `actions` 里加一行 `[code, 名称]`；
2. 在控制器对应方法上把 `adminDenyUnless('xxx')` 换成新的动作权限；
3. 菜单项（`adminMenus()`）使用对应菜单权限。

## 三、角色配置界面

`/admin/roles/{id}`：

- 按模块分组展示所有菜单与动作；
- 「全选本组」一键勾选该模块所有动作；
- 「全选 / 仅查看 / 清空」批量操作；
- 勾选动作会自动勾选所属菜单；
- 保存时后端会再次过滤：非超管只能授予自己拥有的权限（防提权）。

## 四、常用权限对照

| 功能 | 菜单 | 动作 |
| --- | --- | --- |
| 商品列表 | product.view | — |
| 代理等级 / 代理价格 | product.reseller.view | product.reseller.manage |
| 新增 / 编辑 / 删除商品 | product.view | product.create / product.edit / product.delete |
| 上架下架 | product.view | product.publish |
| 商品分组 | product.view | product.group.manage |
| 供应商 | supplier.view | supplier.create / supplier.edit / supplier.delete / supplier.test |
| 同步上游 | supplier.view | supplier.sync |
| 工单 | ticket.view | ticket.reply / assign / transfer / close / delete 等 |
| 财务 | finance.view | finance.invoice.confirm / invoice.manage（发票申请） / service.manage / refund.approve / balance.adjust |
| 客户 | customer.view | customer.edit / customer.contact.view / customer.balance.adjust / service.credential.view（查看产品密码） |
| 全部服务 | customer.view | 暂停 / 恢复 / 手动开通需要 finance.service.manage |
| 员工 | staff.view | staff.create / staff.edit / staff.delete |
| 角色 | staff.view | role.view / role.edit |
| 文档 | doc.view | doc.create / doc.edit / doc.delete |
| 媒体库 | media.view | media.upload / media.delete |
| 活动 | activity.view | activity.create / activity.edit / activity.delete |
| 网站设置 | settings.site | settings.home / footer / nav / notfound / legacy / legal（法律条款） |
| 支付 / 短信 / 实名插件 | plugin.view | plugin.manage（安装 / 卸载 / 启停；ZIP 上传仅超级管理员） |
| 支付 / 邮件 / 短信 / 实名设置 | 各自菜单权限 | — |
| 实名审核 | realname.view | realname.review |
| 充值审核 | recharge.view | recharge.confirm |
| 审计日志 | audit.view | — |

## 五、升级说明

- 旧版粗粒度权限（`product.manage`、`supplier.manage`、`staff.manage`、
  `role.manage`、`doc.manage`、`activity.manage`）已从权限表中删除
  （删除前已备份到 `/www/wwwroot/backups/rbac-*/`）。
  当前系统只有 `admin` 一个超级管理员，超级管理员不走权限表，因此删除无影响；
  若以后新增员工，直接在角色页勾选新的细粒度权限即可。
- 迁移脚本：`docs/sql/20261031_rbac_refine.sql`。
- 权限修改后立即生效（每次请求重新计算），无需重新登录。


## 六、后台菜单结构（2026-11）

菜单在 `RbacService::menu()` 中维护，采用「一级入口 + 页内标签」结构：

1. 仪表盘（独立入口）
2. 客户与工单：工单管理、客户管理、全部服务、实名审核
3. 财务中心（页内标签：财务概览、订单明细、账单明细、服务明细、服务过户、充值审核、退款审批、发票申请）
4. 商品与上游（页内标签：产品管理、上游供应商、批量上架、商品分组、代理等级、代理价格）
5. 内容运营（页内标签：网站资讯、网站公告、资源下载、教程中心、最新活动、媒体库）
6. 营销推广（页内标签：优惠码、推介记录、推介设置）
7. 网站设置（页内标签：网站标题、首页设置、页脚设置、404 页面、导航设置、旧版资源清理、法律条款）
8. 系统设置：接口插件、登录与认证、支付设置、服务到期策略
9. 权限与安全：权限管理（页内标签：员工账号、角色权限）、审计日志

说明：

- 一级入口支持 `permission_any`，只要拥有任一子权限即可显示；进入后自动跳转到有权限的第一个标签。
- 财务、商品、内容、营销、网站、权限等模块的子页面使用统一标签导航，不再在侧栏重复列菜单。
- 接口插件页内再分支付、短信、实名三个标签；登录与认证页内再分登录注册、邮箱、短信、微信、实名五个标签。
- 支付接口的启用/停用只在「接口插件 → 支付」中操作，支付设置页只维护余额开关和接口凭证。
