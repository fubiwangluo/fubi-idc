-- 商品分组：支持两级分组与分组介绍
ALTER TABLE `fa_product_groups`
    ADD COLUMN `description` text NULL COMMENT '分组介绍（前台展示）' AFTER `local_name`;
