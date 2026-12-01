<?php
/**
 * 新版前台通用布局。
 *
 * @var string $pageTitle
 * @var string $content
 */
$brand      = $brand ?? setting( 'brand_name', (string) config( 'fubi.site.name' ) );
$slogan     = $slogan ?? setting( 'brand_slogan', (string) config( 'fubi.site.slogan' ) );
$logo       = $logo ?? setting( 'logo' );
$user       = $user ?? current_user();
$cart_count = $cart_count ?? app( \app\service\CartService::class )->count();
$navItems   = $navItems ?? app( \app\service\NavService::class )->items();
$pageTitle  = $pageTitle ?? $brand;
?>
<!doctype html>
<html lang="zh-CN">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?php echo e( $pageTitle ); ?></title>
	<meta name="csrf-token" content="<?php echo e( csrf_token() ); ?>">
	<meta name="api-base" content="<?php echo e( fubi_url( 'api' ) ); ?>">
	<link rel="icon" href="<?php echo fubi_url( 'favicon.ico' ); ?>">
	<link rel="stylesheet" href="<?php echo asset_v( 'vendor/bootstrap/5.3.3/bootstrap.min.css' ); ?>">
	<link rel="stylesheet" href="<?php echo asset_v( 'vendor/bootstrap-icons/bootstrap-icons.min.css' ); ?>">
	<?php include __DIR__ . '/partials/site-style.php'; ?>
	<?php if ( ! empty( $classic_home ) ) : ?>
		<link rel="stylesheet" href="<?php echo asset_v( 'css/home-classic-hero.css' ); ?>">
		<link rel="stylesheet" href="<?php echo asset_v( 'css/home-classic.css' ); ?>">
	<?php endif; ?>
	<?php include __DIR__ . '/partials/site-assets.php'; ?>
	<link rel="stylesheet" href="<?php echo asset_v( 'css/pay-modal.css' ); ?>">
</head>
<body>
<?php include __DIR__ . '/partials/site-nav.php'; ?>
<?php echo $content; ?>
<?php include __DIR__ . '/partials/site-footer.php'; ?>
<?php include __DIR__ . '/partials/payment-modal.php'; ?>
</body>
</html>
