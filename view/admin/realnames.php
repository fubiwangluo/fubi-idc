<?php
/**
 * 实名审核列表。
 *
 * @var array $rows
 * @var array $types
 */
$statusMap = array( 'pending' => '待审核', 'approved' => '已通过', 'rejected' => '已驳回' );
?>
<div class="admin-card">
	<div class="admin-card__head">
		<div>
			<h2 class="admin-card__title">实名审核</h2>
			<p class="admin-card__desc">审核用户提交的实名资料;证件号与照片仅对有权限的员工可见。</p>
		</div>
	</div>

	<?php if ( empty( $rows ) ) : ?>
		<p class="text-muted small mb-0">暂无实名资料。</p>
	<?php else : ?>
		<div class="table-wrap">
			<table class="table table-hover align-middle">
				<thead><tr><th>ID</th><th>用户</th><th>类型</th><th>姓名 / 企业</th><th>状态</th><th>提交时间</th><th>操作</th></tr></thead>
				<tbody>
					<?php foreach ( $rows as $r ) : ?>
						<tr>
							<td class="text-muted"><?php echo (int) $r['id']; ?></td>
							<td>
								<div><?php echo e( $r['display_name'] ?: ( $r['email'] ?: '#' . (int) $r['user_id'] ) ); ?></div>
								<div class="text-muted small"><?php echo e( $r['email'] ); ?></div>
							</td>
							<td><?php echo e( $types[ $r['type'] ] ?? $r['type'] ); ?></td>
							<td>
								<div><?php echo e( $r['real_name'] ); ?></div>
								<?php if ( $r['company_name'] ) : ?><div class="text-muted small"><?php echo e( $r['company_name'] ); ?></div><?php endif; ?>
							</td>
							<td><span class="badge text-bg-<?php echo e( admin_status_class( $r['status'] ) ); ?>"><?php echo e( $statusMap[ $r['status'] ] ?? $r['status'] ); ?></span></td>
							<td class="text-muted"><?php echo e( $r['created_at'] ); ?></td>
							<td><a class="btn btn-sm btn-outline-primary" href="<?php echo fubi_url( 'admin/realname/' . (int) $r['id'] ); ?>">查看审核</a></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</div>
