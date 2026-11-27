<?php
$hubLabel = '商品与上游导航';
$hubTabs  = array(
	array( 'label' => '产品管理', 'icon' => 'bi-boxes', 'url' => 'admin/products', 'match' => array( '/admin/products' ), 'permission' => 'product.view' ),
	array( 'label' => '上游供应商', 'icon' => 'bi-cloud-arrow-down', 'url' => 'admin/suppliers', 'match' => array( '/admin/suppliers' ), 'permission' => 'supplier.view' ),
	array( 'label' => '批量上架', 'icon' => 'bi-cloud-upload', 'url' => 'admin/shelf', 'match' => array( '/admin/shelf' ), 'permission' => 'product.view' ),
	array( 'label' => '商品分组', 'icon' => 'bi-folder2-open', 'url' => 'admin/product-groups', 'match' => array( '/admin/product-groups' ), 'permission' => 'product.view' ),
	array( 'label' => '代理等级', 'icon' => 'bi-award', 'url' => 'admin/reseller-levels', 'match' => array( '/admin/reseller-levels' ), 'permission' => 'product.reseller.view' ),
	array( 'label' => '代理价格', 'icon' => 'bi-tags', 'url' => 'admin/reseller-prices', 'match' => array( '/admin/reseller-prices' ), 'permission' => 'product.reseller.view' ),
);
include __DIR__ . '/hub-tabs.php';
