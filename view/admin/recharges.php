<?php
/**
 * 充值审核列表。
 *
 * @var array  $rows
 * @var int    $total
 * @var int    $page
 * @var int    $pages
 * @var string $q
 * @var string $status
 * @var string $date_field
 * @var string $date_from
 * @var string $date_to
 */
$statusMap = array( 'pending' => '待确认', 'paid' => '已到账', 'cancelled' => '已取消' );
$query = array_filter( [
	'q' => $q, 'status' => $status, 'date_field' => $date_field,
	'date_from' => $date_from, 'date_to' => $date_to,
], static fn( $v ) => '' !== (string) $v );
?>
<?php include __DIR__ . '/partials/finance-tabs.php'; ?>

<div class="admin-card">
	<div class="admin-card__head">
		<div>
			<h2 class="admin-card__title">充值审核</h2>
			<p class="admin-card__desc">确认线下转账后，系统会自动把金额计入用户余额并写入交易记录。共 <?php echo (int) $total; ?> 条。</p>
		</div>
		<a class="btn btn-sm btn-light" href="<?php echo fubi_url( 'admin/finance/export/recharges' . ( $query ? '?' . http_build_query( $query ) : '' ) ); ?>">导出 CSV</a>
	</div>

	<form class="row g-2 align-items-end mb-3" method="get" action="<?php echo fubi_url( 'admin/recharges' ); ?>">
		<div class="col-md-4">
			<label class="form-label mb-1">关键词</label>
			<input class="form-control form-control-sm" name="q" value="<?php echo e( $q ); ?>" placeholder="充值单号 / 客户 / 邮箱 / 备注">
		</div>
		<div class="col-md-2">
			<label class="form-label mb-1">状态</label>
			<select class="form-select form-select-sm" name="status">
				<option value="">全部</option>
				<?php foreach ( $statusMap as $key => $label ) : ?>
					<option value="<?php echo e( $key ); ?>"<?php echo $status === $key ? ' selected' : ''; ?>><?php echo e( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div class="col-md-2">
			<label class="form-label mb-1">日期字段</label>
			<select class="form-select form-select-sm" name="date_field">
				<option value="created_at"<?php echo 'created_at' === $date_field ? ' selected' : ''; ?>>提交时间</option>
				<option value="paid_at"<?php echo 'paid_at' === $date_field ? ' selected' : ''; ?>>到账时间</option>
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
			<a class="btn btn-sm btn-light" href="<?php echo fubi_url( 'admin/recharges' ); ?>">重置</a>
		</div>
	</form>

	<?php if ( empty( $rows ) ) : ?>
		<p class="text-muted small mb-0">没有符合条件的充值申请。</p>
	<?php else : ?>
		<div class="table-wrap">
			<table class="table table-hover align-middle">
				<thead><tr><th>充值单号</th><th>用户</th><th>金额</th><th>状态</th><th>备注</th><th>提交时间</th><th>确认人/时间</th><th>操作</th></tr></thead>
				<tbody>
					<?php foreach ( $rows as $r ) : ?>
						<tr>
							<td class="text-muted"><?php echo e( $r['number'] ); ?></td>
							<td><div><?php echo e( $r['display_name'] ?: ( $r['email'] ?: '#' . (int) $r['user_id'] ) ); ?></div></td>
							<td>¥<?php echo e( number_format( (float) $r['amount'], 2 ) ); ?></td>
							<td><span class="badge text-bg-<?php echo e( admin_status_class( $r['status'] ) ); ?>"><?php echo e( $statusMap[ $r['status'] ] ?? $r['status'] ); ?></span></td>
							<td class="text-muted"><?php echo e( $r['note'] ?: '—' ); ?></td>
							<td class="text-muted"><?php echo e( $r['created_at'] ); ?></td>
							<td class="text-muted"><?php echo e( $r['admin_name'] ?: '—' ); ?><?php if ( $r['paid_at'] ) : ?><div class="small"><?php echo e( $r['paid_at'] ); ?></div><?php endif; ?></td>
							<td>
								<?php if ( 'pending' === $r['status'] && admin_can( 'recharge.confirm' ) ) : ?>
									<form method="post" action="<?php echo fubi_url( 'admin/recharges/' . (int) $r['id'] . '/confirm' ); ?>" onsubmit="return confirm('确认已收到该笔转账并入账?');">
										<?php echo admin_csrf_field(); ?>
										<button class="btn btn-sm btn-primary" type="submit">确认到账</button>
									</form>
								<?php else : ?>
									<span class="text-muted">—</span>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
		$pagerBase  = fubi_url( 'admin/recharges' );
		$pagerPage  = $page;
		$pagerPages = $pages;
		$pagerTotal = $total;
		$pagerQuery = $query;
		include __DIR__ . '/partials/admin-pager.php';
		?>
	<?php endif; ?>
</div>
