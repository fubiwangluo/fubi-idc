<?php
/**
 * 教程中心列表。
 *
 * @var array  $list
 * @var array  $categories
 * @var string $cat
 * @var string $q
 */
use app\service\TutorialService;

$cat = (string) ( $cat ?? '' );
$q   = (string) ( $q ?? '' );
$base = fubi_url( 'tutorials' );
$link = static function ( string $key ) use ( $base, $q ) {
	$params = array();
	if ( '' !== $key ) {
		$params['cat'] = $key;
	}
	if ( '' !== $q ) {
		$params['q'] = $q;
	}
	return $base . ( $params ? '?' . http_build_query( $params ) : '' );
};
?>
<main class="container py-4">
	<div class="c-card mb-3 reveal">
		<div class="c-card__head">
			<div>
				<h1 class="h5 fw-bold mb-1"><i class="bi bi-mortarboard text-primary me-1"></i>教程中心</h1>
				<p class="text-muted small mb-0">购买、配置与使用教程，选择分类查看。</p>
			</div>
			<form class="d-flex gap-2" method="get" action="<?php echo $base; ?>">
				<?php if ( '' !== $cat ) : ?><input type="hidden" name="cat" value="<?php echo e( $cat ); ?>"><?php endif; ?>
				<input class="form-control form-control-sm" name="q" value="<?php echo e( $q ); ?>" placeholder="搜索教程" style="width:200px">
				<button class="btn btn-sm btn-primary" type="submit">搜索</button>
			</form>
		</div>
	</div>

	<div class="c-tabs mb-3 reveal" role="tablist">
		<a class="c-tab<?php echo '' === $cat ? ' active' : ''; ?>" href="<?php echo e( $link( '' ) ); ?>">
			<i class="bi bi-grid"></i>全部
			<span class="badge rounded-pill"><?php echo array_sum( array_column( $categories, 'count' ) ); ?></span>
		</a>
		<?php foreach ( $categories as $c ) : ?>
			<a class="c-tab<?php echo $cat === $c['name'] ? ' active' : ''; ?>" href="<?php echo e( $link( $c['name'] ) ); ?>">
				<i class="bi bi-folder2-open"></i>
				<?php echo e( $c['name'] ); ?>
				<span class="badge rounded-pill"><?php echo (int) $c['count']; ?></span>
			</a>
		<?php endforeach; ?>
	</div>

	<?php if ( empty( $list ) ) : ?>
		<div class="c-card p-5 text-center text-muted reveal">
			<i class="bi bi-inbox fs-1 d-block mb-2"></i>
			<?php echo '' !== $q ? '没有找到匹配的教程。' : '该分类下暂无教程。'; ?>
		</div>
	<?php else : ?>
		<div class="tutorial-grid">
			<?php foreach ( $list as $t ) : ?>
				<?php $cover = TutorialService::coverUrl( (string) ( $t['cover'] ?? '' ) ); ?>
				<a class="tutorial-card reveal" href="<?php echo fubi_url( 'tutorials/' . (int) $t['id'] ); ?>">
					<div class="tutorial-card__cover">
						<?php if ( '' !== $cover ) : ?>
							<img src="<?php echo e( $cover ); ?>" alt="<?php echo e( $t['title'] ); ?>" loading="lazy">
						<?php else : ?>
							<span class="tutorial-card__ph"><i class="bi bi-journal-code"></i></span>
						<?php endif; ?>
						<?php if ( ! empty( $t['file_path'] ) ) : ?>
							<span class="tutorial-card__file"><i class="bi bi-paperclip"></i>附件</span>
						<?php endif; ?>
					</div>
					<div class="tutorial-card__body">
						<div class="d-flex align-items-center gap-2 mb-1">
							<span class="badge bg-primary-subtle text-primary"><?php echo e( $t['category'] ?: '通用教程' ); ?></span>
							<span class="text-muted small"><i class="bi bi-eye me-1"></i><?php echo (int) $t['views']; ?></span>
						</div>
						<h2 class="tutorial-card__title"><?php echo e( $t['title'] ); ?></h2>
						<?php if ( ! empty( $t['summary'] ) ) : ?>
							<p class="tutorial-card__desc"><?php echo e( mb_substr( (string) $t['summary'], 0, 90 ) ); ?></p>
						<?php endif; ?>
					</div>
				</a>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</main>
