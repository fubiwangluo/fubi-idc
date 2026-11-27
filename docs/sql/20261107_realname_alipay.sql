-- 支付宝芝麻信用实名：认证流水号 + 内置实名插件记录。

ALTER TABLE fa_realname_verifications
  ADD COLUMN certify_id VARCHAR(100) NOT NULL DEFAULT '' AFTER verify_source;

INSERT IGNORE INTO fa_plugins
  (type, code, name, version, description, source, path, manifest, config, status, installed_at)
VALUES
  ('realname', 'alipay', '支付宝芝麻信用', '1.0', '支付宝扫码身份认证（芝麻信用）。', 'builtin', '', NULL, NULL, 0, NOW());
