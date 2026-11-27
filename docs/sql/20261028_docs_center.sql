-- 文档中心：网站资讯 / 网站公告 / 资源下载
-- 一次性执行：mysql -uroot fubi < docs/sql/20261028_docs_center.sql

CREATE TABLE IF NOT EXISTS `fa_downloads` (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `title` varchar(190) NOT NULL,
    `category` varchar(60) NOT NULL DEFAULT '' COMMENT '资源分类',
    `description` text COMMENT '资源说明',
    `file_path` varchar(255) NOT NULL DEFAULT '' COMMENT 'storage 下的相对路径',
    `file_name` varchar(190) NOT NULL DEFAULT '' COMMENT '原始文件名',
    `file_size` bigint unsigned NOT NULL DEFAULT '0' COMMENT '字节',
    `downloads` int unsigned NOT NULL DEFAULT '0',
    `sort` int NOT NULL DEFAULT '0',
    `enabled` tinyint(1) NOT NULL DEFAULT '1',
    `published_at` datetime DEFAULT NULL,
    `created_at` datetime NOT NULL,
    `updated_at` datetime DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_enabled_sort` (`enabled`, `sort`),
    KEY `idx_published` (`published_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='资源下载';

INSERT INTO `fa_permissions` (`code`, `name`, `parent_id`, `type`, `sort`, `status`, `created_at`)
SELECT 'doc.view', '文档中心', 0, 'menu', 47, 1, NOW()
WHERE NOT EXISTS (SELECT 1 FROM `fa_permissions` WHERE `code` = 'doc.view');

INSERT INTO `fa_permissions` (`code`, `name`, `parent_id`, `type`, `sort`, `status`, `created_at`)
SELECT 'doc.manage', '管理文档内容',
       (SELECT id FROM (SELECT id FROM `fa_permissions` WHERE `code` = 'doc.view' LIMIT 1) t),
       'action', 48, 1, NOW()
WHERE NOT EXISTS (SELECT 1 FROM `fa_permissions` WHERE `code` = 'doc.manage');
