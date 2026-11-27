<?php
$hubLabel = '权限管理导航';
$hubTabs  = array(
	array( 'label' => '员工账号', 'icon' => 'bi-person-badge', 'url' => 'admin/staff', 'match' => array( '/admin/staff' ), 'permission' => 'staff.view' ),
	array( 'label' => '角色权限', 'icon' => 'bi-person-gear', 'url' => 'admin/roles', 'match' => array( '/admin/roles' ), 'permission' => 'role.view' ),
);
include __DIR__ . '/hub-tabs.php';
