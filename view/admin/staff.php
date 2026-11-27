<?php
/**
 * 员工管理。
 *
 * @var array  $staffRows
 * @var array  $departments
 * @var array  $roles
 * @var string $error
 */
$me        = admin_current();
$canManage = admin_can( 'staff.create' ) || admin_can( 'staff.edit' );
?>
<?php include __DIR__ . '/partials/permissions-tabs.php'; ?>

<div class="row g-3">
	<div class="col-lg-8">
		<div class="admin-card">
			<div class="admin-card__head">
				<div>
					<h2 class="admin-card__title">员工账号</h2>
					<p class="admin-card__desc">不同员工登录后只能看到授权范围内的数据</p>
				</div>
			</div>
			<div class="table-wrap">
				<table class="table table-hover align-middle">
					<thead>
						<tr><th>ID</th><th>员工</th><th>部门</th><th>角色</th><th>状态</th><th>最近登录</th><th>操作</th></tr>
					</thead>
					<tbody>
						<?php foreach ( $staffRows as $row ) : ?>
							<tr>
								<td class="text-muted"><?php echo (int) $row['id']; ?></td>
								<td>
									<div><?php echo e( $row['display_name'] ); ?><?php if ( (int) $row['is_super'] === 1 ) : ?> <span class="badge text-bg-primary">超管</span><?php endif; ?></div>
									<div class="text-muted small"><?php echo e( $row['username'] ); ?><?php echo $row['email'] ? ' · ' . e( $row['email'] ) : ''; ?></div>
								</td>
								<td><?php echo e( $row['department_name'] ?: '—' ); ?></td>
								<td><?php echo e( $row['role_names'] ?: '—' ); ?></td>
								<td>
									<span class="badge text-bg-<?php echo (int) $row['status'] === 1 ? 'success' : 'secondary'; ?>"><?php echo (int) $row['status'] === 1 ? '启用' : '停用'; ?></span>
								</td>
								<td class="text-muted"><?php echo e( $row['last_login_at'] ?: '从未登录' ); ?></td>
								<td>
								<?php if ( $canManage && (int) $row['id'] !== (int) $me['id'] ) : ?>
									<form method="post" action="<?php echo fubi_url( 'admin/staff/' . (int) $row['id'] . '/toggle' ); ?>" class="form-check form-switch d-inline-block align-middle m-0" title="点击切换启用状态">
										<?php echo admin_csrf_field(); ?>
										<input class="form-check-input" type="checkbox" role="switch" aria-label="启用状态" onchange="this.form.submit()"<?php echo (int) $row['status'] === 1 ? ' checked' : ''; ?>>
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
		</div>
	</div>

	<?php if ( $canManage ) : ?>
		<div class="col-lg-4">
			<div class="admin-card">
				<div class="admin-card__head">
					<div>
						<h3 class="admin-card__title">新增员工</h3>
						<p class="admin-card__desc">创建后即可使用该账号登录后台</p>
					</div>
				</div>

				<?php if ( ! empty( $error ) ) : ?>
					<div class="alert alert-danger py-2 small" role="alert"><?php echo e( $error ); ?></div>
				<?php endif; ?>

				<form method="post" action="<?php echo fubi_url( 'admin/staff' ); ?>">
					<?php echo admin_csrf_field(); ?>
					<div class="mb-2">
						<label class="form-label" for="new_username">登录用户名</label>
						<input class="form-control" id="new_username" name="username" type="text" placeholder="3-30 位字母/数字/下划线" required>
					</div>
					<div class="mb-2">
						<label class="form-label" for="new_display">员工姓名</label>
						<input class="form-control" id="new_display" name="display_name" type="text" required>
					</div>
					<div class="mb-2">
						<label class="form-label" for="new_email">邮箱</label>
						<input class="form-control" id="new_email" name="email" type="email">
					</div>
					<div class="mb-2">
						<label class="form-label" for="new_phone">手机号</label>
						<input class="form-control" id="new_phone" name="phone" type="text">
					</div>
					<div class="mb-2">
						<label class="form-label" for="new_password">初始密码</label>
						<input class="form-control" id="new_password" name="password" type="password" minlength="8" placeholder="至少 8 位" required>
					</div>
					<div class="mb-2">
						<label class="form-label" for="new_dept">部门</label>
						<select class="form-select" id="new_dept" name="department_id">
							<option value="0">未分配</option>
							<?php foreach ( $departments as $d ) : ?>
								<option value="<?php echo (int) $d['id']; ?>"><?php echo e( $d['name'] ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="mb-3">
						<label class="form-label">角色</label>
						<?php foreach ( $roles as $r ) : ?>
							<?php if ( (int) $r['is_super'] === 1 && ! $me['is_super'] ) : continue; endif; ?>
							<div class="form-check">
								<input class="form-check-input" type="checkbox" name="roles[]" value="<?php echo (int) $r['id']; ?>" id="role_<?php echo (int) $r['id']; ?>">
								<label class="form-check-label" for="role_<?php echo (int) $r['id']; ?>"><?php echo e( $r['name'] ); ?></label>
							</div>
						<?php endforeach; ?>
					</div>
					<button class="btn btn-primary w-100" type="submit">创建员工</button>
				</form>
			</div>
		</div>
	<?php endif; ?>
</div>
