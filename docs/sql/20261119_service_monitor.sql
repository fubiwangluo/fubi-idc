-- 服务监控与安装完成提示

ALTER TABLE fa_services
  ADD COLUMN reinstall_at DATETIME NULL DEFAULT NULL AFTER last_sync_at,
  ADD COLUMN reinstall_status VARCHAR(20) NOT NULL DEFAULT '' AFTER reinstall_at,
  ADD COLUMN reinstall_os VARCHAR(100) NOT NULL DEFAULT '' AFTER reinstall_status;

CREATE TABLE IF NOT EXISTS fa_service_monitors (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  service_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  enabled TINYINT NOT NULL DEFAULT 0,
  notify_email TINYINT NOT NULL DEFAULT 1,
  notify_sms TINYINT NOT NULL DEFAULT 0,
  cpu_threshold DECIMAL(5,2) NOT NULL DEFAULT 90.00,
  mem_threshold DECIMAL(5,2) NOT NULL DEFAULT 90.00,
  flow_threshold INT NOT NULL DEFAULT 0,
  offline_alert TINYINT NOT NULL DEFAULT 1,
  interval_minutes INT NOT NULL DEFAULT 5,
  last_check_at DATETIME NULL DEFAULT NULL,
  last_cpu DECIMAL(6,2) NULL DEFAULT NULL,
  last_mem DECIMAL(6,2) NULL DEFAULT NULL,
  last_flow DECIMAL(12,2) NULL DEFAULT NULL,
  last_status VARCHAR(20) NOT NULL DEFAULT '',
  last_alert_at DATETIME NULL DEFAULT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_service (service_id),
  KEY idx_user (user_id),
  KEY idx_enabled (enabled)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
