<?php
/**
 * 前台 · 网站资讯 / 网站公告详情（新版）。
 *
 * @var array $article
 */
$typeLabel = 'announcement' === ( $article['category'] ?? '' ) ? '网站公告' : '新闻资讯';
$cover     = trim( (string) ( $article['cover'] ?? '' ) );
$coverUrl  = '' !== $cover ? ( preg_match( '#^https?://#i', $cover ) ? $cover : fubi_url( ltrim( $cover, '/' ) ) ) : '';
$date      = ! empty( $article['published_at'] ) ? substr( (string) $article['published_at'], 0, 10 ) : '';
?>
<main class="container py-4">
	<nav class="small text-muted mb-3">
		<a class="text-decoration-none" href="<?php echo fubi_url(); ?>">首页</a>
		<span class="mx-1">/</span>
		<span><?php echo e( $typeLabel ); ?></span>
		<span class="mx-1">/</span>
		<span><?php echo e( $article['title'] ); ?></span>
	</nav>

	<article class="c-card overflow-hidden reveal" style="max-width:920px;margin:0 auto">
		<?php if ( '' !== $coverUrl ) : ?>
			<img src="<?php echo e( $coverUrl ); ?>" alt="<?php echo e( $article['title'] ); ?>" style="width:100%;max-height:380px;object-fit:cover">
		<?php endif; ?>
		<div class="p-4 p-lg-5">
			<div class="small text-muted mb-2"><?php echo e( $typeLabel ); ?><?php echo '' !== $date ? ' · ' . e( $date ) : ''; ?></div>
			<h1 class="h3 fw-bold mb-3"><?php echo e( $article['title'] ); ?></h1>
			<?php if ( ! empty( $article['excerpt'] ) ) : ?>
				<p class="p-3 mb-4" style="background:#F7F9FC;border-left:3px solid #165DFF;color:#4E5969;font-size:14px;line-height:1.8"><?php echo e( $article['excerpt'] ); ?></p>
			<?php endif; ?>
			<div class="doc-content"><?php echo (string) ( $article['content'] ?? '' ); ?></div>
			<div class="mt-4">
				<a class="btn btn-outline-secondary" href="<?php echo fubi_url(); ?>">返回首页</a>
			</div>
		</div>
	</article>
</main>
