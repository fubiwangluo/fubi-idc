-- 微信登录：公众号网页授权 + 开放平台扫码登录

CREATE TABLE IF NOT EXISTS `fa_wechat_bindings` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL DEFAULT 0,
  `app_type` varchar(10) NOT NULL DEFAULT 'mp' COMMENT 'mp=公众号 open=开放平台',
  `openid` varchar(128) NOT NULL DEFAULT '',
  `unionid` varchar(128) NOT NULL DEFAULT '',
  `nickname` varchar(100) NOT NULL DEFAULT '',
  `avatar` varchar(255) NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL,
  `updated_at` datetime NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_openid` (`app_type`, `openid`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='微信登录绑定';

INSERT INTO `fa_settings` (`k`, `v`) VALUES
  ('wechat_enabled', '0'),
  ('wechat_mode', 'mp'),
  ('wechat_mp_appid', ''),
  ('wechat_mp_secret', ''),
  ('wechat_mp_scope', 'snsapi_userinfo'),
  ('wechat_open_appid', ''),
  ('wechat_open_secret', ''),
  ('wechat_auto_register', '1')
ON DUPLICATE KEY UPDATE `k` = `k`;

INSERT INTO `fa_permissions` (`code`, `name`, `parent_id`, `type`, `sort`, `status`, `created_at`)
SELECT 'settings.wechat', '微信登录设置', 0, 'menu', 65, 1, NOW()
WHERE NOT EXISTS (SELECT 1 FROM `fa_permissions` WHERE `code` = 'settings.wechat');
