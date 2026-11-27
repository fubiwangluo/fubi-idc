<?php
/**
 * 个人资料与修改密码。
 *
 * @var array $staff
 */
$scopes = admin_data_scopes();
?>
<div class="row g-3">
	<div class="col-lg-5">
		<div class="admin-card">
			<div class="admin-card__head"><h2 class="admin-card__title">账号信息</h2></div>
			<div class="admin-kv">
				<div class="admin-kv__row"><span>用户名</span><span><?php echo e( $staff['username'] ); ?></span></div>
				<div class="admin-kv__row"><span>姓名</span><span><?php echo e( $staff['display_name'] ); ?></span></div>
				<div class="admin-kv__row"><span>部门</span><span><?php echo e( $staff['department_name'] ?: '未分配' ); ?></span></div>
				<div class="admin-kv__row"><span>数据范围</span><span><?php echo e( $scopes[ $staff['data_scope'] ] ?? $staff['data_scope'] ); ?></span></div>
				<div class="admin-kv__row"><span>最近登录</span><span><?php echo e( $staff['last_login_at'] ?: '从未登录' ); ?></span></div>
				<div class="admin-kv__row"><span>登录 IP</span><span><?php echo e( $staff['last_login_ip'] ?: '—' ); ?></span></div>
			</div>
		</div>
	</div>

	<div class="col-lg-7">
		<div class="admin-card">
			<div class="admin-card__head">
				<div>
					<h2 class="admin-card__title">修改密码</h2>
					<p class="admin-card__desc">首次登录后请立即修改初始化密码</p>
				</div>
			</div>
			<form method="post" action="<?php echo fubi_url( 'admin/profile' ); ?>" style="max-width:420px">
				<?php echo admin_csrf_field(); ?>
				<div class="mb-3">
					<label class="form-label" for="current_password">当前密码</label>
					<input class="form-control" id="current_password" name="current_password" type="password" autocomplete="current-password" required>
				</div>
				<div class="mb-3">
					<label class="form-label" for="new_password">新密码</label>
					<input class="form-control" id="new_password" name="new_password" type="password" minlength="8" autocomplete="new-password" required>
				</div>
				<div class="mb-3">
					<label class="form-label" for="confirm_password">确认新密码</label>
					<input class="form-control" id="confirm_password" name="confirm_password" type="password" minlength="8" autocomplete="new-password" required>
				</div>
				<button class="btn btn-primary" type="submit">更新密码</button>
			</form>
		</div>
	</div>
</div>
