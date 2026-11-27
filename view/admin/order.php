<?php
/**
 * 后台 · 订单详情。
 *
 * @var array $order
 * @var mixed $user
 * @var array $invoices
 * @var array $services
 */
$items = (array) ( $order['items'] ?? array() );
?>
<?php include __DIR__ . '/partials/finance-tabs.php'; ?>

<div class="admin-card">
	<div class="admin-card__head">
		<div>
			<h2 class="admin-card__title">订单 <?php echo e( $order['number'] ); ?></h2>
			<p class="admin-card__desc"><?php echo e( status_label( $order['status'] ) ); ?> · 创建于 <?php echo e( $order['created_at'] ); ?></p>
		</div>
		<a class="btn btn-light btn-sm" href="<?php echo fubi_url( 'admin/finance' ); ?>">返回财务</a>
	</div>
</div>

<div class="admin-stats">
	<div class="admin-stat admin-stat--green"><span class="admin-stat__icon"><i class="bi bi-cash"></i></span><div><div class="admin-stat__label">订单金额</div><div class="admin-stat__value">¥<?php echo e( number_format( (float) $order['amount'], 2 ) ); ?></div></div></div>
	<div class="admin-stat"><span class="admin-stat__icon"><i class="bi bi-person"></i></span><div><div class="admin-stat__label">客户</div><div class="admin-stat__value" style="font-size:16px"><?php echo e( $user ? ( $user['display_name'] ?: $user['email'] ) : ( '#' . (int) $order['user_id'] ) ); ?></div></div></div>
	<div class="admin-stat admin-stat--orange"><span class="admin-stat__icon"><i class="bi bi-credit-card"></i></span><div><div class="admin-stat__label">支付方式</div><div class="admin-stat__value" style="font-size:16px"><?php echo e( $order['gateway'] ?: '—' ); ?></div></div></div>
	<div class="admin-stat admin-stat--red"><span class="admin-stat__icon"><i class="bi bi-clock"></i></span><div><div class="admin-stat__label">支付时间</div><div class="admin-stat__value" style="font-size:14px"><?php echo e( $order['paid_at'] ?: '未支付' ); ?></div></div></div>
</div>

<div class="admin-card">
	<div class="admin-card__head"><h2 class="admin-card__title">订单明细</h2></div>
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
	<div class="admin-card__head"><h2 class="admin-card__title">关联账单</h2></div>
	<?php if ( empty( $invoices ) ) : ?><p class="text-muted small mb-0">暂无账单。</p><?php else : ?>
		<div class="table-wrap"><table class="table align-middle">
			<thead><tr><th>账单号</th><th>金额</th><th>状态</th><th>创建时间</th></tr></thead>
			<tbody><?php foreach ( $invoices as $i ) : ?>
				<tr>
					<td><a href="<?php echo fubi_url( 'admin/invoices/' . (int) $i['id'] ); ?>"><?php echo e( $i['number'] ); ?></a></td>
					<td>¥<?php echo e( number_format( (float) $i['total'], 2 ) ); ?></td>
					<td><span class="badge text-bg-<?php echo e( admin_status_class( $i['status'] ) ); ?>"><?php echo e( status_label( $i['status'] ) ); ?></span></td>
					<td class="text-muted"><?php echo e( $i['created_at'] ); ?></td>
				</tr>
			<?php endforeach; ?></tbody>
		</table></div>
	<?php endif; ?>
</div>

<div class="admin-card">
	<div class="admin-card__head"><h2 class="admin-card__title">关联服务</h2></div>
	<?php if ( empty( $services ) ) : ?><p class="text-muted small mb-0">暂无服务。</p><?php else : ?>
		<div class="table-wrap"><table class="table align-middle">
			<thead><tr><th>ID</th><th>名称</th><th>状态</th><th>到期时间</th></tr></thead>
			<tbody><?php foreach ( $services as $s ) : ?>
				<tr>
					<td class="text-muted">#<?php echo (int) $s['id']; ?></td>
					<td><?php echo e( $s['name'] ); ?></td>
					<td><span class="badge text-bg-<?php echo e( admin_status_class( $s['status'] ) ); ?>"><?php echo e( status_label( $s['status'] ) ); ?></span></td>
					<td class="text-muted"><?php echo e( $s['due_at'] ?: '—' ); ?></td>
				</tr>
			<?php endforeach; ?></tbody>
		</table></div>
	<?php endif; ?>
</div>
