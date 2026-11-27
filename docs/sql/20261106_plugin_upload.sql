-- 第三方插件：记录来源、安装目录、清单和加密配置。

ALTER TABLE fa_plugins
  ADD COLUMN source VARCHAR(20) NOT NULL DEFAULT 'builtin' AFTER description,
  ADD COLUMN path VARCHAR(255) NOT NULL DEFAULT '' AFTER source,
  ADD COLUMN manifest LONGTEXT NULL AFTER path,
  ADD COLUMN config LONGTEXT NULL AFTER manifest;
