<?php
/**
 * 后台布局。
 *
 * @var string     $title
 * @var string     $content
 * @var string     $active
 * @var array|null $staff
 * @var array|null $flash
 */
$staff = $staff ?: admin_current();
$flash = $flash ?? null;
$menu  = $menu ?? admin_menu();
$brand = $brand ?? setting( 'brand_name', cfg( 'site.name' ) );
$canMenu = static function ( array $item ) : bool {
	$permission = (string) ( $item['permission'] ?? '' );
	$any        = (array) ( $item['permission_any'] ?? array() );
	if ( '' !== $permission ) {
		return admin_can( $permission );
	}
	if ( ! empty( $any ) ) {
		return admin_can_any( $any );
	}
	return true;
};
?><!DOCTYPE html>
<html lang="zh-CN">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex,nofollow">
	<title><?php echo e( $title ); ?> - 伏笔IDC 管理后台</title>
	<link rel="stylesheet" href="<?php echo admin_asset( 'vendor/bootstrap/5.3.3/bootstrap.min.css' ); ?>">
	<link rel="stylesheet" href="<?php echo admin_asset( 'vendor/bootstrap-icons/bootstrap-icons.min.css' ); ?>">
	<link rel="stylesheet" href="<?php echo admin_asset( 'css/admin.css' ); ?>">
</head>
<body>
<div class="admin-shell">
	<aside class="admin-sidebar" id="adminSidebar">
		<a class="admin-brand" href="<?php echo fubi_url( 'admin' ); ?>">
			<i class="bi bi-cloud-arrow-up"></i>
			<span>伏笔IDC<br><small>管理后台</small></span>
		</a>

		<nav class="admin-nav">
			<?php foreach ( $menu as $item ) : ?>
				<?php if ( ! empty( $item['children'] ) ) : ?>
					<?php
					$children = array_values( array_filter( $item['children'], $canMenu ) );
					if ( ! $children ) {
						continue;
					}
					$childActive = false;
					foreach ( $children as $c ) {
						if ( $active === $c['key'] ) {
							$childActive = true;
							break;
						}
					}
					?>
					<div class="admin-nav__group<?php echo $childActive ? ' is-open' : ''; ?>">
						<button type="button" class="admin-nav__link admin-nav__toggle<?php echo $childActive ? ' is-active' : ''; ?>">
							<i class="bi <?php echo e( $item['icon'] ); ?>"></i>
							<span><?php echo e( $item['label'] ); ?></span>
							<i class="bi bi-chevron-down admin-nav__caret"></i>
						</button>
						<div class="admin-nav__sub">
							<?php foreach ( $children as $c ) : ?>
								<a class="admin-nav__sublink<?php echo $active === $c['key'] ? ' is-active' : ''; ?>" href="<?php echo e( $c['url'] ); ?>">
									<i class="bi <?php echo e( $c['icon'] ); ?>"></i>
									<span><?php echo e( $c['label'] ); ?></span>
								</a>
							<?php endforeach; ?>
						</div>
					</div>
					<?php continue; ?>
				<?php endif; ?>
				<?php if ( ! $canMenu( $item ) ) : continue; endif; ?>
				<a class="admin-nav__link<?php echo $active === $item['key'] ? ' is-active' : ''; ?>" href="<?php echo e( $item['url'] ); ?>">
					<i class="bi <?php echo e( $item['icon'] ); ?>"></i>
					<span><?php echo e( $item['label'] ); ?></span>
				</a>
			<?php endforeach; ?>

			<div class="admin-nav__label">账号</div>
			<a class="admin-nav__link<?php echo 'profile' === $active ? ' is-active' : ''; ?>" href="<?php echo fubi_url( 'admin/profile' ); ?>">
				<i class="bi bi-person-gear"></i>
				<span>个人资料</span>
			</a>
			<a class="admin-nav__link" href="<?php echo fubi_url(); ?>" target="_blank" rel="noopener">
				<i class="bi bi-box-arrow-up-right"></i>
				<span>查看前台</span>
			</a>
		</nav>

		<div class="admin-sidebar__footer">
			<?php echo e( $brand ); ?><br>
			Bootstrap 5 · 自研后台
		</div>
	</aside>

	<div class="admin-backdrop" id="adminBackdrop"></div>

	<div class="admin-main">
		<header class="admin-topbar">
			<button class="admin-topbar__toggle" type="button" data-admin-toggle aria-label="打开菜单">
				<i class="bi bi-list"></i>
			</button>
			<h1 class="admin-topbar__title"><?php echo e( $title ); ?></h1>
			<div class="admin-topbar__spacer"></div>

			<?php if ( $staff ) : ?>
				<div class="dropdown">
					<button class="admin-user btn btn-link p-0 dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
						<span class="admin-user__avatar"><?php echo e( mb_substr( $staff['display_name'], 0, 1 ) ); ?></span>
						<span><?php echo e( $staff['display_name'] ); ?></span>
					</button>
					<ul class="dropdown-menu dropdown-menu-end">
						<li><span class="dropdown-item-text small text-muted"><?php echo e( $staff['username'] ); ?> · <?php echo e( $staff['department_name'] ? $staff['department_name'] : '未分配部门' ); ?></span></li>
						<li><a class="dropdown-item" href="<?php echo fubi_url( 'admin/profile' ); ?>">个人资料 / 修改密码</a></li>
						<li><hr class="dropdown-divider"></li>
						<li><a class="dropdown-item text-danger" href="<?php echo fubi_url( 'admin/logout' ); ?>">退出登录</a></li>
					</ul>
				</div>
			<?php endif; ?>
		</header>

		<main class="admin-content">
			<div class="admin-content__inner">
				<?php if ( $flash ) : ?>
					<div class="alert alert-<?php echo e( $flash['type'] ); ?> alert-dismissible fade show" role="alert">
						<?php echo e( $flash['message'] ); ?>
						<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="关闭"></button>
					</div>
				<?php endif; ?>
				<?php echo $content; ?>
			</div>
		</main>
	</div>
</div>

<script src="<?php echo admin_asset( 'vendor/bootstrap/5.3.3/bootstrap.bundle.min.js' ); ?>"></script>
<script src="<?php echo admin_asset( 'js/admin.js' ); ?>"></script>
<script>
(function () {
	Array.prototype.forEach.call(document.querySelectorAll('.admin-nav__toggle'), function (btn) {
		btn.addEventListener('click', function () {
			var group = btn.closest('.admin-nav__group');
			if (group) group.classList.toggle('is-open');
		});
	});
})();
</script>
</body>
</html>
