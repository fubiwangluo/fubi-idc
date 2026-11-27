-- 易支付独立通道插件：微信、支付宝、QQ 钱包、USDT。
-- 四个通道共用支付设置里的易支付商户信息，仅启用状态独立。

INSERT IGNORE INTO fa_plugins
  (type, code, name, version, description, source, path, manifest, config, status, installed_at)
VALUES
  ('payment', 'epay_wx', '易支付 · 微信支付', '1.0', '易支付微信通道，共用易支付商户配置。', 'builtin', '', NULL, NULL, 0, NOW()),
  ('payment', 'epay_ali', '易支付 · 支付宝', '1.0', '易支付支付宝通道，共用易支付商户配置。', 'builtin', '', NULL, NULL, 0, NOW()),
  ('payment', 'epay_qq', '易支付 · QQ 钱包', '1.0', '易支付 QQ 钱包通道，共用易支付商户配置。', 'builtin', '', NULL, NULL, 0, NOW()),
  ('payment', 'epay_usdt', '易支付 · USDT', '1.0', '易支付 USDT 通道，共用易支付商户配置。', 'builtin', '', NULL, NULL, 0, NOW());
