<?php
/**
 * 后台 · 服务过户审核。
 *
 * @var array  $rows
 * @var string $status
 */
$statusMap = [ 'pending' => '待审核', 'approved' => '已过户', 'rejected' => '已驳回', 'cancelled' => '已取消' ];
$statusClass = [ 'pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger', 'cancelled' => 'secondary' ];
$tabs = [ '' => '全部', 'pending' => '待审核', 'approved' => '已过户', 'rejected' => '已驳回', 'cancelled' => '已取消' ];
?>
<?php include __DIR__ . '/partials/finance-tabs.php'; ?>

<div class="admin-card">
	<div class="admin-card__head">
		<div>
			<h2 class="admin-card__title">服务过户</h2>
			<p class="admin-card__desc">客户提交过户申请后，审核通过会把服务归属改到接收方账号，并关闭自动续费。</p>
		</div>
		<span class="badge text-bg-light">共 <?php echo count( $rows ); ?> 条</span>
	</div>

	<div class="d-flex flex-wrap gap-2 mb-3">
		<?php foreach ( $tabs as $key => $label ) : ?>
			<a class="btn btn-sm <?php echo $status === $key ? 'btn-primary' : 'btn-light'; ?>" href="<?php echo fubi_url( 'admin/service-transfers' . ( '' !== $key ? '?status=' . $key : '' ) ); ?>"><?php echo e( $label ); ?></a>
		<?php endforeach; ?>
	</div>

	<?php if ( empty( $rows ) ) : ?>
		<p class="text-muted small mb-0">暂无过户申请。</p>
	<?php else : ?>
		<div class="table-wrap">
			<table class="table table-hover align-middle">
				<thead><tr><th>申请单</th><th>服务</th><th>转出方</th><th>接收方</th><th>原因</th><th>状态</th><th>提交时间</th><th>审核</th></tr></thead>
				<tbody>
					<?php foreach ( $rows as $r ) : ?>
						<tr>
							<td class="text-muted"><?php echo e( $r['number'] ); ?></td>
							<td>
								<div><?php echo e( $r['service_name'] ?: '#' . (int) $r['service_id'] ); ?></div>
								<div class="text-muted small">#<?php echo (int) $r['service_id']; ?></div>
							</td>
							<td>
								<div><?php echo e( $r['from_name'] ?: '#' . (int) $r['from_user_id'] ); ?></div>
								<div class="text-muted small"><?php echo e( $r['from_email'] ); ?></div>
							</td>
							<td>
								<div><?php echo e( $r['to_name'] ?: '#' . (int) $r['to_user_id'] ); ?></div>
								<div class="text-muted small"><?php echo e( $r['to_email'] ); ?></div>
							</td>
							<td class="text-muted"><?php echo e( $r['reason'] ?: '—' ); ?></td>
							<td><span class="badge text-bg-<?php echo e( $statusClass[ $r['status'] ] ?? 'secondary' ); ?>"><?php echo e( $statusMap[ $r['status'] ] ?? $r['status'] ); ?></span></td>
							<td class="text-muted"><?php echo e( $r['created_at'] ); ?></td>
							<td>
								<?php if ( 'pending' === $r['status'] ) : ?>
									<form method="post" action="<?php echo fubi_url( 'admin/service-transfers/' . (int) $r['id'] . '/review' ); ?>" class="d-flex flex-wrap gap-1 align-items-center">
										<?php echo admin_csrf_field(); ?>
										<input class="form-control form-control-sm" name="note" type="text" placeholder="备注/驳回原因" style="max-width:160px">
										<button class="btn btn-sm btn-primary" type="submit" name="decision" value="approved" onclick="return confirm('确认把该服务过户给接收方吗？');">通过</button>
										<button class="btn btn-sm btn-light" type="submit" name="decision" value="rejected">驳回</button>
									</form>
								<?php else : ?>
									<span class="text-muted"><?php echo e( $r['admin_note'] ?: ( $r['reviewed_at'] ?: '—' ) ); ?></span>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</div>
