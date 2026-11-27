# 工单部门与邮件提醒

## 部门选择

客户提交工单时可以选择「处理部门」：

- 默认「自动分配（按工单类型）」，沿用售前/技术/财务/风控的类型映射。
- 选择具体部门后，工单直接进入该部门。

后台部门在数据库 `fa_departments` 维护（现有售前、技术、财务、风控等）。

## 邮件提醒

新工单和客户回复会向以下对象发送邮件：

1. 工单所属部门的在职员工，且拥有 `ticket.view` 权限。
2. 所有在职超级管理员。
3. 后台「通知邮箱」`notify_email`。

收件人自动去重。开关（默认开启）：

- `ticket_notify_department=1`：通知部门员工。
- `ticket_notify_admin=1`：通知超级管理员。

邮件服务未配置时只发站内信，不影响工单创建。

## 相关代码

- `app/service/NotificationService.php`：`ticketRecipients()`、`ticketCreated()`、`ticketCustomerReply()`。
- `app/service/RbacService.php`：`staffHasPermission()`。
- `app/service/TicketService.php`：`departments()`、`create()`。
