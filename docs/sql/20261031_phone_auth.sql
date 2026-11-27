-- 手机号注册/登录、短信验证码、服务端限流

-- 客户手机号（NULL 表示未绑定，唯一索引允许多个 NULL）
ALTER TABLE `fa_users`
    ADD COLUMN `phone` varchar(20) NULL DEFAULT NULL COMMENT '手机号' AFTER `email`,
    ADD COLUMN `phone_verified_at` datetime NULL DEFAULT NULL COMMENT '手机号验证时间' AFTER `phone`;

SET @has_phone_index = (
    SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'fa_users' AND INDEX_NAME = 'uq_phone'
);
SET @sql_phone_index = IF(@has_phone_index = 0,
    'ALTER TABLE `fa_users` ADD UNIQUE KEY `uq_phone` (`phone`)',
    'DO 0');
PREPARE stmt_phone_index FROM @sql_phone_index;
EXECUTE stmt_phone_index;
DEALLOCATE PREPARE stmt_phone_index;

CREATE TABLE IF NOT EXISTS `fa_sms_codes` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `phone` varchar(20) NOT NULL DEFAULT '',
  `purpose` varchar(20) NOT NULL DEFAULT 'register' COMMENT 'register/login/reset/bind',
  `code_hash` varchar(255) NOT NULL DEFAULT '',
  `expires_at` datetime NOT NULL,
  `attempts` tinyint unsigned NOT NULL DEFAULT 0,
  `ip` varchar(45) NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `phone_purpose` (`phone`, `purpose`, `created_at`),
  KEY `ip_created` (`ip`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='短信验证码';

CREATE TABLE IF NOT EXISTS `fa_throttles` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `bucket` varchar(120) NOT NULL DEFAULT '',
  `hits` int unsigned NOT NULL DEFAULT 0,
  `reset_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bucket` (`bucket`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='服务端限流计数器';

INSERT INTO `fa_settings` (`k`, `v`) VALUES
  ('sms_enabled', '0'),
  ('sms_provider', 'debug'),
  ('sms_ak', ''),
  ('sms_sk', ''),
  ('sms_sign', ''),
  ('sms_template_code', ''),
  ('sms_template_param', '{"code":"{code}"}'),
  ('sms_http_url', ''),
  ('sms_http_method', 'POST'),
  ('sms_debug', '1'),
  ('phone_login_enabled', '0'),
  ('phone_register_enabled', '0')
ON DUPLICATE KEY UPDATE `k` = `k`;

INSERT INTO `fa_permissions` (`code`, `name`, `parent_id`, `type`, `sort`, `status`, `created_at`)
SELECT 'settings.sms', '短信与手机登录', 0, 'menu', 62, 1, NOW()
WHERE NOT EXISTS (SELECT 1 FROM `fa_permissions` WHERE `code` = 'settings.sms');
