<?php
/**
 * 后台 · 发票申请列表。
 *
 * @var array  $rows
 * @var string $status
 * @var array  $types
 */
$statusMap = [ 'pending' => '待处理', 'issued' => '已开具', 'rejected' => '已驳回', 'cancelled' => '已取消' ];
$statusClass = [ 'pending' => 'warning', 'issued' => 'success', 'rejected' => 'danger', 'cancelled' => 'secondary' ];
$tabs = [ '' => '全部', 'pending' => '待处理', 'issued' => '已开具', 'rejected' => '已驳回', 'cancelled' => '已取消' ];
?>
<?php include __DIR__ . '/partials/finance-tabs.php'; ?>

<div class="admin-card">
	<div class="admin-card__head">
		<div>
			<h2 class="admin-card__title">发票申请</h2>
			<p class="admin-card__desc">处理客户提交的增值税普通发票/专用发票申请，登记发票号、上传 PDF 或填写邮寄信息。</p>
		</div>
		<span class="badge text-bg-light">共 <?php echo count( $rows ); ?> 条</span>
	</div>

	<div class="d-flex flex-wrap gap-2 mb-3">
		<?php foreach ( $tabs as $key => $label ) : ?>
			<a class="btn btn-sm <?php echo $status === $key ? 'btn-primary' : 'btn-light'; ?>" href="<?php echo fubi_url( 'admin/invoice-requests' . ( '' !== $key ? '?status=' . $key : '' ) ); ?>"><?php echo e( $label ); ?></a>
		<?php endforeach; ?>
	</div>

	<?php if ( empty( $rows ) ) : ?>
		<p class="text-muted small mb-0">暂无发票申请。</p>
	<?php else : ?>
		<div class="table-wrap">
			<table class="table table-hover align-middle">
				<thead><tr><th>申请单</th><th>客户</th><th>类型 / 抬头</th><th>金额</th><th>状态</th><th>申请时间</th><th>操作</th></tr></thead>
				<tbody>
					<?php foreach ( $rows as $r ) : ?>
						<tr>
							<td><a href="<?php echo fubi_url( 'admin/invoice-requests/' . (int) $r['id'] ); ?>"><?php echo e( $r['number'] ); ?></a></td>
							<td>
								<div><?php echo e( $r['customer_name'] ?: '#' . (int) $r['user_id'] ); ?></div>
								<div class="text-muted small"><?php echo e( $r['customer_email'] ); ?></div>
							</td>
							<td>
								<div><?php echo e( $types[ $r['type'] ] ?? $r['type'] ); ?></div>
								<div class="text-muted small"><?php echo e( $r['title'] ); ?></div>
							</td>
							<td>¥<?php echo e( number_format( (float) $r['amount'], 2 ) ); ?></td>
							<td><span class="badge text-bg-<?php echo e( $statusClass[ $r['status'] ] ?? 'secondary' ); ?>"><?php echo e( $statusMap[ $r['status'] ] ?? $r['status'] ); ?></span></td>
							<td class="text-muted"><?php echo e( $r['created_at'] ); ?></td>
							<td><a class="btn btn-sm btn-light" href="<?php echo fubi_url( 'admin/invoice-requests/' . (int) $r['id'] ); ?>">查看</a></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</div>
