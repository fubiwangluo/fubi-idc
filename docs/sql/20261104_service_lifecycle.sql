-- 服务到期生命周期：提醒、暂停、终止与上游动作重试。

ALTER TABLE fa_services
    ADD COLUMN suspend_at DATETIME NULL DEFAULT NULL AFTER due_at,
    ADD COLUMN suspend_reason VARCHAR(255) NOT NULL DEFAULT '' AFTER suspend_at,
    ADD COLUMN terminate_at DATETIME NULL DEFAULT NULL AFTER suspend_reason,
    ADD COLUMN remind_stage TINYINT NOT NULL DEFAULT 0 AFTER terminate_at,
    ADD COLUMN sync_action VARCHAR(20) NOT NULL DEFAULT '' AFTER sync_status,
    ADD KEY idx_due_at (due_at);

INSERT IGNORE INTO fa_settings (k, v) VALUES
    ('service_lifecycle_enabled', '0'),
    ('service_remind_days', '7,3,1'),
    ('service_suspend_days', '3'),
    ('service_terminate_days', '7'),
    ('service_auto_suspend', '1'),
    ('service_auto_terminate', '1'),
    ('service_remind_mail', '1');

INSERT IGNORE INTO fa_settings (k, v) VALUES
    ('invoice_expire_enabled', '0'),
    ('invoice_expire_hours', '72');

ALTER TABLE fa_invoices ADD COLUMN stock_reserved TINYINT(1) NOT NULL DEFAULT 0 AFTER gateway;
