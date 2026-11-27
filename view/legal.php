<?php
/**
 * 法律条款公开页。
 *
 * @var array  $doc
 * @var string $content
 */
$effective = ! empty( $doc['effective_at'] ) ? substr( (string) $doc['effective_at'], 0, 10 ) : '';
?>
<div class="legal-page">
	<div class="container py-4 py-lg-5">
		<div class="legal-page__head">
			<div class="legal-page__eyebrow">法律条款</div>
			<h1><?php echo e( $doc['title'] ); ?></h1>
			<p>
				版本 <?php echo e( $doc['version'] ); ?>
				<?php if ( '' !== $effective ) : ?> · 生效日期 <?php echo e( $effective ); ?><?php endif; ?>
			</p>
		</div>
		<article class="legal-content"><?php echo nl2br( e( $content ) ); ?></article>
		<div class="legal-page__foot">
			<a href="<?php echo fubi_url( 'terms' ); ?>">服务协议</a>
			<a href="<?php echo fubi_url( 'privacy' ); ?>">隐私政策</a>
			<a href="<?php echo fubi_url(); ?>">返回首页</a>
		</div>
	</div>
</div>
