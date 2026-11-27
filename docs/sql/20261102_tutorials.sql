-- 教程中心：教程内容、封面与附件上传；同时移除旧的 fa_docs 文档体系。
-- 说明：旧文档内容在清空前已备份，如仍需保留请先导出 fa_docs。

CREATE TABLE IF NOT EXISTS `fa_tutorials` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(190) NOT NULL DEFAULT '',
  `category` varchar(60) NOT NULL DEFAULT '' COMMENT '教程分类',
  `summary` text NULL COMMENT '简介',
  `content` longtext NULL COMMENT '正文（允许 HTML）',
  `cover` varchar(255) NOT NULL DEFAULT '' COMMENT '封面图相对路径',
  `file_path` varchar(255) NOT NULL DEFAULT '' COMMENT '附件相对路径',
  `file_name` varchar(190) NOT NULL DEFAULT '' COMMENT '附件原始文件名',
  `file_size` int unsigned NOT NULL DEFAULT 0,
  `file_type` varchar(40) NOT NULL DEFAULT '' COMMENT '附件扩展名',
  `sort` int NOT NULL DEFAULT 0,
  `enabled` tinyint(1) NOT NULL DEFAULT 1,
  `views` int unsigned NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `category` (`category`),
  KEY `enabled_sort` (`enabled`, `sort`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='教程中心';

DELETE FROM `fa_docs`;

INSERT INTO `fa_permissions` (`code`, `name`, `parent_id`, `type`, `sort`, `status`, `created_at`)
SELECT 'tutorial.create', '发布教程', p.id, 'action', 4801, 1, NOW()
FROM `fa_permissions` p WHERE p.code = 'doc.view'
  AND NOT EXISTS (SELECT 1 FROM `fa_permissions` WHERE `code` = 'tutorial.create');

INSERT INTO `fa_permissions` (`code`, `name`, `parent_id`, `type`, `sort`, `status`, `created_at`)
SELECT 'tutorial.edit', '编辑教程', p.id, 'action', 4802, 1, NOW()
FROM `fa_permissions` p WHERE p.code = 'doc.view'
  AND NOT EXISTS (SELECT 1 FROM `fa_permissions` WHERE `code` = 'tutorial.edit');

INSERT INTO `fa_permissions` (`code`, `name`, `parent_id`, `type`, `sort`, `status`, `created_at`)
SELECT 'tutorial.delete', '删除教程', p.id, 'action', 4803, 1, NOW()
FROM `fa_permissions` p WHERE p.code = 'doc.view'
  AND NOT EXISTS (SELECT 1 FROM `fa_permissions` WHERE `code` = 'tutorial.delete');
