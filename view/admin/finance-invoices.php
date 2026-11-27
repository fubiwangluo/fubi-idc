<?php
/**
 * 财务中心 · 账单明细。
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
 * @var bool   $can_confirm
 * @var bool   $can_cancel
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
			<h2 class="admin-card__title">账单明细</h2>
			<p class="admin-card__desc">按日期、状态、支付方式筛选账单，支持导出 CSV 对账。</p>
		</div>
		<div class="d-flex gap-2">
			<a class="btn btn-sm btn-light" href="<?php echo fubi_url( 'admin/finance/export/invoices' . ( $query ? '?' . http_build_query( $query ) : '' ) ); ?>">导出 CSV</a>
			<span class="badge text-bg-light align-self-center">共 <?php echo (int) $total; ?> 条</span>
		</div>
	</div>

	<form class="row g-2 align-items-end mb-3" method="get" action="<?php echo fubi_url( 'admin/finance/invoices' ); ?>">
		<div class="col-md-3">
			<label class="form-label mb-1">关键词</label>
			<input class="form-control form-control-sm" name="q" value="<?php echo e( $q ); ?>" placeholder="账单号 / 客户 / 邮箱 / 优惠码">
		</div>
		<div class="col-md-2">
			<label class="form-label mb-1">状态</label>
			<select class="form-select form-select-sm" name="status">
				<option value="">全部</option>
				<?php foreach ( [ 'unpaid' => '未支付', 'paid' => '已支付', 'cancelled' => '已取消', 'refunded' => '已退款' ] as $key => $label ) : ?>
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
			<a class="btn btn-sm btn-light" href="<?php echo fubi_url( 'admin/finance/invoices' ); ?>">重置</a>
		</div>
	</form>

	<?php if ( empty( $rows ) ) : ?>
		<p class="text-muted small mb-0">没有符合条件的账单。</p>
	<?php else : ?>
		<div class="table-wrap">
			<table class="table table-hover align-middle">
				<thead><tr><th>账单号</th><th>客户</th><th>金额</th><th>支付方式</th><th>状态</th><th>到期时间</th><th>创建时间</th><th>支付时间</th><?php if ( $can_confirm ) : ?><th>操作</th><?php endif; ?></tr></thead>
				<tbody>
					<?php foreach ( $rows as $i ) : ?>
						<tr>
							<td><a href="<?php echo fubi_url( 'admin/invoices/' . (int) $i['id'] ); ?>"><?php echo e( $i['number'] ); ?></a></td>
							<td><div><?php echo e( $i['customer_name'] ?: '#' . (int) $i['user_id'] ); ?></div><div class="text-muted small"><?php echo e( $i['customer_email'] ); ?></div></td>
							<td>¥<?php echo e( number_format( (float) $i['total'], 2 ) ); ?></td>
							<td class="text-muted"><?php echo e( $gateways[ $i['gateway'] ] ?? ( $i['gateway'] ?: '—' ) ); ?></td>
							<td><span class="badge text-bg-<?php echo e( admin_status_class( $i['status'] ) ); ?>"><?php echo e( status_label( $i['status'] ) ); ?></span></td>
							<td class="text-muted"><?php echo e( $i['due_at'] ?: '—' ); ?></td>
							<td class="text-muted"><?php echo e( $i['created_at'] ); ?></td>
							<td class="text-muted"><?php echo e( $i['paid_at'] ?: '—' ); ?></td>
							<?php if ( $can_confirm ) : ?>
								<td>
									<?php if ( 'unpaid' === $i['status'] ) : ?>
										<div class="d-flex flex-wrap gap-1">
											<form method="post" action="<?php echo fubi_url( 'admin/invoices/' . (int) $i['id'] . '/confirm' ); ?>" onsubmit="return confirm('确认已收到该账单的线下转账?');">
												<?php echo admin_csrf_field(); ?>
												<button class="btn btn-sm btn-primary" type="submit">确认收款</button>
											</form>
											<?php if ( $can_cancel ) : ?>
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
		<?php
		$pagerBase  = fubi_url( 'admin/finance/invoices' );
		$pagerPage  = $page;
		$pagerPages = $pages;
		$pagerTotal = $total;
		$pagerQuery = $query;
		include __DIR__ . '/partials/admin-pager.php';
		?>
	<?php endif; ?>
</div>
