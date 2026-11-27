-- 移除客户登录用户名：注册/登录只使用邮箱（手机号走短信验证码）。
-- 执行前请先备份 fa_users。

UPDATE fa_users SET display_name = username WHERE display_name = '';

ALTER TABLE fa_users DROP INDEX uq_username;
ALTER TABLE fa_users DROP COLUMN username;
ALTER TABLE fa_users ADD INDEX idx_display_name (display_name);
