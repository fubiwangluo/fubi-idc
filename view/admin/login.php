<?php
/**
 * 后台登录页。
 *
 * @var string $error
 * @var string $username
 */
$brand = $brand ?? setting( 'brand_name', cfg( 'site.name' ) );
?><!DOCTYPE html>
<html lang="zh-CN">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex,nofollow">
	<title>员工登录 - <?php echo e( $brand ); ?> 管理后台</title>
	<link rel="stylesheet" href="<?php echo admin_asset( 'vendor/bootstrap/5.3.3/bootstrap.min.css' ); ?>">
	<link rel="stylesheet" href="<?php echo admin_asset( 'vendor/bootstrap-icons/bootstrap-icons.min.css' ); ?>">
	<link rel="stylesheet" href="<?php echo admin_asset( 'css/admin.css' ); ?>">
</head>
<body class="admin-login-body">
	<div class="admin-login-card">
		<div class="admin-login-brand">
			<i class="bi bi-cloud-arrow-up"></i>
			<span><?php echo e( $brand ); ?></span>
		</div>
		<p class="admin-login-sub">管理后台 · 员工登录</p>

		<?php if ( ! empty( $error ) ) : ?>
			<div class="alert alert-danger py-2" role="alert"><?php echo e( $error ); ?></div>
		<?php endif; ?>

		<form method="post" action="<?php echo fubi_url( 'admin/login' ); ?>">
			<?php echo admin_csrf_field(); ?>

			<div class="mb-3">
				<label class="form-label" for="username">用户名</label>
				<input class="form-control" id="username" name="username" type="text" value="<?php echo e( $username ); ?>" autocomplete="username" required autofocus>
			</div>
			<div class="mb-3">
				<label class="form-label" for="password">密码</label>
				<input class="form-control" id="password" name="password" type="password" autocomplete="current-password" required>
			</div>

			<button class="btn btn-primary w-100" type="submit">登录后台</button>
		</form>

		<div class="admin-login-footer">
			<a href="<?php echo fubi_url(); ?>">返回官网</a>
			<span class="mx-1">·</span>
			员工账号由超级管理员分配
		</div>
	</div>
</body>
</html>
