<?php
$hubLabel = '营销推广导航';
$hubTabs  = array(
	array( 'label' => '优惠码', 'icon' => 'bi-ticket-perforated', 'url' => 'admin/coupons', 'match' => array( '/admin/coupons' ), 'permission' => 'coupon.view' ),
	array( 'label' => '推介记录', 'icon' => 'bi-people', 'url' => 'admin/referrals', 'match' => array( '/admin/referrals' ), 'permission' => 'referral.view' ),
	array( 'label' => '推介设置', 'icon' => 'bi-sliders', 'url' => 'admin/settings/referral', 'match' => array( '/admin/settings/referral' ), 'permission' => 'settings.referral' ),
);
include __DIR__ . '/hub-tabs.php';
