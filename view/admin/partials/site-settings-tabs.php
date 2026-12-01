<?php
$hubLabel = '网站设置导航';
$hubTabs  = array(
	array( 'label' => '网站标题', 'icon' => 'bi-type-h1', 'url' => 'admin/settings/site', 'match' => array( '/admin/settings/site' ), 'permission' => 'settings.site' ),
	array( 'label' => '首页设置', 'icon' => 'bi-house-gear', 'url' => 'admin/settings/home', 'match' => array( '/admin/settings/home' ), 'permission' => 'settings.home' ),
	array( 'label' => '经典首页内容', 'icon' => 'bi-layout-text-window', 'url' => 'admin/settings/home-classic', 'match' => array( '/admin/settings/home-classic' ), 'permission' => 'settings.home' ),
	array( 'label' => '页脚设置', 'icon' => 'bi-layout-text-window-reverse', 'url' => 'admin/settings/footer', 'match' => array( '/admin/settings/footer' ), 'permission' => 'settings.footer' ),
	array( 'label' => '404 页面', 'icon' => 'bi-signpost-split', 'url' => 'admin/settings/notfound', 'match' => array( '/admin/settings/notfound' ), 'permission' => 'settings.notfound' ),
	array( 'label' => '导航设置', 'icon' => 'bi-list-nested', 'url' => 'admin/settings/nav', 'match' => array( '/admin/settings/nav' ), 'permission' => 'settings.nav' ),
	array( 'label' => '旧版资源清理', 'icon' => 'bi-brush', 'url' => 'admin/settings/legacy', 'match' => array( '/admin/settings/legacy' ), 'permission' => 'settings.legacy' ),
	array( 'label' => '法律条款', 'icon' => 'bi-file-earmark-text', 'url' => 'admin/settings/legal', 'match' => array( '/admin/settings/legal' ), 'permission' => 'settings.legal' ),
);
include __DIR__ . '/hub-tabs.php';
