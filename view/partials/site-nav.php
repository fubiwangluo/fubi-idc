<?php
/**
 * 新版前台导航。
 *
 * 左侧：Logo + 后台可配置的导航菜单。
 * 右侧：文档中心、购物车、登录/注册（或控制台/退出）。
 */
$navItems   = $navItems ?? app( \app\service\NavService::class )->items();
$brand      = $brand ?? setting( 'brand_name', (string) config( 'fubi.site.name' ) );
$logo       = $logo ?? setting( 'logo' );
$user       = $user ?? current_user();
$cart_count = (int) ( $cart_count ?? 0 );

$path = '/' . trim( (string) request()->pathinfo(), '/' );
if ( '//' === $path ) {
	$path = '/';
}
$activeAssigned = false;
$navHref        = static function ( string $url ) : string {
	$url = trim( $url );
	if ( preg_match( '#^https?://#i', $url ) ) {
		return $url;
	}
	return link_url( $url );
};
$isExternal = static fn ( string $url ) : bool => (bool) preg_match( '#^https?://#i', $url );
?>
<nav class="navbar navbar-expand-lg site-nav border-bottom sticky-top">
	<div class="container-fluid px-0">
		<a class="navbar-brand d-flex align-items-center gap-2" href="<?php echo fubi_url(); ?>">
			<?php if ( '' !== trim( (string) $logo ) ) : ?>
				<img src="<?php echo e( link_url( $logo ) ); ?>" alt="<?php echo e( $brand ); ?>">
			<?php else : ?>
				<span><?php echo e( $brand ); ?></span>
			<?php endif; ?>
		</a>
		<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#siteNav" aria-controls="siteNav" aria-expanded="false" aria-label="展开导航">
			<span class="navbar-toggler-icon"></span>
		</button>
		<div class="collapse navbar-collapse" id="siteNav">
			<div class="d-flex flex-column flex-lg-row align-items-stretch align-items-lg-center gap-2 me-lg-auto my-3 my-lg-0">
				<?php foreach ( $navItems as $item ) : ?>
					<?php
					$url    = (string) ( $item['url'] ?? '' );
					$target = $url;
					$target = trim( $target, '/' );
					$isActive = false;
					if ( ! $activeAssigned ) {
						if ( '' === $target || '/' === $url ) {
							$isActive = '/' === $path;
						} else {
							$isActive = $path === '/' . $target || 0 === strpos( $path, '/' . $target . '/' );
						}
						if ( $isActive ) {
							$activeAssigned = true;
						}
					}
					?>
					<a class="c-nav-tab<?php echo $isActive ? ' active' : ''; ?>" href="<?php echo e( $navHref( $url ) ); ?>"<?php echo $isExternal( $url ) ? ' target="_blank" rel="noopener"' : ''; ?>>
						<?php echo e( (string) ( $item['label'] ?? '' ) ); ?>
						<?php if ( '' !== trim( (string) ( $item['badge'] ?? '' ) ) ) : ?>
							<span class="badge bg-danger"><?php echo e( (string) $item['badge'] ); ?></span>
						<?php endif; ?>
					</a>
				<?php endforeach; ?>
			</div>
			<div class="d-flex flex-column flex-lg-row align-items-stretch align-items-lg-center gap-2">
				<a class="c-nav-tab<?php echo 0 === strpos( $path, '/docs' ) ? ' active' : ''; ?>" href="<?php echo fubi_url( 'docs' ); ?>">
					<i class="bi bi-journal-text"></i>文档中心
				</a>
				<a class="c-nav-tab<?php echo 0 === strpos( $path, '/cart' ) ? ' active' : ''; ?>" href="<?php echo fubi_url( 'cart' ); ?>">
					<i class="bi bi-cart3"></i>购物车
					<?php if ( $cart_count > 0 ) : ?><span class="badge bg-primary"><?php echo $cart_count; ?></span><?php endif; ?>
				</a>
				<?php if ( $user ) : ?>
					<a class="btn btn-outline-secondary btn-sm" href="<?php echo fubi_url( 'account' ); ?>">控制台</a>
					<a class="btn btn-primary btn-sm" href="<?php echo fubi_url( 'logout' ); ?>">退出</a>
				<?php else : ?>
					<a class="btn btn-outline-secondary btn-sm" href="<?php echo fubi_url( 'login' ); ?>">登录</a>
					<a class="btn btn-primary btn-sm" href="<?php echo fubi_url( 'register' ); ?>">免费注册</a>
				<?php endif; ?>
			</div>
		</div>
	</div>
</nav>
