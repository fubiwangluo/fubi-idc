<?php
/**
 * 财务中心(只读)。
 *
 * @var array $orders
 * @var array $invoices
 * @var array $services
 * @var bool  $can_orders
 * @var bool  $can_invoices
 * @var bool  $can_services
 * @var bool  $can_confirm
 * @var bool  $can_manage
 * @var bool  $can_refund
 * @var int   $unpaid
 * @var float $revenue
 * @var int   $pending
 * @var float $total
 */
?>
<?php include __DIR__ . '/partials/finance-tabs.php'; ?>

<div class="admin-stats">
	<?php if ( $can_invoices ) : ?>
	<div class="admin-stat admin-stat--orange">
		<span class="admin-stat__icon"><i class="bi bi-hourglass-split"></i></span>
		<div><div class="admin-stat__label">待支付账单</div><div class="admin-stat__value"><?php echo (int) $unpaid; ?></div></div>
	</div>
	<div class="admin-stat admin-stat--green">
		<span class="admin-stat__icon"><i class="bi bi-cash-coin"></i></span>
		<div><div class="admin-stat__label">今日收入</div><div class="admin-stat__value">¥<?php echo e( number_format( (float) $revenue, 2 ) ); ?></div></div>
	</div>
	<?php endif; ?>
	<?php if ( $can_services ) : ?>
	<div class="admin-stat">
		<span class="admin-stat__icon"><i class="bi bi-box-seam"></i></span>
		<div><div class="admin-stat__label">待开通服务</div><div class="admin-stat__value"><?php echo (int) $pending; ?></div></div>
	</div>
	<?php endif; ?>
	<?php if ( $can_invoices ) : ?>
	<div class="admin-stat admin-stat--red">
		<span class="admin-stat__icon"><i class="bi bi-graph-up"></i></span>
		<div><div class="admin-stat__label">累计收入</div><div class="admin-stat__value">¥<?php echo e( number_format( (float) $total, 2 ) ); ?></div></div>
	</div>
	<?php endif; ?>
</div>

<?php if ( ! $can_orders && ! $can_invoices && ! $can_services ) : ?>
	<div class="alert alert-warning mb-0">你没有查看财务数据的权限。</div>
<?php endif; ?>

<?php if ( $can_orders ) : ?>
	<div class="admin-card">
		<div class="admin-card__head"><h2 class="admin-card__title">最近订单</h2></div>
		<?php if ( empty( $orders ) ) : ?>
			<p class="text-muted small mb-0">暂无订单。</p>
		<?php else : ?>
			<div class="table-wrap">
				<table class="table table-hover align-middle">
					<thead><tr><th>订单号</th><th>客户</th><th>类型</th><th>金额</th><th>状态</th><th>创建时间</th></tr></thead>
					<tbody>
						<?php foreach ( $orders as $o ) : ?>
							<tr>
								<td><a href="<?php echo fubi_url( 'admin/orders/' . (int) $o['id'] ); ?>"><?php echo e( $o['number'] ); ?></a></td>
								<td><?php echo e( $o['customer_name'] ?: '#' . (int) $o['user_id'] ); ?></td>
								<td><?php echo e( $o['type'] ); ?></td>
								<td>¥<?php echo e( number_format( (float) $o['amount'], 2 ) ); ?></td>
								<td><span class="badge text-bg-<?php echo e( admin_status_class( $o['status'] ) ); ?>"><?php echo e( status_label( $o['status'] ) ); ?></span></td>
								<td class="text-muted"><?php echo e( $o['created_at'] ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
	</div>
<?php endif; ?>

<?php if ( $can_invoices ) : ?>
	<div class="admin-card">
		<div class="admin-card__head"><h2 class="admin-card__title">最近账单</h2></div>
		<?php if ( empty( $invoices ) ) : ?>
			<p class="text-muted small mb-0">暂无账单。</p>
		<?php else : ?>
			<div class="table-wrap">
				<table class="table table-hover align-middle">
					<thead><tr><th>账单号</th><th>客户</th><th>金额</th><th>支付方式</th><th>状态</th><th>到期时间</th><th>支付时间</th><?php if ( $can_confirm ) : ?><th>操作</th><?php endif; ?></tr></thead>
					<tbody>
						<?php foreach ( $invoices as $i ) : ?>
							<tr>
								<td><a href="<?php echo fubi_url( 'admin/invoices/' . (int) $i['id'] ); ?>"><?php echo e( $i['number'] ); ?></a></td>
								<td><?php echo e( $i['customer_name'] ?: '#' . (int) $i['user_id'] ); ?></td>
								<td>¥<?php echo e( number_format( (float) $i['total'], 2 ) ); ?></td>
								<td><?php echo e( $i['gateway'] ?: '—' ); ?></td>
								<td><span class="badge text-bg-<?php echo e( admin_status_class( $i['status'] ) ); ?>"><?php echo e( status_label( $i['status'] ) ); ?></span></td>
								<td class="text-muted"><?php echo e( $i['due_at'] ?: '—' ); ?></td>
								<td class="text-muted"><?php echo e( $i['paid_at'] ?: '—' ); ?></td>
								<?php if ( $can_confirm ) : ?>
									<td>
										<?php if ( 'unpaid' === $i['status'] ) : ?>
											<div class="d-flex flex-wrap gap-1">
												<form method="post" action="<?php echo fubi_url( 'admin/invoices/' . (int) $i['id'] . '/confirm' ); ?>" onsubmit="return confirm('确认已收到该账单的线下转账?');">
													<?php echo admin_csrf_field(); ?>
													<button class="btn btn-sm btn-primary" type="submit">确认收款</button>
												</form>
												<?php if ( admin_can( 'finance.invoice.cancel' ) ) : ?>
													<form method="post" action="<?php echo fubi_url( 'admin/invoices/' . (int) $i['id'] . '/cancel' ); ?>" onsubmit="return confirm('确认取消这笔未支付账单吗？');">
														<?php echo admin_csrf_field(); ?>
														<button class="btn btn-sm btn-light" type="submit">取消</button>
													</form>
												<?php endif; ?>
											</div>
										<?php else : ?>
											<span class="text-muted">—</span>
										<?php endif; ?>
									</td>
								<?php endif; ?>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
	</div>
<?php endif; ?>

<?php if ( $can_services ) : ?>
	<div class="admin-card mb-0">
		<div class="admin-card__head"><h2 class="admin-card__title">最近服务</h2></div>
		<?php if ( empty( $services ) ) : ?>
			<p class="text-muted small mb-0">暂无服务。</p>
		<?php else : ?>
			<div class="table-wrap">
				<table class="table table-hover align-middle">
					<thead><tr><th>服务</th><th>客户</th><th>周期</th><th>金额</th><th>状态</th><th>到期时间</th><?php if ( $can_manage ) : ?><th>操作</th><?php endif; ?></tr></thead>
					<tbody>
						<?php foreach ( $services as $s ) : ?>
							<tr>
								<td><?php echo e( $s['name'] ); ?></td>
								<td><?php echo e( $s['customer_name'] ?: '#' . (int) $s['user_id'] ); ?></td>
								<td><?php echo e( cycle_name( $s['cycle'] ) ); ?></td>
								<td>¥<?php echo e( number_format( (float) $s['amount'], 2 ) ); ?></td>
								<td><span class="badge text-bg-<?php echo e( admin_status_class( $s['status'] ) ); ?>"><?php echo e( status_label( $s['status'] ) ); ?></span></td>
								<td class="text-muted"><?php echo e( $s['due_at'] ?: '—' ); ?></td>
								<?php if ( $can_manage ) : ?>
									<td>
										<div class="d-flex flex-wrap gap-1">
											<?php if ( 'pending' === $s['status'] ) : ?>
												<form method="post" action="<?php echo fubi_url( 'admin/services/' . (int) $s['id'] . '/activate' ); ?>">
													<?php echo admin_csrf_field(); ?>
													<button class="btn btn-sm btn-primary" type="submit">手动开通</button>
												</form>
											<?php elseif ( 'active' === $s['status'] ) : ?>
												<form method="post" action="<?php echo fubi_url( 'admin/services/' . (int) $s['id'] . '/suspend' ); ?>" onsubmit="return confirm('确认暂停该服务?');">
													<?php echo admin_csrf_field(); ?>
													<button class="btn btn-sm btn-light" type="submit">暂停</button>
												</form>
											<?php elseif ( 'suspended' === $s['status'] ) : ?>
												<form method="post" action="<?php echo fubi_url( 'admin/services/' . (int) $s['id'] . '/unsuspend' ); ?>">
													<?php echo admin_csrf_field(); ?>
													<button class="btn btn-sm btn-outline-primary" type="submit">恢复</button>
												</form>
											<?php else : ?>
												<span class="text-muted">—</span>
											<?php endif; ?>
											<?php if ( $s['notes'] ) : ?><div class="text-muted small w-100"><?php echo e( mb_substr( (string) $s['notes'], 0, 60 ) ); ?></div><?php endif; ?>
										</div>
									</td>
								<?php endif; ?>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
	</div>
<?php endif; ?>
