<?php
$hubLabel = '内容运营导航';
$hubTabs  = array(
	array( 'label' => '网站资讯', 'icon' => 'bi-newspaper', 'url' => 'admin/docs/news', 'match' => array( '/admin/docs/news' ), 'permission' => 'doc.view' ),
	array( 'label' => '网站公告', 'icon' => 'bi-megaphone', 'url' => 'admin/docs/announcement', 'match' => array( '/admin/docs/announcement' ), 'permission' => 'doc.view' ),
	array( 'label' => '资源下载', 'icon' => 'bi-download', 'url' => 'admin/docs/downloads', 'match' => array( '/admin/docs/downloads' ), 'permission' => 'doc.view' ),
	array( 'label' => '教程中心', 'icon' => 'bi-mortarboard', 'url' => 'admin/tutorials', 'match' => array( '/admin/tutorials' ), 'permission' => 'doc.view' ),
	array( 'label' => '最新活动', 'icon' => 'bi-calendar-event', 'url' => 'admin/activities', 'match' => array( '/admin/activities' ), 'permission' => 'activity.view' ),
	array( 'label' => '媒体库', 'icon' => 'bi-images', 'url' => 'admin/media', 'match' => array( '/admin/media' ), 'permission' => 'media.view' ),
);
include __DIR__ . '/hub-tabs.php';
