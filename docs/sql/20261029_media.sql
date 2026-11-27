-- 媒体库
CREATE TABLE IF NOT EXISTS `fa_media` (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `original_name` varchar(190) NOT NULL DEFAULT '',
    `path` varchar(255) NOT NULL DEFAULT '',
    `mime` varchar(100) NOT NULL DEFAULT '',
    `size` bigint unsigned NOT NULL DEFAULT '0',
    `kind` varchar(20) NOT NULL DEFAULT 'image',
    `created_at` datetime NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='媒体库';
