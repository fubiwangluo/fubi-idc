<?php
/**
 * 后台 · 账单详情。
 *
 * @var array $invoice
 * @var mixed $user
 * @var mixed $order
 * @var mixed $service
 * @var mixed $refund
 * @var mixed $referral
 */
$typeMap = array( 'new' => '新购', 'renew' => '续费', 'recharge' => '充值' );
$items   = (array) ( $invoice['items'] ?? array() );
?>
<?php include __DIR__ . '/partials/finance-tabs.php'; ?>

<div class="admin-card">
	<div class="admin-card__head">
		<div>
			<h2 class="admin-card__title">账单 <?php echo e( $invoice['number'] ); ?></h2>
			<p class="admin-card__desc">
				<?php echo e( $typeMap[ $invoice['type'] ] ?? $invoice['type'] ); ?>
				· <?php echo e( status_label( $invoice['status'] ) ); ?>
				· 创建于 <?php echo e( $invoice['created_at'] ); ?>
			</p>
		</div>
		<div class="d-flex gap-2">
			<a class="btn btn-light btn-sm" href="<?php echo fubi_url( 'admin/finance' ); ?>">返回财务</a>
			<?php if ( 'unpaid' === $invoice['status'] && admin_can( 'finance.invoice.cancel' ) ) : ?>
				<form method="post" action="<?php echo fubi_url( 'admin/invoices/' . (int) $invoice['id'] . '/cancel' ); ?>" onsubmit="return confirm('确认取消这笔未支付账单吗？');">
					<?php echo admin_csrf_field(); ?>
					<button class="btn btn-sm btn-light" type="submit">取消账单</button>
				</form>
			<?php endif; ?>
			<?php if ( 'unpaid' === $invoice['status'] && admin_can( 'finance.invoice.confirm' ) ) : ?>
				<form method="post" action="<?php echo fubi_url( 'admin/invoices/' . (int) $invoice['id'] . '/confirm' ); ?>" onsubmit="return confirm('确认已收到该账单的线下转账?');">
					<?php echo admin_csrf_field(); ?>
					<button class="btn btn-sm btn-primary" type="submit">确认收款</button>
				</form>
			<?php endif; ?>
		</div>
	</div>
</div>

<div class="admin-stats">
	<div class="admin-stat admin-stat--green"><span class="admin-stat__icon"><i class="bi bi-cash"></i></span><div><div class="admin-stat__label">账单金额</div><div class="admin-stat__value">¥<?php echo e( number_format( (float) $invoice['total'], 2 ) ); ?></div></div></div>
	<div class="admin-stat"><span class="admin-stat__icon"><i class="bi bi-person"></i></span><div><div class="admin-stat__label">客户</div><div class="admin-stat__value" style="font-size:16px"><?php echo e( $user ? ( $user['display_name'] ?: $user['email'] ) : ( '#' . (int) $invoice['user_id'] ) ); ?></div></div></div>
	<div class="admin-stat admin-stat--orange"><span class="admin-stat__icon"><i class="bi bi-credit-card"></i></span><div><div class="admin-stat__label">支付方式</div><div class="admin-stat__value" style="font-size:16px"><?php echo e( $invoice['gateway'] ?: '—' ); ?></div></div></div>
	<div class="admin-stat admin-stat--red"><span class="admin-stat__icon"><i class="bi bi-clock"></i></span><div><div class="admin-stat__label">支付时间</div><div class="admin-stat__value" style="font-size:14px"><?php echo e( $invoice['paid_at'] ?: '未支付' ); ?></div></div></div>
</div>

<div class="admin-card">
	<div class="admin-card__head"><h2 class="admin-card__title">账单明细</h2></div>
	<div class="table-wrap"><table class="table align-middle">
		<thead><tr><th>商品</th><th>周期</th><th>数量</th><th>金额</th></tr></thead>
		<tbody>
			<?php foreach ( $items as $it ) : ?>
				<tr>
					<td><?php echo e( $it['name'] ?? '—' ); ?></td>
					<td><?php echo e( isset( $it['cycle'] ) ? cycle_name( (string) $it['cycle'] ) : '—' ); ?></td>
					<td><?php echo (int) ( $it['qty'] ?? 1 ); ?></td>
					<td>¥<?php echo e( number_format( (float) ( $it['amount'] ?? 0 ), 2 ) ); ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table></div>
</div>

<div class="admin-card">
	<div class="admin-card__head"><h2 class="admin-card__title">关联信息</h2></div>
	<div class="row g-3 small">
		<div class="col-md-6">
			<div>订单：<?php if ( $order ) : ?><a href="<?php echo fubi_url( 'admin/orders/' . (int) $order['id'] ); ?>"><?php echo e( $order['number'] ); ?></a><?php else : ?>—<?php endif; ?></div>
			<div>服务：<?php echo $service ? '#' . (int) $service['id'] . ' ' . e( $service['name'] ) : '—'; ?></div>
			<div>到期时间：<?php echo e( $invoice['due_at'] ?: '—' ); ?></div>
			<div>优惠：<?php echo (float) $invoice['discount'] > 0 ? '-¥' . e( money( (float) $invoice['discount'] ) ) . ( $invoice['coupon_code'] ? '（' . e( $invoice['coupon_code'] ) . '）' : '' ) : '—'; ?></div>
		</div>
		<div class="col-md-6">
			<div>退款：<?php echo $refund ? e( $refund['number'] ) . ' · ' . e( status_label( $refund['status'] ) ) : '—'; ?></div>
			<div>推介佣金：<?php echo $referral ? '¥' . e( number_format( (float) $referral['commission'], 2 ) ) . ' · ' . e( $referral['status'] ) : '—'; ?></div>
			<div>同步错误：<?php echo e( $invoice['sync_error'] ?: '—' ); ?></div>
		</div>
	</div>
</div>
