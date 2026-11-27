<?php
/**
 * 首页：内容来自后台「系统设置 → 首页设置」的 HTML。
 *
 * @var string $home_html
 */
$html  = trim( (string) ( $home_html ?? '' ) );
$brand = setting( 'brand_name', (string) config( 'fubi.site.name' ) );
?>
<main class="container py-4">
	<?php if ( '' !== $html ) : ?>
		<div class="c-card reveal p-4 p-lg-5"><?php echo $home_html; ?></div>
	<?php else : ?>
		<div class="c-card reveal p-5 text-center">
			<div class="stat-icon mx-auto mb-3" style="width:56px;height:56px;font-size:26px"><i class="bi bi-house-door"></i></div>
			<h1 class="h3 fw-bold mb-2">欢迎来到 <?php echo e( $brand ); ?></h1>
			<p class="text-muted mb-4">首页内容可以在后台「系统设置 → 首页设置」中自定义 HTML。</p>
			<a class="btn btn-primary px-4" href="<?php echo fubi_url( 'product' ); ?>">查看产品与服务 <i class="bi bi-arrow-right ms-1"></i></a>
		</div>
	<?php endif; ?>
</main>
