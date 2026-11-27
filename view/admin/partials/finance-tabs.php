<?php
$hubLabel = '财务中心导航';
$hubTabs  = array(
	array( 'label' => '财务概览', 'icon' => 'bi-cash-coin', 'url' => 'admin/finance', 'match' => array( '/admin/orders', '/admin/invoices' ), 'match_exact' => array( '/admin/finance' ), 'permission_any' => array( 'finance.order.view', 'finance.invoice.view', 'finance.service.view' ) ),
	array( 'label' => '订单明细', 'icon' => 'bi-receipt', 'url' => 'admin/finance/orders', 'match' => array( '/admin/finance/orders' ), 'permission' => 'finance.order.view' ),
	array( 'label' => '账单明细', 'icon' => 'bi-file-earmark-text', 'url' => 'admin/finance/invoices', 'match' => array( '/admin/finance/invoices' ), 'permission' => 'finance.invoice.view' ),
	array( 'label' => '服务明细', 'icon' => 'bi-server', 'url' => 'admin/finance/services', 'match' => array( '/admin/finance/services' ), 'permission' => 'finance.service.view' ),
	array( 'label' => '服务过户', 'icon' => 'bi-arrow-left-right', 'url' => 'admin/service-transfers', 'match' => array( '/admin/service-transfers' ), 'permission' => 'finance.service.manage' ),
	array( 'label' => '充值审核', 'icon' => 'bi-cash-stack', 'url' => 'admin/recharges', 'match' => array( '/admin/recharges' ), 'permission' => 'recharge.view' ),
	array( 'label' => '退款审批', 'icon' => 'bi-arrow-counterclockwise', 'url' => 'admin/refunds', 'match' => array( '/admin/refunds' ), 'permission' => 'finance.refund.approve' ),
	array( 'label' => '发票申请', 'icon' => 'bi-receipt-cutoff', 'url' => 'admin/invoice-requests', 'match' => array( '/admin/invoice-requests' ), 'permission' => 'finance.invoice.manage' ),
);
include __DIR__ . '/hub-tabs.php';
