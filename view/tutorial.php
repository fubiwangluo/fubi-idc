<?php
/**
 * 教程详情。
 *
 * @var array $tutorial
 */
use app\service\ContentService;
use app\service\TutorialService;

$cover = TutorialService::coverUrl( (string) ( $tutorial['cover'] ?? '' ) );
$date  = ! empty( $tutorial['updated_at'] ) ? substr( (string) $tutorial['updated_at'], 0, 10 ) : substr( (string) $tutorial['created_at'], 0, 10 );
?>
<main class="container py-4">
	<nav class="small text-muted mb-3">
		<a class="text-decoration-none" href="<?php echo fubi_url(); ?>">首页</a>
		<span class="mx-1">/</span>
		<a class="text-decoration-none" href="<?php echo fubi_url( 'tutorials' ); ?>">教程中心</a>
		<span class="mx-1">/</span>
		<span><?php echo e( $tutorial['title'] ); ?></span>
	</nav>

	<div class="row g-3">
		<div class="col-lg-9">
			<article class="c-card overflow-hidden reveal">
				<?php if ( '' !== $cover ) : ?>
					<img src="<?php echo e( $cover ); ?>" alt="<?php echo e( $tutorial['title'] ); ?>" style="width:100%;max-height:360px;object-fit:cover">
				<?php endif; ?>
				<div class="p-4 p-lg-5">
					<div class="d-flex flex-wrap align-items-center gap-2 mb-2">
						<span class="badge bg-primary-subtle text-primary"><?php echo e( $tutorial['category'] ?: '通用教程' ); ?></span>
						<span class="text-muted small"><i class="bi bi-eye me-1"></i><?php echo (int) $tutorial['views']; ?></span>
						<span class="text-muted small">更新于 <?php echo e( $date ); ?></span>
					</div>
					<h1 class="h3 fw-bold mb-3"><?php echo e( $tutorial['title'] ); ?></h1>
					<?php if ( ! empty( $tutorial['summary'] ) ) : ?>
						<p class="p-3 mb-4" style="background:#F7F9FC;border-left:3px solid #165DFF;color:#4E5969;font-size:14px;line-height:1.8"><?php echo e( $tutorial['summary'] ); ?></p>
					<?php endif; ?>
					<div class="tutorial-content"><?php echo $tutorial['content']; // 教程正文由管理员维护，允许 HTML。 ?></div>
				</div>
			</article>
		</div>

		<div class="col-lg-3">
			<div class="c-card p-3 reveal">
				<div class="fw-semibold mb-2">教程附件</div>
				<?php if ( ! empty( $tutorial['file_path'] ) ) : ?>
					<a class="btn btn-primary w-100" href="<?php echo fubi_url( 'tutorials/' . (int) $tutorial['id'] . '/file' ); ?>">
						<i class="bi bi-download me-1"></i>下载附件
					</a>
					<div class="text-muted small mt-2">
						<?php echo e( (string) $tutorial['file_name'] ); ?><br>
						<?php echo e( ContentService::sizeLabel( (int) $tutorial['file_size'] ) ); ?>
						<?php if ( ! empty( $tutorial['file_type'] ) ) : ?> · <?php echo e( strtoupper( (string) $tutorial['file_type'] ) ); ?><?php endif; ?>
					</div>
				<?php else : ?>
					<div class="text-muted small">本教程没有附件。</div>
				<?php endif; ?>
				<hr>
				<a class="btn btn-light w-100" href="<?php echo fubi_url( 'tutorials' ); ?>"><i class="bi bi-arrow-left me-1"></i>返回教程中心</a>
			</div>
		</div>
	</div>
</main>
