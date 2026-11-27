<?php
/**
 * 后台仪表盘。
 *
 * @var int    $today_orders
 * @var int    $unpaid
 * @var int    $active
 * @var int    $customers
 * @var float  $revenue
 * @var int    $open_tickets
 * @var array  $tickets
 * @var array  $orders
 */
?>
<div class="admin-stats">
	<?php if ( admin_can( 'finance.order.view' ) ) : ?>
	<div class="admin-stat">
		<span class="admin-stat__icon"><i class="bi bi-receipt"></i></span>
		<div><div class="admin-stat__label">今日订单</div><div class="admin-stat__value"><?php echo (int) $today_orders; ?></div></div>
	</div>
	<?php endif; ?>
	<?php if ( admin_can( 'finance.invoice.view' ) ) : ?>
	<div class="admin-stat admin-stat--orange">
		<span class="admin-stat__icon"><i class="bi bi-hourglass-split"></i></span>
		<div><div class="admin-stat__label">待支付账单</div><div class="admin-stat__value"><?php echo (int) $unpaid; ?></div></div>
	</div>
	<?php endif; ?>
	<?php if ( admin_can( 'finance.service.view' ) ) : ?>
	<div class="admin-stat admin-stat--green">
		<span class="admin-stat__icon"><i class="bi bi-hdd-network"></i></span>
		<div><div class="admin-stat__label">已开通服务</div><div class="admin-stat__value"><?php echo (int) $active; ?></div></div>
	</div>
	<?php endif; ?>
	<?php if ( admin_can( 'ticket.view' ) ) : ?>
	<div class="admin-stat admin-stat--red">
		<span class="admin-stat__icon"><i class="bi bi-headset"></i></span>
		<div><div class="admin-stat__label">待处理工单</div><div class="admin-stat__value"><?php echo (int) $open_tickets; ?></div></div>
	</div>
	<?php endif; ?>
</div>

<div class="row g-3">
	<?php if ( admin_can( 'ticket.view' ) ) : ?>
	<div class="col-lg-7">
		<div class="admin-card h-100">
			<div class="admin-card__head">
				<div>
					<h2 class="admin-card__title">最近工单</h2>
					<p class="admin-card__desc">按优先级状态排序,仅显示你有权查看的工单</p>
				</div>
				<a class="btn btn-sm btn-light" href="<?php echo fubi_url( 'admin/tickets' ); ?>">全部工单</a>
			</div>
			<?php if ( empty( $tickets ) ) : ?>
				<p class="text-muted mb-0 small">暂无工单。</p>
			<?php else : ?>
				<div class="table-wrap">
					<table class="table table-hover align-middle">
						<thead>
							<tr><th>编号</th><th>主题</th><th>类型</th><th>状态</th><th>处理人</th></tr>
						</thead>
						<tbody>
							<?php foreach ( $tickets as $t ) : ?>
								<tr>
									<td class="text-muted"><?php echo e( $t['number'] ); ?></td>
									<td>
										<a href="<?php echo fubi_url( 'admin/tickets/' . (int) $t['id'] ); ?>"><?php echo e( $t['subject'] ); ?></a>
										<div class="text-muted small"><?php echo e( $t['customer_name'] ?: '客户 #' . (int) $t['user_id'] ); ?></div>
									</td>
									<td><?php echo e( admin_ticket_type_label( $t['type'] ) ); ?></td>
									<td><span class="badge text-bg-<?php echo e( admin_status_class( $t['status'] ) ); ?>"><?php echo e( admin_ticket_status_label( $t['status'] ) ); ?></span></td>
									<td><?php echo e( $t['assignee_name'] ?: '未指派' ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
		</div>
	</div>
	<?php endif; ?>

	<div class="col-lg-5">
		<?php if ( admin_can( 'finance.invoice.view' ) || admin_can( 'customer.view' ) || admin_can( 'finance.service.view' ) ) : ?>
		<div class="admin-card">
			<div class="admin-card__head">
				<div>
					<h2 class="admin-card__title">经营概览</h2>
					<p class="admin-card__desc">今日已支付账单与客户规模</p>
				</div>
			</div>
			<div class="admin-kv">
				<?php if ( admin_can( 'finance.invoice.view' ) ) : ?><div class="admin-kv__row"><span>今日收入</span><span>¥<?php echo e( number_format( (float) $revenue, 2 ) ); ?></span></div><?php endif; ?>
				<?php if ( admin_can( 'customer.view' ) ) : ?><div class="admin-kv__row"><span>客户总数</span><span><?php echo (int) $customers; ?></span></div><?php endif; ?>
				<?php if ( admin_can( 'finance.service.view' ) ) : ?><div class="admin-kv__row"><span>待开通服务</span><span><?php echo (int) ( $pending_services ?? 0 ); ?></span></div><?php endif; ?>
			</div>
		</div>
		<?php endif; ?>

		<?php if ( admin_can( 'finance.order.view' ) ) : ?>
		<div class="admin-card mb-0">
			<div class="admin-card__head">
				<div>
					<h2 class="admin-card__title">最近订单</h2>
					<p class="admin-card__desc">最新 6 笔订单</p>
				</div>
			</div>
			<?php if ( empty( $orders ) ) : ?>
				<p class="text-muted mb-0 small">暂无订单。</p>
			<?php else : ?>
				<div class="table-wrap">
					<table class="table table-sm table-hover align-middle">
						<thead><tr><th>订单号</th><th>客户</th><th>金额</th><th>状态</th></tr></thead>
						<tbody>
							<?php foreach ( $orders as $o ) : ?>
								<tr>
									<td class="text-muted"><?php echo e( $o['number'] ); ?></td>
									<td><?php echo e( $o['customer_name'] ?: '#' . (int) $o['user_id'] ); ?></td>
									<td>¥<?php echo e( number_format( (float) $o['amount'], 2 ) ); ?></td>
									<td><span class="badge text-bg-<?php echo e( admin_status_class( $o['status'] ) ); ?>"><?php echo e( status_label( $o['status'] ) ); ?></span></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
		</div>
		<?php endif; ?>
	</div>
</div>
