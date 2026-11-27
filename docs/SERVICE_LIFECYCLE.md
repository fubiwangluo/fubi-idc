# 服务到期生命周期

按本地到期时间处理服务提醒、暂停和终止，上游动作失败自动重试。

## 后台配置

后台 → 系统设置 → 服务到期策略（权限 `settings.lifecycle`）。

- **启用服务到期处理**：总开关，关闭后不提醒、不暂停、不终止。
- **到期提醒天数**：逗号分隔，例如 `7,3,1`，每个阶段只提醒一次。
- **到期后暂停宽限**：到期后超过 N 天仍未续费则暂停，0 表示到期立即暂停。
- **暂停后终止宽限**：暂停后超过 N 天仍未续费则终止，0 表示暂停后立即终止。
- **自动暂停 / 自动终止**：分别控制是否执行对应动作。
- **同时发送到期邮件**：除站内信外发送邮件；邮件服务未配置时只发站内信。
- **自动取消超时未支付账单**：超过账单有效期仍未支付时自动取消，并回补库存。
- **账单有效期（小时）**：默认 72 小时。

## 定时任务

`bin/service-lifecycle.php`，crontab 每 5 分钟执行一次：

```cron
*/5 * * * * /www/server/php/82/bin/php /www/wwwroot/fubi-demo/bin/service-lifecycle.php >> /www/wwwroot/service-lifecycle-cron.log 2>&1
```

执行顺序：

1. 到期前按提醒天数发站内信/邮件，`remind_stage` 去重。
2. 到期超过暂停宽限：本地状态改为 `suspended`，记录 `suspend_at`、`suspend_reason`，提交上游暂停。
3. 暂停超过终止宽限：本地状态改为 `terminated`，记录 `terminate_at`，提交上游删除。
4. 重试 `sync_status` 为 `failed`/`pending` 且 `sync_action` 为 suspend/unsuspend/terminate 的服务。

账单过期由 `bin/invoice-expire.php` 处理，crontab 每 30 分钟执行一次，默认关闭。

## 续费恢复

账单支付成功后 `BillingService::extendService()` 会：

- 延长到期时间；
- 清空 `suspend_at`、`suspend_reason`、`terminate_at`、`remind_stage`；
- 如果服务之前被暂停，设置 `sync_action=unsuspend`、`sync_status=pending`，由定时任务补发上游解除暂停。

## 上游动作

- 手动服务或没有上游主机 ID：只改本地状态。
- finance / V10 / Cloud 供应商：调用 `ProvisioningService::action()`，对应上游暂停、解除暂停、删除接口。
- 上游失败：本地状态不回滚，写入 `sync_error`，定时任务每 5 分钟重试。

## 数据字段

`fa_services`：`suspend_at`、`suspend_reason`、`terminate_at`、`remind_stage`、`sync_action`。

迁移脚本：`docs/sql/20261104_service_lifecycle.sql`。
