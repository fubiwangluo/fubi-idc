<?php
/**
 * 用户中心独立布局（后台式，不套前台导航）。
 *
 * @var string     $title
 * @var string     $content
 * @var string     $active
 * @var array|null $flash
 * @var array      $user
 * @var array      $menu
 * @var string     $balance
 * @var int        $unread
 * @var string     $brand
 */
$name    = $user['display_name'] ? $user['display_name'] : ($user['email'] ?: (string) ($user['phone'] ?? ''));
$initial = mb_strtoupper( mb_substr( $name, 0, 1 ) );
?><!DOCTYPE html>
<html lang="zh-CN">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex,nofollow">
	<title><?php echo e( $title ); ?> - 用户中心</title>
	<link rel="stylesheet" href="<?php echo asset_v( 'vendor/bootstrap/5.3.3/bootstrap.min.css' ); ?>">
	<link rel="stylesheet" href="<?php echo asset_v( 'vendor/bootstrap-icons/bootstrap-icons.min.css' ); ?>">
	<link rel="stylesheet" href="<?php echo asset_v( 'css/admin.css' ); ?>">
	<link rel="stylesheet" href="<?php echo asset_v( 'css/account.css' ); ?>">
	<link rel="stylesheet" href="<?php echo asset_v( 'css/account-console.css' ); ?>">
	<link rel="stylesheet" href="<?php echo asset_v( 'css/service.css' ); ?>">
	<link rel="stylesheet" href="<?php echo asset_v( 'css/pay-modal.css' ); ?>">
</head>
<body>
<div class="admin-shell">
	<aside class="admin-sidebar" id="adminSidebar">
		<a class="admin-brand" href="<?php echo fubi_url( 'account' ); ?>">
			<i class="bi bi-cloud-arrow-up"></i>
			<span><?php echo e( $brand ); ?><br><small>用户中心</small></span>
		</a>

		<nav class="admin-nav" aria-label="用户中心">
			<?php foreach ( $menu as $group => $items ) : ?>
				<div class="admin-nav__label"><?php echo e( $group ); ?></div>
				<?php foreach ( $items as $item ) : ?>
					<a class="admin-nav__link<?php echo $active === $item['key'] ? ' is-active' : ''; ?>" href="<?php echo e( $item['url'] ); ?>">
						<i class="bi <?php echo e( $item['icon'] ?? 'bi-circle' ); ?>"></i>
						<span><?php echo e( $item['label'] ); ?></span>
						<?php if ( 'notifications' === $item['key'] && $unread > 0 ) : ?>
							<span class="ac-console-badge"><?php echo (int) $unread; ?></span>
						<?php endif; ?>
					</a>
				<?php endforeach; ?>
			<?php endforeach; ?>
		</nav>
	</aside>

	<div class="admin-backdrop" id="adminBackdrop"></div>

	<div class="admin-main">
		<header class="admin-topbar">
			<button class="admin-topbar__toggle" type="button" data-admin-toggle aria-label="打开菜单">
				<i class="bi bi-list"></i>
			</button>
			<h1 class="admin-topbar__title"><?php echo e( $title ); ?></h1>
			<div class="admin-topbar__spacer"></div>

			<a class="ac-console-front" href="<?php echo fubi_url(); ?>" target="_blank" rel="noopener">返回前台</a>

			<div class="dropdown">
				<button class="admin-user btn btn-link p-0 dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
					<span class="admin-user__avatar"><?php echo e( $initial ); ?></span>
					<span><?php echo e( $name ); ?></span>
				</button>
				<ul class="dropdown-menu dropdown-menu-end ac-topmenu">
					<li class="ac-topmenu__head">
						<span class="ac-topmenu__avatar"><?php echo e( $initial ); ?></span>
						<div class="ac-topmenu__meta">
							<b><?php echo e( $name ); ?></b>
							<small><?php echo e( $user['email'] ?: (string) ( $user['phone'] ?? '' ) ); ?></small>
						</div>
					</li>
					<li><hr class="dropdown-divider"></li>
					<li><a class="dropdown-item" href="<?php echo fubi_url( 'account' ); ?>"><i class="bi bi-speedometer2"></i><span>控制台</span></a></li>
					<li><a class="dropdown-item" href="<?php echo fubi_url( 'account/profile' ); ?>"><i class="bi bi-person"></i><span>个人中心</span></a></li>
					<li><a class="dropdown-item" href="<?php echo fubi_url( 'account/notifications' ); ?>"><i class="bi bi-bell"></i><span>消息中心</span><?php if ( $unread > 0 ) : ?><em class="ac-topmenu__badge"><?php echo (int) $unread; ?></em><?php endif; ?></a></li>
					<li><span class="ac-topmenu__balance"><i class="bi bi-wallet2"></i><span>账户余额</span><b>&yen;<?php echo e( $balance ); ?></b></span></li>
					<li><hr class="dropdown-divider"></li>
					<li><a class="dropdown-item ac-topmenu__logout" href="<?php echo fubi_url( 'logout' ); ?>"><i class="bi bi-box-arrow-right"></i><span>退出登录</span></a></li>
				</ul>
			</div>
		</header>

		<main class="admin-content">
			<div class="admin-content__inner">
				<?php if ( $flash ) : ?>
					<div class="alert alert-<?php echo e( $flash['type'] ); ?> alert-dismissible fade show" role="alert"
						data-flash-type="<?php echo e( $flash['type'] ); ?>" data-flash-message="<?php echo e( $flash['message'] ); ?>">
						<?php echo e( $flash['message'] ); ?>
						<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="关闭"></button>
					</div>
				<?php endif; ?>
				<?php echo $content; ?>
			</div>
		</main>
	</div>
</div>

<script src="<?php echo asset_v( 'vendor/bootstrap/5.3.3/bootstrap.bundle.min.js' ); ?>"></script>
<script src="<?php echo asset_v( 'vendor/sweetalert2/sweetalert2.all.min.js' ); ?>"></script>
<script src="<?php echo asset_v( 'js/ui.js' ); ?>"></script>
<script src="<?php echo asset_v( 'js/admin.js' ); ?>"></script>
<script src="<?php echo asset_v( 'js/account.js' ); ?>"></script>
<?php include __DIR__ . '/../partials/payment-modal.php'; ?>
</body>
</html>
