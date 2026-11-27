<?php
/**
 * 前台 · 资源下载（新版）。
 *
 * @var array $rows
 */
use app\service\ContentService;
?>
<main class="container py-4">
	<div class="c-card mb-3 reveal">
		<div class="c-card__head">
			<div>
				<h1 class="h5 fw-bold mb-1"><i class="bi bi-download text-primary me-1"></i>资源下载</h1>
				<p class="text-muted small mb-0">常用工具、系统镜像与使用文档，点击即可下载。</p>
			</div>
			<a class="btn btn-sm btn-light" href="<?php echo fubi_url( 'docs' ); ?>">返回文档中心</a>
		</div>
	</div>

	<?php if ( empty( $rows ) ) : ?>
		<div class="c-card p-5 text-center text-muted reveal">
			<i class="bi bi-inbox fs-1 d-block mb-2"></i>
			暂无可下载资源。
		</div>
	<?php else : ?>
		<div class="d-grid gap-3">
			<?php foreach ( $rows as $row ) : ?>
				<div class="c-card p-3 p-lg-4 reveal">
					<div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
						<div style="min-width:0">
							<div class="d-flex flex-wrap align-items-center gap-2 mb-1">
								<h2 class="h6 fw-bold mb-0"><?php echo e( $row['title'] ); ?></h2>
								<?php if ( ! empty( $row['category'] ) ) : ?><span class="badge bg-primary-subtle text-primary"><?php echo e( $row['category'] ); ?></span><?php endif; ?>
							</div>
							<?php if ( ! empty( $row['description'] ) ) : ?>
								<p class="text-muted small mb-2"><?php echo nl2br( e( (string) $row['description'] ) ); ?></p>
							<?php endif; ?>
							<div class="small text-muted">
								<?php echo e( ContentService::sizeLabel( (int) $row['file_size'] ) ); ?>
								<?php if ( ! empty( $row['published_at'] ) ) : ?> · <?php echo e( substr( (string) $row['published_at'], 0, 10 ) ); ?><?php endif; ?>
								· 已下载 <?php echo (int) $row['downloads']; ?> 次
							</div>
						</div>
						<a class="btn btn-primary" href="<?php echo fubi_url( 'downloads/' . (int) $row['id'] . '/file' ); ?>">
							<i class="bi bi-download me-1"></i>立即下载
						</a>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</main>
