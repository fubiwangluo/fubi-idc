<?php
/**
 * 财务中心 · 订单明细。
 *
 * @var array  $rows
 * @var int    $total
 * @var int    $page
 * @var int    $pages
 * @var string $q
 * @var string $status
 * @var string $gateway
 * @var string $date_field
 * @var string $date_from
 * @var string $date_to
 * @var array  $gateways
 */
$query = array_filter( [
	'q' => $q, 'status' => $status, 'gateway' => $gateway,
	'date_field' => $date_field, 'date_from' => $date_from, 'date_to' => $date_to,
], static fn( $v ) => '' !== (string) $v );
?>
<?php include __DIR__ . '/partials/finance-tabs.php'; ?>

<div class="admin-card">
	<div class="admin-card__head">
		<div>
			<h2 class="admin-card__title">订单明细</h2>
			<p class="admin-card__desc">按日期、状态、支付方式筛选订单，支持导出 CSV 做日报、月报和对账。</p>
		</div>
		<div class="d-flex gap-2">
			<a class="btn btn-sm btn-light" href="<?php echo fubi_url( 'admin/finance/export/orders' . ( $query ? '?' . http_build_query( $query ) : '' ) ); ?>">导出 CSV</a>
			<span class="badge text-bg-light align-self-center">共 <?php echo (int) $total; ?> 条</span>
		</div>
	</div>

	<form class="row g-2 align-items-end mb-3" method="get" action="<?php echo fubi_url( 'admin/finance/orders' ); ?>">
		<div class="col-md-3">
			<label class="form-label mb-1">关键词</label>
			<input class="form-control form-control-sm" name="q" value="<?php echo e( $q ); ?>" placeholder="订单号 / 客户 / 邮箱 / 优惠码">
		</div>
		<div class="col-md-2">
			<label class="form-label mb-1">状态</label>
			<select class="form-select form-select-sm" name="status">
				<option value="">全部</option>
				<?php foreach ( [ 'unpaid' => '未支付', 'paid' => '已支付', 'cancelled' => '已取消' ] as $key => $label ) : ?>
					<option value="<?php echo e( $key ); ?>"<?php echo $status === $key ? ' selected' : ''; ?>><?php echo e( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div class="col-md-2">
			<label class="form-label mb-1">支付方式</label>
			<select class="form-select form-select-sm" name="gateway">
				<option value="">全部</option>
				<?php foreach ( $gateways as $key => $label ) : ?>
					<option value="<?php echo e( (string) $key ); ?>"<?php echo $gateway === (string) $key ? ' selected' : ''; ?>><?php echo e( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div class="col-md-2">
			<label class="form-label mb-1">日期字段</label>
			<select class="form-select form-select-sm" name="date_field">
				<option value="created_at"<?php echo 'created_at' === $date_field ? ' selected' : ''; ?>>创建时间</option>
				<option value="paid_at"<?php echo 'paid_at' === $date_field ? ' selected' : ''; ?>>支付时间</option>
			</select>
		</div>
		<div class="col-md-2">
			<label class="form-label mb-1">开始日期</label>
			<input class="form-control form-control-sm" type="date" name="date_from" value="<?php echo e( $date_from ); ?>">
		</div>
		<div class="col-md-2">
			<label class="form-label mb-1">结束日期</label>
			<input class="form-control form-control-sm" type="date" name="date_to" value="<?php echo e( $date_to ); ?>">
		</div>
		<div class="col-12 d-flex gap-2">
			<button class="btn btn-sm btn-primary" type="submit">筛选</button>
			<a class="btn btn-sm btn-light" href="<?php echo fubi_url( 'admin/finance/orders' ); ?>">重置</a>
		</div>
	</form>

	<?php if ( empty( $rows ) ) : ?>
		<p class="text-muted small mb-0">没有符合条件的订单。</p>
	<?php else : ?>
		<div class="table-wrap">
			<table class="table table-hover align-middle">
				<thead><tr><th>订单号</th><th>客户</th><th>类型</th><th>金额</th><th>优惠</th><th>支付方式</th><th>状态</th><th>创建时间</th><th>支付时间</th></tr></thead>
				<tbody>
					<?php foreach ( $rows as $o ) : ?>
						<tr>
							<td><a href="<?php echo fubi_url( 'admin/orders/' . (int) $o['id'] ); ?>"><?php echo e( $o['number'] ); ?></a></td>
							<td><div><?php echo e( $o['customer_name'] ?: '#' . (int) $o['user_id'] ); ?></div><div class="text-muted small"><?php echo e( $o['customer_email'] ); ?></div></td>
							<td><?php echo e( $o['type'] ); ?></td>
							<td>¥<?php echo e( number_format( (float) $o['amount'], 2 ) ); ?></td>
							<td class="text-muted">¥<?php echo e( number_format( (float) $o['discount'], 2 ) ); ?></td>
							<td class="text-muted"><?php echo e( $gateways[ $o['gateway'] ] ?? ( $o['gateway'] ?: '—' ) ); ?></td>
							<td><span class="badge text-bg-<?php echo e( admin_status_class( $o['status'] ) ); ?>"><?php echo e( status_label( $o['status'] ) ); ?></span></td>
							<td class="text-muted"><?php echo e( $o['created_at'] ); ?></td>
							<td class="text-muted"><?php echo e( $o['paid_at'] ?: '—' ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
		$pagerBase  = fubi_url( 'admin/finance/orders' );
		$pagerPage  = $page;
		$pagerPages = $pages;
		$pagerTotal = $total;
		$pagerQuery = $query;
		include __DIR__ . '/partials/admin-pager.php';
		?>
	<?php endif; ?>
</div>
