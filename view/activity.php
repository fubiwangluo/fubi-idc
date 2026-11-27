<?php
/**
 * 最新活动列表（新版，无轮播图）。
 *
 * @var array  $activities
 * @var array  $tabs
 * @var array  $statuses
 * @var string $active
 */
$active = $active ?? 'all';
?>
<main class="container py-4">
	<div class="c-card mb-3 reveal">
		<div class="c-card__head">
			<div>
				<h1 class="h5 fw-bold mb-1"><i class="bi bi-megaphone text-primary me-1"></i>最新活动</h1>
				<p class="text-muted small mb-0">免费试用、产品促销、开发者资源，助您降本增效。</p>
			</div>
			<a class="btn btn-sm btn-primary" href="<?php echo fubi_url( 'account/tickets/new?type=presale' ); ?>">
				<i class="bi bi-chat-dots me-1"></i>加入活动发布群
			</a>
		</div>
	</div>

	<div class="c-tabs mb-3 reveal" role="tablist">
		<?php foreach ( $tabs as $key => $label ) : ?>
			<button class="c-tab<?php echo $active === $key ? ' active' : ''; ?>" type="button" data-activity-tab="<?php echo e( $key ); ?>">
				<?php echo e( $label ); ?>
				<span class="badge rounded-pill"><?php echo $key === 'all' ? count( $activities ) : count( array_filter( $activities, static fn ( $a ) => $a['activity_status'] === $key ) ); ?></span>
			</button>
		<?php endforeach; ?>
	</div>

	<?php if ( empty( $activities ) ) : ?>
		<div class="c-card p-5 text-center text-muted reveal">
			<i class="bi bi-megaphone fs-1 d-block mb-2"></i>
			<div class="fw-semibold text-dark mb-1">暂无活动</div>
			<p class="small mb-0">新的优惠活动正在筹备中，敬请期待。</p>
		</div>
	<?php else : ?>
		<div class="row g-3" data-activity-grid>
			<?php foreach ( $activities as $act ) : ?>
				<div class="col-md-6 col-xl-4" data-activity-card data-status="<?php echo e( $act['activity_status'] ); ?>"<?php echo 'all' !== $active && $act['activity_status'] !== $active ? ' hidden' : ''; ?>>
					<a class="activity-card d-block text-reset reveal" href="<?php echo e( $act['detail_url'] ); ?>">
						<div class="position-relative">
							<img src="<?php echo e( $act['cover_url'] ); ?>" alt="<?php echo e( $act['title'] ); ?>" loading="lazy">
							<?php if ( ! empty( $act['activity_badge'] ) ) : ?>
								<span class="badge bg-danger position-absolute" style="top:12px;left:12px"><?php echo e( $act['activity_badge'] ); ?></span>
							<?php endif; ?>
						</div>
						<div class="activity-card__body">
							<h2 class="activity-card__title"><?php echo e( $act['title'] ); ?></h2>
							<p class="activity-card__desc"><?php echo e( $act['summary'] ); ?></p>
							<div class="activity-card__meta">
								<span><i class="bi bi-clock me-1"></i><?php echo e( $act['activity_time'] ?: '长期有效' ); ?></span>
								<?php if ( ! empty( $act['countdown_at'] ) ) : ?>
									<span class="text-danger fw-semibold"><i class="bi bi-hourglass-split me-1"></i><span data-countdown="<?php echo e( $act['countdown_at'] ); ?>" data-countdown-label="<?php echo e( $act['countdown_label'] ); ?>">计算中…</span></span>
								<?php endif; ?>
								<span class="badge bg-primary-subtle text-primary"><?php echo e( $act['status_label'] ); ?></span>
							</div>
						</div>
					</a>
				</div>
			<?php endforeach; ?>
		</div>
		<p class="text-center text-muted small mt-4 mb-0">更多优惠活动，敬请期待！</p>
	<?php endif; ?>
</main>
<?php include __DIR__ . '/partials/countdown.php'; ?>

<script>
(function () {
	var tabs = document.querySelectorAll('[data-activity-tab]');
	var cards = document.querySelectorAll('[data-activity-card]');
	Array.prototype.forEach.call(tabs, function (tab) {
		tab.addEventListener('click', function () {
			var key = tab.getAttribute('data-activity-tab');
			Array.prototype.forEach.call(tabs, function (t) {
				t.classList.toggle('active', t === tab);
			});
			Array.prototype.forEach.call(cards, function (card) {
				card.hidden = key !== 'all' && card.getAttribute('data-status') !== key;
			});
		});
	});
})();
</script>
