/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `fa_api_keys`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_api_keys` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `name` varchar(60) NOT NULL DEFAULT '',
  `key_prefix` varchar(20) NOT NULL DEFAULT '',
  `key_hash` char(64) NOT NULL,
  `status` tinyint NOT NULL DEFAULT '1',
  `last_used_at` datetime DEFAULT NULL,
  `last_used_ip` varchar(45) NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL,
  `revoked_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_key_hash` (`key_hash`),
  KEY `idx_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fa_articles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_articles` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `source_id` int unsigned NOT NULL DEFAULT '0',
  `title` varchar(255) NOT NULL,
  `slug` varchar(190) NOT NULL DEFAULT '',
  `category` varchar(40) NOT NULL DEFAULT 'news',
  `excerpt` text,
  `content` longtext,
  `cover` varchar(255) NOT NULL DEFAULT '',
  `activity_status` varchar(20) NOT NULL DEFAULT 'ongoing',
  `activity_badge` varchar(40) NOT NULL DEFAULT '',
  `activity_time` varchar(100) NOT NULL DEFAULT '',
  `activity_starts_at` datetime DEFAULT NULL,
  `activity_ends_at` datetime DEFAULT NULL,
  `published_at` datetime DEFAULT NULL,
  `is_top` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_source` (`source_id`),
  KEY `idx_cat` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fa_coupon_usages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_coupon_usages` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `coupon_id` int unsigned NOT NULL DEFAULT '0',
  `user_id` int unsigned NOT NULL DEFAULT '0',
  `order_id` int unsigned NOT NULL DEFAULT '0',
  `invoice_id` int unsigned NOT NULL DEFAULT '0',
  `amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `discount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_invoice` (`invoice_id`),
  KEY `idx_coupon` (`coupon_id`),
  KEY `idx_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fa_coupons`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_coupons` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(40) NOT NULL,
  `name` varchar(100) NOT NULL DEFAULT '',
  `type` varchar(10) NOT NULL DEFAULT 'fixed',
  `renew_mode` varchar(20) NOT NULL DEFAULT 'original',
  `value` decimal(10,2) NOT NULL DEFAULT '0.00',
  `min_amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `max_discount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `total_limit` int NOT NULL DEFAULT '0',
  `per_user_limit` int NOT NULL DEFAULT '1',
  `used_count` int NOT NULL DEFAULT '0',
  `starts_at` datetime DEFAULT NULL,
  `ends_at` datetime DEFAULT NULL,
  `product_ids` text,
  `cycles` varchar(255) NOT NULL DEFAULT '',
  `status` tinyint NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_code` (`code`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fa_credits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_credits` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `direction` varchar(3) NOT NULL DEFAULT 'in',
  `type` varchar(20) NOT NULL DEFAULT 'adjust',
  `description` varchar(255) NOT NULL DEFAULT '',
  `rel_id` int unsigned NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fa_departments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_departments` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(40) NOT NULL,
  `name` varchar(80) NOT NULL,
  `parent_id` int unsigned NOT NULL DEFAULT '0',
  `sort` int NOT NULL DEFAULT '0',
  `status` tinyint NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fa_downloads`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_downloads` (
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
  KEY `idx_enabled_sort` (`enabled`,`sort`),
  KEY `idx_published` (`published_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='资源下载';
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fa_email_codes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_email_codes` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `email` varchar(190) NOT NULL,
  `purpose` varchar(20) NOT NULL DEFAULT 'register',
  `code_hash` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `attempts` tinyint NOT NULL DEFAULT '0',
  `ip` varchar(45) NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_email_purpose` (`email`,`purpose`),
  KEY `idx_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fa_invoice_request_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_invoice_request_items` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `request_id` int unsigned NOT NULL,
  `invoice_id` int unsigned NOT NULL,
  `amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_request` (`request_id`),
  KEY `idx_invoice` (`invoice_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fa_invoice_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_invoice_requests` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `number` varchar(40) NOT NULL,
  `user_id` int unsigned NOT NULL,
  `type` varchar(20) NOT NULL DEFAULT 'normal',
  `title_type` varchar(20) NOT NULL DEFAULT 'personal',
  `title` varchar(190) NOT NULL DEFAULT '',
  `tax_no` varchar(60) NOT NULL DEFAULT '',
  `company_address` varchar(255) NOT NULL DEFAULT '',
  `company_phone` varchar(40) NOT NULL DEFAULT '',
  `bank_name` varchar(190) NOT NULL DEFAULT '',
  `bank_account` varchar(80) NOT NULL DEFAULT '',
  `delivery_type` varchar(20) NOT NULL DEFAULT 'email',
  `email` varchar(190) NOT NULL DEFAULT '',
  `recipient` varchar(100) NOT NULL DEFAULT '',
  `recipient_phone` varchar(40) NOT NULL DEFAULT '',
  `mailing_address` varchar(255) NOT NULL DEFAULT '',
  `amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `invoice_no` varchar(80) NOT NULL DEFAULT '',
  `pdf_path` varchar(255) NOT NULL DEFAULT '',
  `express_company` varchar(100) NOT NULL DEFAULT '',
  `express_no` varchar(80) NOT NULL DEFAULT '',
  `admin_note` varchar(255) NOT NULL DEFAULT '',
  `reject_reason` varchar(255) NOT NULL DEFAULT '',
  `reviewed_by` int unsigned NOT NULL DEFAULT '0',
  `issued_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_number` (`number`),
  KEY `idx_user` (`user_id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fa_invoices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_invoices` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `number` varchar(40) NOT NULL,
  `order_id` int unsigned NOT NULL DEFAULT '0',
  `user_id` int unsigned NOT NULL,
  `supplier_id` int unsigned NOT NULL DEFAULT '0',
  `coupon_id` int unsigned NOT NULL DEFAULT '0',
  `coupon_code` varchar(40) NOT NULL DEFAULT '',
  `type` varchar(20) NOT NULL DEFAULT 'new',
  `service_id` int unsigned NOT NULL DEFAULT '0',
  `subtotal` decimal(10,2) NOT NULL DEFAULT '0.00',
  `credit` decimal(10,2) NOT NULL DEFAULT '0.00',
  `total` decimal(10,2) NOT NULL DEFAULT '0.00',
  `discount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `status` varchar(20) NOT NULL DEFAULT 'unpaid',
  `gateway` varchar(30) NOT NULL DEFAULT '',
  `stock_reserved` tinyint(1) NOT NULL DEFAULT '0',
  `upstream_order_id` varchar(60) NOT NULL DEFAULT '',
  `upstream_invoice_id` varchar(60) NOT NULL DEFAULT '',
  `upstream_status` varchar(30) NOT NULL DEFAULT '',
  `sync_error` varchar(500) NOT NULL DEFAULT '',
  `due_at` datetime DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `items` text,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_number` (`number`),
  KEY `idx_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fa_legal_document_versions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_legal_document_versions` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `type` varchar(20) NOT NULL,
  `title` varchar(100) NOT NULL DEFAULT '',
  `version` varchar(40) NOT NULL DEFAULT '',
  `content` longtext,
  `effective_at` datetime DEFAULT NULL,
  `created_by` int unsigned NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_type_version` (`type`,`version`),
  KEY `idx_type` (`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fa_legal_documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_legal_documents` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `type` varchar(20) NOT NULL,
  `title` varchar(100) NOT NULL DEFAULT '',
  `version` varchar(40) NOT NULL DEFAULT '',
  `content` longtext,
  `effective_at` datetime DEFAULT NULL,
  `updated_by` int unsigned NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_type` (`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fa_media`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_media` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `original_name` varchar(190) NOT NULL DEFAULT '',
  `path` varchar(255) NOT NULL DEFAULT '',
  `mime` varchar(100) NOT NULL DEFAULT '',
  `size` bigint unsigned NOT NULL DEFAULT '0',
  `kind` varchar(20) NOT NULL DEFAULT 'image',
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='媒体库';
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fa_nav`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_nav` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `source_id` int unsigned NOT NULL DEFAULT '0',
  `label` varchar(120) NOT NULL DEFAULT '',
  `url` varchar(255) NOT NULL DEFAULT '',
  `badge` varchar(30) NOT NULL DEFAULT '',
  `mega` tinyint(1) NOT NULL DEFAULT '0',
  `sort` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_source` (`source_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fa_notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_notifications` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `type` varchar(40) NOT NULL DEFAULT 'system',
  `title` varchar(190) NOT NULL,
  `content` varchar(500) NOT NULL DEFAULT '',
  `link` varchar(255) NOT NULL DEFAULT '',
  `is_read` tinyint NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_user_read` (`user_id`,`is_read`),
  KEY `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fa_orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_orders` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `number` varchar(40) NOT NULL,
  `user_id` int unsigned NOT NULL,
  `supplier_id` int unsigned NOT NULL DEFAULT '0',
  `coupon_id` int unsigned NOT NULL DEFAULT '0',
  `coupon_code` varchar(40) NOT NULL DEFAULT '',
  `type` varchar(20) NOT NULL DEFAULT 'new',
  `status` varchar(20) NOT NULL DEFAULT 'unpaid',
  `amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `discount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `gateway` varchar(30) NOT NULL DEFAULT '',
  `upstream_order_id` varchar(60) NOT NULL DEFAULT '',
  `upstream_invoice_id` varchar(60) NOT NULL DEFAULT '',
  `upstream_status` varchar(30) NOT NULL DEFAULT '',
  `sync_error` varchar(500) NOT NULL DEFAULT '',
  `service_id` int unsigned NOT NULL DEFAULT '0',
  `items` text,
  `paid_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_number` (`number`),
  KEY `idx_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fa_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_permissions` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `parent_id` int unsigned NOT NULL DEFAULT '0',
  `name` varchar(80) NOT NULL,
  `code` varchar(100) NOT NULL,
  `type` varchar(20) NOT NULL DEFAULT 'menu',
  `sort` int NOT NULL DEFAULT '0',
  `status` tinyint NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_code` (`code`),
  KEY `idx_parent` (`parent_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fa_plugins`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_plugins` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `type` varchar(20) NOT NULL,
  `code` varchar(40) NOT NULL,
  `name` varchar(100) NOT NULL DEFAULT '',
  `version` varchar(20) NOT NULL DEFAULT '1.0',
  `description` varchar(255) NOT NULL DEFAULT '',
  `source` varchar(20) NOT NULL DEFAULT 'builtin',
  `path` varchar(255) NOT NULL DEFAULT '',
  `manifest` longtext,
  `config` longtext,
  `status` tinyint NOT NULL DEFAULT '0',
  `installed_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_type_code` (`type`,`code`),
  KEY `idx_type_status` (`type`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fa_product_groups`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_product_groups` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `supplier_id` int unsigned NOT NULL DEFAULT '0' COMMENT '供应商ID，0为本地自定义',
  `upstream_group_id` varchar(60) NOT NULL DEFAULT '' COMMENT '上游分组ID',
  `name` varchar(190) NOT NULL DEFAULT '' COMMENT '上游分组名称',
  `local_name` varchar(190) NOT NULL DEFAULT '' COMMENT '本地展示名称',
  `description` text COMMENT '分组介绍',
  `cat` varchar(40) NOT NULL DEFAULT 'featured',
  `parent_id` int unsigned NOT NULL DEFAULT '0',
  `sort` int NOT NULL DEFAULT '0',
  `enabled` tinyint(1) NOT NULL DEFAULT '1',
  `is_custom` tinyint(1) NOT NULL DEFAULT '0' COMMENT '是否本地自定义分组',
  `markup_type` varchar(10) NOT NULL DEFAULT '',
  `markup_value` decimal(10,2) NOT NULL DEFAULT '0.00',
  `renew_markup_type` varchar(10) NOT NULL DEFAULT '',
  `renew_markup_value` decimal(10,2) NOT NULL DEFAULT '0.00',
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_supplier` (`supplier_id`),
  KEY `idx_supplier_upstream` (`supplier_id`,`upstream_group_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='商品分组';
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fa_product_level_prices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_product_level_prices` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `product_id` int unsigned NOT NULL,
  `level_id` int unsigned NOT NULL,
  `cycle` varchar(30) NOT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT '0.00',
  `enabled` tinyint NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_product_level_cycle` (`product_id`,`level_id`,`cycle`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fa_product_qty_tiers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_product_qty_tiers` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `product_id` int unsigned NOT NULL,
  `level_id` int unsigned NOT NULL DEFAULT '0',
  `cycle` varchar(30) NOT NULL,
  `min_qty` int unsigned NOT NULL DEFAULT '2',
  `price` decimal(10,2) NOT NULL DEFAULT '0.00',
  `enabled` tinyint NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_product_level_cycle` (`product_id`,`level_id`,`cycle`,`min_qty`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fa_products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_products` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(190) NOT NULL,
  `cat` varchar(40) NOT NULL DEFAULT 'featured',
  `group_id` int unsigned NOT NULL DEFAULT '0' COMMENT '本地分组ID',
  `upstream_group_id` varchar(60) NOT NULL DEFAULT '' COMMENT '上游分组ID',
  `supplier_id` int unsigned NOT NULL DEFAULT '0',
  `upstream_id` varchar(60) NOT NULL DEFAULT '',
  `flag` varchar(40) NOT NULL DEFAULT '',
  `label` varchar(40) NOT NULL DEFAULT '',
  `badge` varchar(40) NOT NULL DEFAULT '',
  `badge_type` varchar(20) NOT NULL DEFAULT '',
  `description` text,
  `description_html` mediumtext COMMENT '上游原始描述 HTML',
  `desc_lines` tinyint unsigned NOT NULL DEFAULT '4' COMMENT '列表描述显示行数',
  `show_specs` tinyint(1) NOT NULL DEFAULT '1' COMMENT '列表显示规格标签',
  `price` decimal(10,2) NOT NULL DEFAULT '0.00',
  `cycle_price` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '本地周期总价',
  `price_label` varchar(40) NOT NULL DEFAULT '',
  `cost` decimal(10,2) NOT NULL DEFAULT '0.00',
  `upstream_price` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '上游代理价',
  `upstream_currency` varchar(10) NOT NULL DEFAULT 'CNY',
  `upstream_cycle` varchar(30) NOT NULL DEFAULT 'monthly' COMMENT '上游默认周期',
  `upstream_pay_type` varchar(30) NOT NULL DEFAULT '',
  `price_basis` varchar(20) NOT NULL DEFAULT '' COMMENT '空则继承供应商',
  `markup_type` varchar(10) NOT NULL DEFAULT '' COMMENT '空则继承供应商',
  `markup_value` decimal(10,2) NOT NULL DEFAULT '0.00',
  `renew_markup_type` varchar(10) NOT NULL DEFAULT '',
  `renew_markup_value` decimal(10,2) NOT NULL DEFAULT '0.00',
  `price_locked` tinyint(1) NOT NULL DEFAULT '0' COMMENT '手动锁定售价，同步不覆盖',
  `stock` int NOT NULL DEFAULT '-1' COMMENT '-1不限',
  `prices` text COMMENT '各周期上游价 JSON',
  `sync_status` varchar(20) NOT NULL DEFAULT 'synced' COMMENT 'synced/missing/manual',
  `raw` mediumtext COMMENT '上游原始数据 JSON',
  `purchase_options` mediumtext COMMENT '上游购买选项 JSON',
  `config_synced_at` datetime DEFAULT NULL,
  `synced_at` datetime DEFAULT NULL,
  `unit` varchar(40) NOT NULL DEFAULT '元/月起',
  `specs` text,
  `sort` int NOT NULL DEFAULT '0',
  `enabled` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_cat` (`cat`),
  KEY `idx_enabled` (`enabled`),
  KEY `idx_group` (`group_id`),
  KEY `idx_supplier_upstream` (`supplier_id`,`upstream_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fa_realname_verifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_realname_verifications` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `type` varchar(20) NOT NULL DEFAULT 'personal',
  `real_name` varchar(100) NOT NULL,
  `id_type` varchar(20) NOT NULL DEFAULT 'id_card',
  `id_number` varchar(255) NOT NULL,
  `phone` varchar(40) NOT NULL DEFAULT '',
  `company_name` varchar(190) NOT NULL DEFAULT '',
  `id_front` varchar(255) NOT NULL DEFAULT '',
  `id_back` varchar(255) NOT NULL DEFAULT '',
  `face_image` varchar(255) NOT NULL DEFAULT '',
  `verify_score` decimal(5,2) NOT NULL DEFAULT '0.00',
  `verify_source` varchar(20) NOT NULL DEFAULT '',
  `certify_id` varchar(100) NOT NULL DEFAULT '',
  `verify_detail` varchar(1000) NOT NULL DEFAULT '' COMMENT '各接口核验明细 JSON',
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `reject_reason` varchar(255) NOT NULL DEFAULT '',
  `reviewed_by` int unsigned NOT NULL DEFAULT '0',
  `reviewed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fa_recharges`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_recharges` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `number` varchar(40) NOT NULL,
  `user_id` int unsigned NOT NULL,
  `amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `method` varchar(20) NOT NULL DEFAULT 'offline',
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `note` varchar(255) NOT NULL DEFAULT '',
  `admin_id` int unsigned NOT NULL DEFAULT '0',
  `paid_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_number` (`number`),
  KEY `idx_user` (`user_id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fa_referral_withdrawals`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_referral_withdrawals` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL DEFAULT '0',
  `amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `method` varchar(30) NOT NULL DEFAULT 'alipay',
  `account` varchar(190) NOT NULL DEFAULT '',
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `note` varchar(255) NOT NULL DEFAULT '',
  `admin_id` int unsigned NOT NULL DEFAULT '0',
  `reviewed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fa_referrals`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_referrals` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `referrer_id` int unsigned NOT NULL DEFAULT '0',
  `invitee_id` int unsigned NOT NULL DEFAULT '0',
  `invoice_id` int unsigned NOT NULL DEFAULT '0',
  `order_id` int unsigned NOT NULL DEFAULT '0',
  `amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `rate` decimal(5,2) NOT NULL DEFAULT '0.00',
  `commission` decimal(10,2) NOT NULL DEFAULT '0.00',
  `status` varchar(20) NOT NULL DEFAULT 'credited',
  `description` varchar(255) NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_invoice` (`invoice_id`),
  KEY `idx_referrer` (`referrer_id`),
  KEY `idx_invitee` (`invitee_id`),
  KEY `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fa_refunds`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_refunds` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `number` varchar(40) NOT NULL,
  `user_id` int unsigned NOT NULL,
  `invoice_id` int unsigned NOT NULL DEFAULT '0',
  `service_id` int unsigned NOT NULL DEFAULT '0',
  `amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `reason` varchar(255) NOT NULL DEFAULT '',
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `admin_id` int unsigned NOT NULL DEFAULT '0',
  `admin_note` varchar(255) NOT NULL DEFAULT '',
  `reviewed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_number` (`number`),
  KEY `idx_user` (`user_id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fa_reseller_levels`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_reseller_levels` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(60) NOT NULL,
  `code` varchar(40) NOT NULL,
  `discount` decimal(5,2) NOT NULL DEFAULT '100.00',
  `description` varchar(255) NOT NULL DEFAULT '',
  `status` tinyint NOT NULL DEFAULT '1',
  `sort` int NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fa_role_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_role_permissions` (
  `role_id` int unsigned NOT NULL,
  `permission_id` int unsigned NOT NULL,
  PRIMARY KEY (`role_id`,`permission_id`),
  KEY `idx_permission` (`permission_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fa_roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_roles` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(60) NOT NULL,
  `name` varchar(80) NOT NULL,
  `description` varchar(255) NOT NULL DEFAULT '',
  `data_scope` varchar(30) NOT NULL DEFAULT 'self',
  `is_super` tinyint NOT NULL DEFAULT '0',
  `status` tinyint NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fa_service_monitors`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_service_monitors` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `service_id` int unsigned NOT NULL,
  `user_id` int unsigned NOT NULL,
  `enabled` tinyint NOT NULL DEFAULT '0',
  `notify_email` tinyint NOT NULL DEFAULT '1',
  `notify_sms` tinyint NOT NULL DEFAULT '0',
  `cpu_threshold` decimal(5,2) NOT NULL DEFAULT '90.00',
  `mem_threshold` decimal(5,2) NOT NULL DEFAULT '90.00',
  `flow_threshold` int NOT NULL DEFAULT '0',
  `offline_alert` tinyint NOT NULL DEFAULT '1',
  `interval_minutes` int NOT NULL DEFAULT '5',
  `last_check_at` datetime DEFAULT NULL,
  `last_cpu` decimal(6,2) DEFAULT NULL,
  `last_mem` decimal(6,2) DEFAULT NULL,
  `last_flow` decimal(12,2) DEFAULT NULL,
  `last_status` varchar(20) NOT NULL DEFAULT '',
  `last_alert_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_service` (`service_id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_enabled` (`enabled`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fa_service_transfers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_service_transfers` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `number` varchar(40) NOT NULL,
  `service_id` int unsigned NOT NULL,
  `from_user_id` int unsigned NOT NULL,
  `to_user_id` int unsigned NOT NULL,
  `reason` varchar(255) NOT NULL DEFAULT '',
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `admin_id` int unsigned NOT NULL DEFAULT '0',
  `admin_note` varchar(255) NOT NULL DEFAULT '',
  `reviewed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_number` (`number`),
  KEY `idx_service` (`service_id`),
  KEY `idx_from` (`from_user_id`),
  KEY `idx_to` (`to_user_id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fa_services`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_services` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `product_id` int unsigned NOT NULL DEFAULT '0',
  `supplier_id` int unsigned NOT NULL DEFAULT '0',
  `upstream_id` varchar(60) NOT NULL DEFAULT '',
  `upstream_host_id` varchar(60) NOT NULL DEFAULT '',
  `upstream_order_id` varchar(60) NOT NULL DEFAULT '',
  `upstream_invoice_id` varchar(60) NOT NULL DEFAULT '',
  `name` varchar(190) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `cycle` varchar(20) NOT NULL DEFAULT 'monthly',
  `amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `first_amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `reg_at` datetime DEFAULT NULL,
  `due_at` datetime DEFAULT NULL,
  `suspend_at` datetime DEFAULT NULL,
  `suspend_reason` varchar(255) NOT NULL DEFAULT '',
  `terminate_at` datetime DEFAULT NULL,
  `remind_stage` tinyint NOT NULL DEFAULT '0',
  `ip` varchar(190) NOT NULL DEFAULT '',
  `username` varchar(190) NOT NULL DEFAULT '',
  `password` varchar(190) NOT NULL DEFAULT '',
  `config_options` text COMMENT '购买时选择的配置项 JSON',
  `config_snapshot` text COMMENT '下单时的实际配置快照 JSON',
  `custom_fields` text COMMENT '自定义字段 JSON',
  `notes` text,
  `auto_renew` tinyint(1) NOT NULL DEFAULT '0' COMMENT '到期自动续费',
  `host_snapshot` mediumtext COMMENT '实例配置快照 JSON',
  `host_snapshot_at` datetime DEFAULT NULL,
  `sync_status` varchar(20) NOT NULL DEFAULT '' COMMENT 'pending/synced/failed',
  `sync_action` varchar(20) NOT NULL DEFAULT '',
  `sync_error` varchar(500) NOT NULL DEFAULT '',
  `last_sync_at` datetime DEFAULT NULL,
  `reinstall_at` datetime DEFAULT NULL,
  `reinstall_status` varchar(20) NOT NULL DEFAULT '',
  `reinstall_os` varchar(100) NOT NULL DEFAULT '',
  `order_id` int unsigned NOT NULL DEFAULT '0',
  `invoice_id` int unsigned NOT NULL DEFAULT '0',
  `imported` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_status` (`status`),
  KEY `idx_due_at` (`due_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fa_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_settings` (
  `k` varchar(60) NOT NULL,
  `v` text,
  PRIMARY KEY (`k`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fa_slides`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_slides` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `source_id` int unsigned NOT NULL DEFAULT '0',
  `title` varchar(255) NOT NULL DEFAULT '',
  `content` varchar(255) NOT NULL DEFAULT '',
  `label` varchar(60) NOT NULL DEFAULT '',
  `description` varchar(500) NOT NULL DEFAULT '',
  `btn` varchar(60) NOT NULL DEFAULT '',
  `url` varchar(255) NOT NULL DEFAULT '',
  `image` varchar(255) NOT NULL DEFAULT '',
  `sort` int NOT NULL DEFAULT '0',
  `enabled` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_source` (`source_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fa_sms_codes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_sms_codes` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `phone` varchar(20) NOT NULL DEFAULT '',
  `purpose` varchar(20) NOT NULL DEFAULT 'register' COMMENT 'register/login/reset/bind',
  `code_hash` varchar(255) NOT NULL DEFAULT '',
  `expires_at` datetime NOT NULL,
  `attempts` tinyint unsigned NOT NULL DEFAULT '0',
  `ip` varchar(45) NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `phone_purpose` (`phone`,`purpose`,`created_at`),
  KEY `ip_created` (`ip`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='短信验证码';
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fa_staff`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_staff` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(60) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `display_name` varchar(190) NOT NULL,
  `email` varchar(190) NOT NULL DEFAULT '',
  `phone` varchar(40) NOT NULL DEFAULT '',
  `department_id` int unsigned NOT NULL DEFAULT '0',
  `status` tinyint NOT NULL DEFAULT '1',
  `is_super` tinyint NOT NULL DEFAULT '0',
  `last_login_at` datetime DEFAULT NULL,
  `last_login_ip` varchar(45) NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_username` (`username`),
  KEY `idx_department` (`department_id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fa_staff_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_staff_logs` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `staff_id` int unsigned NOT NULL DEFAULT '0',
  `action` varchar(80) NOT NULL,
  `target_type` varchar(40) NOT NULL DEFAULT '',
  `target_id` int unsigned NOT NULL DEFAULT '0',
  `detail` text,
  `ip` varchar(45) NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_staff` (`staff_id`),
  KEY `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fa_staff_roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_staff_roles` (
  `staff_id` int unsigned NOT NULL,
  `role_id` int unsigned NOT NULL,
  PRIMARY KEY (`staff_id`,`role_id`),
  KEY `idx_role` (`role_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fa_suppliers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_suppliers` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(190) NOT NULL,
  `type` varchar(20) NOT NULL DEFAULT 'idcsmart',
  `api` varchar(255) NOT NULL DEFAULT '',
  `login_url` varchar(255) NOT NULL DEFAULT '' COMMENT '前台登录地址',
  `api_user` varchar(190) NOT NULL DEFAULT '',
  `api_key` varchar(255) NOT NULL DEFAULT '',
  `currency` varchar(10) NOT NULL DEFAULT 'CNY' COMMENT '上游结算币种',
  `rate` decimal(10,4) NOT NULL DEFAULT '1.0000' COMMENT '汇率（上游币种->人民币）',
  `price_basis` varchar(20) NOT NULL DEFAULT 'agent' COMMENT '取价方式 agent/standard',
  `enabled` tinyint(1) NOT NULL DEFAULT '1',
  `auto_provision` tinyint(1) NOT NULL DEFAULT '0',
  `sync_groups` tinyint(1) NOT NULL DEFAULT '1' COMMENT '同步上游分组',
  `markup_type` varchar(10) NOT NULL DEFAULT 'percent',
  `markup_value` decimal(10,2) NOT NULL DEFAULT '0.00',
  `renew_markup_type` varchar(10) NOT NULL DEFAULT 'percent' COMMENT '续费加价方式',
  `renew_markup_value` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '续费加价数值',
  `group_names` text,
  `last_sync_at` datetime DEFAULT NULL COMMENT '最近同步时间',
  `remark` varchar(255) NOT NULL DEFAULT '' COMMENT '备注',
  `created_at` datetime NOT NULL,
  `health_ok` tinyint(1) DEFAULT NULL,
  `health_msg` varchar(500) DEFAULT NULL,
  `health_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fa_throttles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_throttles` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `bucket` varchar(120) NOT NULL DEFAULT '',
  `hits` int unsigned NOT NULL DEFAULT '0',
  `reset_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bucket` (`bucket`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='服务端限流计数器';
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fa_ticket_attachments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_ticket_attachments` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `ticket_id` int unsigned NOT NULL,
  `message_id` int unsigned NOT NULL DEFAULT '0',
  `uploader_type` varchar(20) NOT NULL DEFAULT 'customer',
  `uploader_id` int unsigned NOT NULL DEFAULT '0',
  `name` varchar(190) NOT NULL DEFAULT '',
  `path` varchar(255) NOT NULL,
  `mime` varchar(100) NOT NULL DEFAULT '',
  `size` int unsigned NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ticket` (`ticket_id`),
  KEY `idx_message` (`message_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fa_ticket_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_ticket_messages` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `ticket_id` int unsigned NOT NULL,
  `sender_type` varchar(20) NOT NULL DEFAULT 'customer',
  `sender_id` int unsigned NOT NULL DEFAULT '0',
  `content` longtext NOT NULL,
  `is_internal` tinyint NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ticket` (`ticket_id`),
  KEY `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fa_ticket_transfers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_ticket_transfers` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `ticket_id` int unsigned NOT NULL,
  `from_staff_id` int unsigned NOT NULL DEFAULT '0',
  `to_staff_id` int unsigned NOT NULL DEFAULT '0',
  `from_department_id` int unsigned NOT NULL DEFAULT '0',
  `to_department_id` int unsigned NOT NULL DEFAULT '0',
  `reason` varchar(255) NOT NULL DEFAULT '',
  `accepted_at` datetime DEFAULT NULL,
  `created_by` int unsigned NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ticket` (`ticket_id`),
  KEY `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fa_tickets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_tickets` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `number` varchar(40) NOT NULL,
  `user_id` int unsigned NOT NULL DEFAULT '0',
  `type` varchar(20) NOT NULL DEFAULT 'tech',
  `priority` varchar(20) NOT NULL DEFAULT 'normal',
  `status` varchar(20) NOT NULL DEFAULT 'new',
  `department_id` int unsigned NOT NULL DEFAULT '0',
  `assignee_id` int unsigned NOT NULL DEFAULT '0',
  `subject` varchar(255) NOT NULL,
  `content` longtext,
  `order_id` int unsigned NOT NULL DEFAULT '0',
  `service_id` int unsigned NOT NULL DEFAULT '0',
  `source` varchar(20) NOT NULL DEFAULT 'web',
  `sla_due_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_number` (`number`),
  KEY `idx_user` (`user_id`),
  KEY `idx_type` (`type`),
  KEY `idx_status` (`status`),
  KEY `idx_assignee` (`assignee_id`),
  KEY `idx_department` (`department_id`),
  KEY `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fa_tutorials`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_tutorials` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(190) NOT NULL DEFAULT '',
  `category` varchar(60) NOT NULL DEFAULT '',
  `summary` text,
  `content` longtext,
  `cover` varchar(255) NOT NULL DEFAULT '',
  `file_path` varchar(255) NOT NULL DEFAULT '',
  `file_name` varchar(190) NOT NULL DEFAULT '',
  `file_size` int unsigned NOT NULL DEFAULT '0',
  `file_type` varchar(40) NOT NULL DEFAULT '',
  `sort` int NOT NULL DEFAULT '0',
  `enabled` tinyint(1) NOT NULL DEFAULT '1',
  `views` int unsigned NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `category` (`category`),
  KEY `enabled_sort` (`enabled`,`sort`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='教程中心';
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fa_user_agreements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_user_agreements` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `type` varchar(20) NOT NULL,
  `version` varchar(40) NOT NULL,
  `accepted_at` datetime NOT NULL,
  `ip` varchar(45) NOT NULL DEFAULT '',
  `user_agent` varchar(255) NOT NULL DEFAULT '',
  `source` varchar(20) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_type_version` (`user_id`,`type`,`version`),
  KEY `idx_user_type` (`user_id`,`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fa_users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_users` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `email` varchar(190) NOT NULL DEFAULT '',
  `phone` varchar(20) DEFAULT NULL COMMENT '手机号',
  `phone_verified_at` datetime DEFAULT NULL COMMENT '手机号验证时间',
  `password_hash` varchar(255) NOT NULL,
  `display_name` varchar(190) NOT NULL DEFAULT '',
  `balance` decimal(10,2) NOT NULL DEFAULT '0.00',
  `role` varchar(20) NOT NULL DEFAULT 'customer',
  `reseller_level_id` int unsigned NOT NULL DEFAULT '0',
  `referrer_id` int unsigned NOT NULL DEFAULT '0',
  `referral_code` varchar(16) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `session_version` int unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_referral_code` (`referral_code`),
  UNIQUE KEY `uq_phone` (`phone`),
  KEY `idx_email` (`email`),
  KEY `idx_display_name` (`display_name`),
  KEY `idx_referrer` (`referrer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fa_wechat_bindings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fa_wechat_bindings` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL DEFAULT '0',
  `app_type` varchar(10) NOT NULL DEFAULT 'mp' COMMENT 'mp=公众号 open=开放平台',
  `openid` varchar(128) NOT NULL DEFAULT '',
  `unionid` varchar(128) NOT NULL DEFAULT '',
  `nickname` varchar(100) NOT NULL DEFAULT '',
  `avatar` varchar(255) NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_openid` (`app_type`,`openid`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='微信登录绑定';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

