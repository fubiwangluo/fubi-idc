<?php
/**
 * 文档中心（分类按钮 + 内容列表）。
 *
 * 只展示后台「文档中心」能维护的三类：网站资讯、网站公告、资源下载。
 *
 * @var array  $news
 * @var array  $announcements
 * @var array  $downloads
 * @var array  $tabs
 * @var string $tab
 * @var string $q
 */
use app\service\ContentService;
use app\service\TutorialService;

$q     = (string) ( $q ?? '' );
$tab   = (string) ( $tab ?? 'news' );
$tcat  = (string) ( $tcat ?? '' );
$tutorials     = $tutorials ?? array();
$tutorial_cats = $tutorial_cats ?? array();
$base = fubi_url( 'docs' );
$link = static function ( string $key ) use ( $base, $q ) {
	return $base . '?tab=' . rawurlencode( $key ) . ( '' !== $q ? '&q=' . rawurlencode( $q ) : '' );
};
$tLink = static function ( string $key ) use ( $base, $q ) {
	$params = array( 'tab' => 'tutorials' );
	if ( '' !== $key ) {
		$params['tcat'] = $key;
	}
	if ( '' !== $q ) {
		$params['q'] = $q;
	}
	return $base . '?' . http_build_query( $params );
};
$articleRows = static function ( array $items ) : void {
	foreach ( $items as $a ) {
		$date = ! empty( $a['published_at'] ) ? substr( (string) $a['published_at'], 0, 10 ) : '';
		?>
		<a class="doc-row doc-row--article" href="<?php echo fubi_url( 'news/' . (int) $a['id'] ); ?>">
			<span class="doc-row__main">
				<span class="doc-row__title">
					<?php if ( ! empty( $a['is_top'] ) ) : ?><span class="badge bg-danger-subtle text-danger me-1">置顶</span><?php endif; ?>
					<?php echo e( $a['title'] ); ?>
				</span>
				<?php if ( ! empty( $a['excerpt'] ) ) : ?><span class="doc-row__desc"><?php echo e( mb_substr( (string) $a['excerpt'], 0, 110 ) ); ?></span><?php endif; ?>
			</span>
			<span class="doc-row__side">
				<span class="text-muted small"><?php echo e( $date ); ?></span>
				<i class="bi bi-chevron-right"></i>
			</span>
		</a>
		<?php
	}
};
$downloadRows = static function ( array $items ) : void {
	foreach ( $items as $row ) {
		?>
		<div class="doc-row doc-row--download">
			<span class="doc-row__main">
				<span class="doc-row__title">
					<i class="bi bi-file-earmark-arrow-down text-primary me-2"></i><?php echo e( $row['title'] ); ?>
					<?php if ( ! empty( $row['category'] ) ) : ?><span class="badge bg-primary-subtle text-primary ms-1"><?php echo e( $row['category'] ); ?></span><?php endif; ?>
				</span>
				<?php if ( ! empty( $row['description'] ) ) : ?><span class="doc-row__desc"><?php echo e( mb_substr( (string) $row['description'], 0, 110 ) ); ?></span><?php endif; ?>
				<span class="text-muted small">
					<?php echo e( ContentService::sizeLabel( (int) $row['file_size'] ) ); ?>
					<?php if ( ! empty( $row['published_at'] ) ) : ?> · <?php echo e( substr( (string) $row['published_at'], 0, 10 ) ); ?><?php endif; ?>
					· 已下载 <?php echo (int) $row['downloads']; ?> 次
				</span>
			</span>
			<a class="btn btn-sm btn-primary" href="<?php echo fubi_url( 'downloads/' . (int) $row['id'] . '/file' ); ?>"><i class="bi bi-download me-1"></i>下载</a>
		</div>
		<?php
	}
};

$rows = 'announcement' === $tab ? $announcements : ( 'downloads' === $tab ? $downloads : $news );
?>
<main class="container py-4">
	<div class="c-card mb-3 reveal">
		<div class="c-card__head docs-head">
			<div>
				<h1 class="h5 fw-bold mb-1"><i class="bi bi-journal-text text-primary me-1"></i>文档中心</h1>
				<p class="text-muted small mb-0">网站资讯、网站公告、教程中心与资源下载，选择下方类别查看。</p>
			</div>
			<form class="docs-search" method="get" action="<?php echo $base; ?>">
				<input type="hidden" name="tab" value="<?php echo e( $tab ); ?>">
				<input class="form-control form-control-sm docs-search__input" name="q" value="<?php echo e( $q ); ?>" placeholder="搜索标题 / 内容">
				<button class="btn btn-sm btn-primary docs-search__btn" type="submit">搜索</button>
			</form>
		</div>
	</div>

	<div class="c-tabs docs-tabs mb-3 reveal" role="tablist">
		<?php foreach ( $tabs as $key => $t ) : ?>
			<a class="c-tab<?php echo $key === $tab ? ' active' : ''; ?>" href="<?php echo e( $link( (string) $key ) ); ?>">
				<i class="bi <?php echo e( $t['icon'] ); ?>"></i>
				<?php echo e( $t['label'] ); ?>
				<span class="badge rounded-pill"><?php echo (int) $t['count']; ?></span>
			</a>
		<?php endforeach; ?>
	</div>

	<?php if ( 'tutorials' === $tab ) : ?>
		<?php if ( $tutorial_cats ) : ?>
			<div class="c-tabs c-tabs--sub docs-tabs mb-3 reveal" role="tablist">
				<a class="c-tab<?php echo '' === $tcat ? ' active' : ''; ?>" href="<?php echo e( $tLink( '' ) ); ?>">全部<span class="badge rounded-pill"><?php echo (int) array_sum( array_column( $tutorial_cats, 'count' ) ); ?></span></a>
				<?php foreach ( $tutorial_cats as $tc ) : ?>
					<a class="c-tab<?php echo $tcat === $tc['name'] ? ' active' : ''; ?>" href="<?php echo e( $tLink( (string) $tc['name'] ) ); ?>"><?php echo e( $tc['name'] ); ?><span class="badge rounded-pill"><?php echo (int) $tc['count']; ?></span></a>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<?php if ( empty( $tutorials ) ) : ?>
			<div class="c-card p-5 text-center text-muted reveal">
				<i class="bi bi-inbox fs-1 d-block mb-2"></i>
				<?php echo '' !== $q ? '没有找到匹配的教程。' : '该分类下暂无教程。'; ?>
			</div>
		<?php else : ?>
			<div class="tutorial-grid">
				<?php foreach ( $tutorials as $t ) : ?>
					<?php $tcover = TutorialService::coverUrl( (string) ( $t['cover'] ?? '' ) ); ?>
					<a class="tutorial-card reveal" href="<?php echo fubi_url( 'tutorials/' . (int) $t['id'] ); ?>">
						<div class="tutorial-card__cover">
							<?php if ( '' !== $tcover ) : ?>
								<img src="<?php echo e( $tcover ); ?>" alt="<?php echo e( $t['title'] ); ?>" loading="lazy">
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
	<?php elseif ( empty( $rows ) ) : ?>
		<div class="c-card p-5 text-center text-muted reveal">
			<i class="bi bi-inbox fs-1 d-block mb-2"></i>
			<?php echo '' !== $q ? '没有找到匹配的内容。' : '该类别下暂无内容。'; ?>
		</div>
	<?php else : ?>
		<div class="c-card reveal">
			<div class="c-card__head">
				<h2 class="c-card__title">
					<i class="bi <?php echo e( $tabs[ $tab ]['icon'] ?? 'bi-journal-text' ); ?> text-primary me-1"></i>
					<?php echo e( $tabs[ $tab ]['label'] ?? '' ); ?>
				</h2>
				<span class="badge text-bg-secondary"><?php echo count( $rows ); ?></span>
			</div>
			<div class="c-card__body pt-2">
				<?php
				if ( 'downloads' === $tab ) {
					$downloadRows( $rows );
				} else {
					$articleRows( $rows );
				}
				?>
			</div>
		</div>
	<?php endif; ?>
</main>
