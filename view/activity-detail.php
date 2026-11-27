<?php
/**
 * 活动详情（新版）。
 *
 * @var array $activity
 */
$act = $activity;
?>
<main class="container py-4">
	<nav class="small text-muted mb-3">
		<a class="text-decoration-none" href="<?php echo fubi_url(); ?>">首页</a>
		<span class="mx-1">/</span>
		<a class="text-decoration-none" href="<?php echo fubi_url( 'activity' ); ?>">最新活动</a>
		<span class="mx-1">/</span>
		<span><?php echo e( $act['title'] ); ?></span>
	</nav>

	<article class="c-card overflow-hidden reveal">
		<div class="position-relative">
			<img src="<?php echo e( $act['cover_url'] ); ?>" alt="<?php echo e( $act['title'] ); ?>" style="width:100%;max-height:360px;object-fit:cover">
			<?php if ( ! empty( $act['activity_badge'] ) ) : ?>
				<span class="badge bg-danger position-absolute" style="top:16px;left:16px"><?php echo e( $act['activity_badge'] ); ?></span>
			<?php endif; ?>
		</div>
		<div class="p-4 p-lg-5">
			<h1 class="h3 fw-bold mb-2"><?php echo e( $act['title'] ); ?></h1>
			<p class="text-muted mb-3"><?php echo e( $act['summary'] ); ?></p>
			<div class="d-flex flex-wrap gap-3 small text-muted mb-4">
				<?php if ( ! empty( $act['activity_time'] ) ) : ?><span><i class="bi bi-clock me-1"></i><?php echo e( $act['activity_time'] ); ?></span><?php endif; ?>
				<?php if ( ! empty( $act['countdown_at'] ) ) : ?>
					<span class="text-danger fw-semibold"><i class="bi bi-hourglass-split me-1"></i><span data-countdown="<?php echo e( $act['countdown_at'] ); ?>" data-countdown-label="<?php echo e( $act['countdown_label'] ); ?>">计算中…</span></span>
				<?php endif; ?>
				<span class="badge bg-primary-subtle text-primary"><?php echo e( $act['status_label'] ); ?></span>
			</div>
			<div class="doc-content"><?php echo nl2br( e( (string) $act['content'] ) ); ?></div>
			<div class="d-flex flex-wrap gap-2 mt-4">
				<a class="btn btn-primary px-4" href="<?php echo fubi_url(); ?>">立即选购 <i class="bi bi-arrow-right ms-1"></i></a>
				<a class="btn btn-outline-secondary px-4" href="<?php echo fubi_url( 'activity' ); ?>">返回活动列表</a>
			</div>
		</div>
	</article>
</main>
<?php include __DIR__ . '/partials/countdown.php'; ?>
