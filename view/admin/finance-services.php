<?php
/**
 * 财务中心 · 服务明细。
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
 * @var bool   $can_manage
 */
$query = array_filter( [
	'q' => $q, 'status' => $status, 'date_field' => $date_field,
	'date_from' => $date_from, 'date_to' => $date_to,
], static fn( $v ) => '' !== (string) $v );
?>
<?php include __DIR__ . '/partials/finance-tabs.php'; ?>

<div class="admin-card">
	<div class="admin-card__head">
		<div>
			<h2 class="admin-card__title">服务明细</h2>
			<p class="admin-card__desc">按创建时间或到期时间筛选服务，支持导出 CSV 做续费、到期和客户分析。</p>
		</div>
		<div class="d-flex gap-2">
			<a class="btn btn-sm btn-light" href="<?php echo fubi_url( 'admin/finance/export/services' . ( $query ? '?' . http_build_query( $query ) : '' ) ); ?>">导出 CSV</a>
			<span class="badge text-bg-light align-self-center">共 <?php echo (int) $total; ?> 条</span>
		</div>
	</div>

	<form class="row g-2 align-items-end mb-3" method="get" action="<?php echo fubi_url( 'admin/finance/services' ); ?>">
		<div class="col-md-4">
			<label class="form-label mb-1">关键词</label>
			<input class="form-control form-control-sm" name="q" value="<?php echo e( $q ); ?>" placeholder="服务 ID / 名称 / 客户 / 邮箱 / IP / 上游 ID">
		</div>
		<div class="col-md-2">
			<label class="form-label mb-1">状态</label>
			<select class="form-select form-select-sm" name="status">
				<option value="">全部</option>
				<?php foreach ( [ 'pending' => '待开通', 'active' => '已开通', 'suspended' => '已暂停', 'terminated' => '已删除' ] as $key => $label ) : ?>
					<option value="<?php echo e( $key ); ?>"<?php echo $status === $key ? ' selected' : ''; ?>><?php echo e( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div class="col-md-2">
			<label class="form-label mb-1">日期字段</label>
			<select class="form-select form-select-sm" name="date_field">
				<option value="created_at"<?php echo 'created_at' === $date_field ? ' selected' : ''; ?>>创建时间</option>
				<option value="due_at"<?php echo 'due_at' === $date_field ? ' selected' : ''; ?>>到期时间</option>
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
			<a class="btn btn-sm btn-light" href="<?php echo fubi_url( 'admin/finance/services' ); ?>">重置</a>
		</div>
	</form>

	<?php if ( empty( $rows ) ) : ?>
		<p class="text-muted small mb-0">没有符合条件的服务。</p>
	<?php else : ?>
		<div class="table-wrap">
			<table class="table table-hover align-middle">
				<thead><tr><th>服务</th><th>客户</th><th>周期 / 金额</th><th>状态</th><th>到期时间</th><th>创建时间</th><th>自动续费</th></tr></thead>
				<tbody>
					<?php foreach ( $rows as $s ) : ?>
						<tr>
							<td><div><?php echo e( $s['name'] ); ?></div><div class="text-muted small">#<?php echo (int) $s['id']; ?><?php echo ! empty( $s['ip'] ) ? ' · ' . e( $s['ip'] ) : ''; ?></div></td>
							<td><a href="<?php echo fubi_url( 'admin/customers/' . (int) $s['user_id'] ); ?>"><?php echo e( $s['customer_name'] ?: '#' . (int) $s['user_id'] ); ?></a><div class="text-muted small"><?php echo e( $s['customer_email'] ); ?></div></td>
							<td><?php echo e( cycle_name( $s['cycle'] ) ); ?><div class="text-muted small">¥<?php echo e( number_format( (float) $s['amount'], 2 ) ); ?></div></td>
							<td><span class="badge text-bg-<?php echo e( admin_status_class( $s['status'] ) ); ?>"><?php echo e( status_label( $s['status'] ) ); ?></span></td>
							<td class="text-muted"><?php echo e( $s['due_at'] ?: '—' ); ?></td>
							<td class="text-muted"><?php echo e( $s['created_at'] ); ?></td>
							<td class="text-muted"><?php echo (int) $s['auto_renew'] === 1 ? '是' : '否'; ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
		$pagerBase  = fubi_url( 'admin/finance/services' );
		$pagerPage  = $page;
		$pagerPages = $pages;
		$pagerTotal = $total;
		$pagerQuery = $query;
		include __DIR__ . '/partials/admin-pager.php';
		?>
	<?php endif; ?>
</div>
