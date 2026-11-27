<?php
/**
 * 角色列表。
 *
 * @var array $roles
 */
$scopes = admin_data_scopes();
?>
<?php include __DIR__ . '/partials/permissions-tabs.php'; ?>

<div class="admin-card">
	<div class="admin-card__head">
		<div>
			<h2 class="admin-card__title">角色与权限</h2>
			<p class="admin-card__desc">角色决定员工能看哪些菜单、能执行哪些动作、能看到哪些字段</p>
		</div>
	</div>

	<div class="table-wrap">
		<table class="table table-hover align-middle">
			<thead>
				<tr><th>角色</th><th>标识</th><th>数据范围</th><th>权限数</th><th>员工数</th><th>操作</th></tr>
			</thead>
			<tbody>
				<?php foreach ( $roles as $r ) : ?>
					<tr>
						<td>
							<?php echo e( $r['name'] ); ?>
							<?php if ( (int) $r['is_super'] === 1 ) : ?><span class="badge text-bg-primary">超管</span><?php endif; ?>
							<?php if ( ! empty( $r['description'] ) ) : ?><div class="text-muted small"><?php echo e( $r['description'] ); ?></div><?php endif; ?>
						</td>
						<td class="text-muted"><?php echo e( $r['code'] ); ?></td>
						<td><?php echo e( $scopes[ $r['data_scope'] ] ?? $r['data_scope'] ); ?></td>
						<td><?php echo (int) $r['is_super'] === 1 ? '全部' : (int) $r['permission_count']; ?></td>
						<td><?php echo (int) $r['staff_count']; ?></td>
						<td>
							<?php if ( admin_can( 'role.edit' ) ) : ?>
								<a class="btn btn-sm btn-outline-primary" href="<?php echo fubi_url( 'admin/roles/' . (int) $r['id'] ); ?>">配置权限</a>
							<?php else : ?>
								<span class="text-muted">—</span>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</div>
