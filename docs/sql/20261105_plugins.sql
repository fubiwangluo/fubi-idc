-- 接口插件注册表：支付 / 短信 / 实名接口的安装与启停状态。
-- 插件代码内置在系统中，本表只记录是否安装、是否启用；密钥仍在各设置页维护。
-- 第三方 ZIP 插件所需字段见 20261106_plugin_upload.sql。

CREATE TABLE IF NOT EXISTS fa_plugins (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  type VARCHAR(20) NOT NULL,
  code VARCHAR(40) NOT NULL,
  name VARCHAR(100) NOT NULL DEFAULT '',
  version VARCHAR(20) NOT NULL DEFAULT '1.0',
  description VARCHAR(255) NOT NULL DEFAULT '',
  status TINYINT NOT NULL DEFAULT 0,
  installed_at DATETIME NOT NULL,
  updated_at DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_type_code (type, code),
  KEY idx_type_status (type, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 与升级前的开关状态保持一致：支付接口已安装未启用、创蓝短信已安装未启用、百度实名已启用。
INSERT IGNORE INTO fa_plugins (type, code, name, version, description, status, installed_at) VALUES
('payment', 'alipay', '支付宝当面付', '1.0', '支付宝扫码支付，支持当面付二维码。', 0, NOW()),
('payment', 'epay', '易支付', '1.0', '易支付聚合网关，支持支付宝、微信等渠道。', 0, NOW()),
('sms', 'chuanglan', '创蓝云智短信', '1.0', '创蓝云智（253）短信通道。', 0, NOW()),
('realname', 'baidu', '百度智能云实名', '1.0', '百度人脸实名认证 V3/V4/H5。', 1, NOW());
