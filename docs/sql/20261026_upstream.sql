-- 上下游（智简魔方 V10 / 魔方财务）对接
-- 一次性执行：mysql -uroot fubi < docs/sql/20261026_upstream.sql

ALTER TABLE `fa_suppliers`
    ADD COLUMN `login_url` varchar(255) NOT NULL DEFAULT '' COMMENT '前台登录地址' AFTER `api`,
    ADD COLUMN `currency` varchar(10) NOT NULL DEFAULT 'CNY' COMMENT '上游结算币种' AFTER `api_key`,
    ADD COLUMN `rate` decimal(10,4) NOT NULL DEFAULT '1.0000' COMMENT '汇率（上游币种->人民币）' AFTER `currency`,
    ADD COLUMN `price_basis` varchar(20) NOT NULL DEFAULT 'agent' COMMENT '取价方式 agent/standard' AFTER `rate`,
    ADD COLUMN `renew_markup_type` varchar(10) NOT NULL DEFAULT 'percent' COMMENT '续费加价方式' AFTER `markup_value`,
    ADD COLUMN `renew_markup_value` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '续费加价数值' AFTER `renew_markup_type`,
    ADD COLUMN `sync_groups` tinyint(1) NOT NULL DEFAULT '1' COMMENT '同步上游分组' AFTER `auto_provision`,
    ADD COLUMN `last_sync_at` datetime DEFAULT NULL COMMENT '最近同步时间' AFTER `group_names`,
    ADD COLUMN `remark` varchar(255) NOT NULL DEFAULT '' COMMENT '备注' AFTER `last_sync_at`;

CREATE TABLE IF NOT EXISTS `fa_product_groups` (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `supplier_id` int unsigned NOT NULL DEFAULT '0' COMMENT '供应商ID，0为本地自定义',
    `upstream_group_id` varchar(60) NOT NULL DEFAULT '' COMMENT '上游分组ID',
    `name` varchar(190) NOT NULL DEFAULT '' COMMENT '上游分组名称',
    `local_name` varchar(190) NOT NULL DEFAULT '' COMMENT '本地展示名称',
    `cat` varchar(40) NOT NULL DEFAULT 'featured' COMMENT '前台分类',
    `parent_id` int unsigned NOT NULL DEFAULT '0',
    `sort` int NOT NULL DEFAULT '0',
    `enabled` tinyint(1) NOT NULL DEFAULT '1',
    `is_custom` tinyint(1) NOT NULL DEFAULT '0' COMMENT '是否本地自定义分组',
    `markup_type` varchar(10) NOT NULL DEFAULT '' COMMENT '空则继承供应商',
    `markup_value` decimal(10,2) NOT NULL DEFAULT '0.00',
    `renew_markup_type` varchar(10) NOT NULL DEFAULT '',
    `renew_markup_value` decimal(10,2) NOT NULL DEFAULT '0.00',
    `created_at` datetime NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_supplier_upstream` (`supplier_id`, `upstream_group_id`),
    KEY `idx_supplier` (`supplier_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='商品分组';

ALTER TABLE `fa_products`
    ADD COLUMN `group_id` int unsigned NOT NULL DEFAULT '0' COMMENT '本地分组ID' AFTER `cat`,
    ADD COLUMN `upstream_group_id` varchar(60) NOT NULL DEFAULT '' COMMENT '上游分组ID' AFTER `group_id`,
    ADD COLUMN `upstream_price` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '上游代理价' AFTER `cost`,
    ADD COLUMN `cycle_price` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '本地周期总价' AFTER `upstream_price`,
    ADD COLUMN `upstream_currency` varchar(10) NOT NULL DEFAULT 'CNY' AFTER `upstream_price`,
    ADD COLUMN `upstream_cycle` varchar(30) NOT NULL DEFAULT 'monthly' COMMENT '上游默认周期' AFTER `upstream_currency`,
    ADD COLUMN `upstream_pay_type` varchar(30) NOT NULL DEFAULT '' AFTER `upstream_cycle`,
    ADD COLUMN `price_basis` varchar(20) NOT NULL DEFAULT '' COMMENT '空则继承供应商' AFTER `upstream_pay_type`,
    ADD COLUMN `markup_type` varchar(10) NOT NULL DEFAULT '' COMMENT '空则继承供应商' AFTER `price_basis`,
    ADD COLUMN `markup_value` decimal(10,2) NOT NULL DEFAULT '0.00' AFTER `markup_type`,
    ADD COLUMN `renew_markup_type` varchar(10) NOT NULL DEFAULT '' AFTER `markup_value`,
    ADD COLUMN `renew_markup_value` decimal(10,2) NOT NULL DEFAULT '0.00' AFTER `renew_markup_type`,
    ADD COLUMN `price_locked` tinyint(1) NOT NULL DEFAULT '0' COMMENT '手动锁定售价，同步不覆盖' AFTER `renew_markup_value`,
    ADD COLUMN `stock` int NOT NULL DEFAULT '-1' COMMENT '-1不限' AFTER `price_locked`,
    ADD COLUMN `prices` text COMMENT '各周期上游价 JSON' AFTER `stock`,
    ADD COLUMN `sync_status` varchar(20) NOT NULL DEFAULT 'synced' COMMENT 'synced/missing/manual' AFTER `prices`,
    ADD COLUMN `raw` mediumtext COMMENT '上游原始数据 JSON' AFTER `sync_status`,
    ADD COLUMN `synced_at` datetime DEFAULT NULL AFTER `raw`,
    ADD COLUMN `purchase_options` mediumtext COMMENT '上游购买选项 JSON' AFTER `synced_at`,
    ADD COLUMN `config_synced_at` datetime DEFAULT NULL AFTER `purchase_options`,
    ADD KEY `idx_group` (`group_id`),
    ADD KEY `idx_supplier_upstream` (`supplier_id`, `upstream_id`);

ALTER TABLE `fa_orders`
    ADD COLUMN `supplier_id` int unsigned NOT NULL DEFAULT '0' AFTER `user_id`,
    ADD COLUMN `upstream_order_id` varchar(60) NOT NULL DEFAULT '' AFTER `gateway`,
    ADD COLUMN `upstream_invoice_id` varchar(60) NOT NULL DEFAULT '' AFTER `upstream_order_id`,
    ADD COLUMN `upstream_status` varchar(30) NOT NULL DEFAULT '' AFTER `upstream_invoice_id`,
    ADD COLUMN `sync_error` varchar(500) NOT NULL DEFAULT '' AFTER `upstream_status`;

ALTER TABLE `fa_invoices`
    ADD COLUMN `supplier_id` int unsigned NOT NULL DEFAULT '0' AFTER `user_id`,
    ADD COLUMN `upstream_order_id` varchar(60) NOT NULL DEFAULT '' AFTER `gateway`,
    ADD COLUMN `upstream_invoice_id` varchar(60) NOT NULL DEFAULT '' AFTER `upstream_order_id`,
    ADD COLUMN `upstream_status` varchar(30) NOT NULL DEFAULT '' AFTER `upstream_invoice_id`,
    ADD COLUMN `sync_error` varchar(500) NOT NULL DEFAULT '' AFTER `upstream_status`;

ALTER TABLE `fa_services`
    ADD COLUMN `upstream_order_id` varchar(60) NOT NULL DEFAULT '' AFTER `upstream_host_id`,
    ADD COLUMN `upstream_invoice_id` varchar(60) NOT NULL DEFAULT '' AFTER `upstream_order_id`,
    ADD COLUMN `config_options` text COMMENT '购买时选择的配置项 JSON' AFTER `password`,
    ADD COLUMN `custom_fields` text COMMENT '自定义字段 JSON' AFTER `config_options`,
    ADD COLUMN `sync_status` varchar(20) NOT NULL DEFAULT '' COMMENT 'pending/synced/failed' AFTER `notes`,
    ADD COLUMN `sync_error` varchar(500) NOT NULL DEFAULT '' AFTER `sync_status`,
    ADD COLUMN `last_sync_at` datetime DEFAULT NULL AFTER `sync_error`;

INSERT INTO `fa_permissions` (`code`, `name`, `parent_id`, `status`, `created_at`)
SELECT 'supplier.manage', '管理供应商', 18, 1, NOW()
WHERE NOT EXISTS (SELECT 1 FROM `fa_permissions` WHERE `code` = 'supplier.manage');

INSERT INTO `fa_permissions` (`code`, `name`, `parent_id`, `status`, `created_at`)
SELECT 'supplier.sync', '同步上游商品', 18, 1, NOW()
WHERE NOT EXISTS (SELECT 1 FROM `fa_permissions` WHERE `code` = 'supplier.sync');

INSERT INTO `fa_permissions` (`code`, `name`, `parent_id`, `status`, `created_at`)
SELECT 'product.price.manage', '调整商品价格', 18, 1, NOW()
WHERE NOT EXISTS (SELECT 1 FROM `fa_permissions` WHERE `code` = 'product.price.manage');

ALTER TABLE `fa_products`
    ADD COLUMN `description_html` mediumtext COMMENT '上游原始描述 HTML' AFTER `description`;

ALTER TABLE `fa_products`
    ADD COLUMN `desc_lines` tinyint unsigned NOT NULL DEFAULT '4' COMMENT '列表描述显示行数' AFTER `description_html`,
    ADD COLUMN `show_specs` tinyint(1) NOT NULL DEFAULT '1' COMMENT '列表显示规格标签' AFTER `desc_lines`;

-- 实名认证（百度智能云人脸识别）
ALTER TABLE `fa_realname_verifications`
    ADD COLUMN `face_image` varchar(255) NOT NULL DEFAULT '' AFTER `id_back`,
    ADD COLUMN `verify_score` decimal(5,2) NOT NULL DEFAULT '0.00' AFTER `face_image`,
    ADD COLUMN `verify_source` varchar(20) NOT NULL DEFAULT '' AFTER `verify_score`;

INSERT INTO `fa_permissions` (`code`, `name`, `parent_id`, `type`, `sort`, `status`, `created_at`)
SELECT 'settings.realname', '实名认证设置', 0, 'menu', 60, 1, NOW()
WHERE NOT EXISTS (SELECT 1 FROM `fa_permissions` WHERE `code` = 'settings.realname');
