<?php
/**
 * 后台 · 媒体库。
 *
 * @var array $rows
 * @var bool  $can_manage
 */
use app\service\ContentService;
?>
<?php include __DIR__ . '/partials/content-tabs.php'; ?>

<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
	<div>
		<h2 class="h5 mb-1">媒体库</h2>
		<p class="text-muted small mb-0">上传图片或视频，复制外链或本站路径即可在其他页面使用。</p>
	</div>
</div>

<?php if ( $can_manage ) : ?>
	<div class="admin-card mb-3">
		<div class="admin-card__head">
			<div>
				<h3 class="admin-card__title">上传媒体</h3>
				<p class="admin-card__desc">支持 JPG / PNG / WebP / GIF / SVG / MP4 / WebM / OGG / MOV，单个文件最大 50MB，可多选。</p>
			</div>
		</div>
		<form method="post" action="<?php echo fubi_url( 'admin/media/upload' ); ?>" enctype="multipart/form-data" class="row g-2 align-items-end">
			<?php echo admin_csrf_field(); ?>
			<div class="col-md-8">
				<input class="form-control" type="file" name="files[]" accept="image/*,video/*" multiple required>
			</div>
			<div class="col-md-3">
				<button class="btn btn-primary w-100" type="submit"><i class="bi bi-cloud-upload me-1"></i>上传</button>
			</div>
		</form>
	</div>
<?php endif; ?>

<?php if ( empty( $rows ) ) : ?>
	<div class="admin-card text-center py-5 text-muted">
		<i class="bi bi-images fs-1 d-block mb-2"></i>
		媒体库还是空的，上传第一张图片或视频吧。
	</div>
<?php else : ?>
	<div class="row g-3">
		<?php foreach ( $rows as $row ) : ?>
			<?php
			$path   = (string) $row['path'];
			$site   = '/' . ltrim( $path, '/' );
			$extern = fubi_url( $path );
			?>
			<div class="col-md-6 col-xl-4">
				<div class="admin-card h-100 mb-0">
					<div class="p-2" style="background:#F7F8FA;border-bottom:1px solid #E5E6EB">
						<?php if ( 'video' === ( $row['kind'] ?? '' ) ) : ?>
							<video src="<?php echo e( $extern ); ?>" controls muted style="width:100%;height:180px;object-fit:contain;background:#000;border-radius:4px"></video>
						<?php else : ?>
							<img src="<?php echo e( $extern ); ?>" alt="<?php echo e( $row['original_name'] ); ?>" style="width:100%;height:180px;object-fit:contain;background:#fff;border-radius:4px">
						<?php endif; ?>
					</div>
					<div class="p-3">
						<div class="fw-semibold text-truncate" title="<?php echo e( $row['original_name'] ); ?>"><?php echo e( $row['original_name'] ); ?></div>
						<div class="text-muted small mb-2"><?php echo e( strtoupper( (string) ( $row['kind'] ?? '' ) ) ); ?> · <?php echo e( ContentService::sizeLabel( (int) $row['size'] ) ); ?> · <?php echo e( $row['created_at'] ); ?></div>
						<label class="form-label small mb-1">外链（完整地址）</label>
						<div class="input-group input-group-sm mb-2">
							<input class="form-control" value="<?php echo e( $extern ); ?>" readonly>
							<button class="btn btn-outline-secondary" type="button" data-copy="<?php echo e( $extern ); ?>">复制</button>
						</div>
						<label class="form-label small mb-1">本站路径</label>
						<div class="input-group input-group-sm mb-3">
							<input class="form-control" value="<?php echo e( $site ); ?>" readonly>
							<button class="btn btn-outline-secondary" type="button" data-copy="<?php echo e( $site ); ?>">复制</button>
						</div>
						<?php if ( $can_manage ) : ?>
							<form method="post" action="<?php echo fubi_url( 'admin/media/' . (int) $row['id'] . '/delete' ); ?>" onsubmit="return confirm('确定删除这个媒体文件吗？')">
								<?php echo admin_csrf_field(); ?>
								<button class="btn btn-sm btn-light text-danger w-100" type="submit"><i class="bi bi-trash me-1"></i>删除</button>
							</form>
						<?php endif; ?>
					</div>
				</div>
			</div>
		<?php endforeach; ?>
	</div>
<?php endif; ?>

<script>
(function () {
	Array.prototype.forEach.call(document.querySelectorAll('[data-copy]'), function (btn) {
		btn.addEventListener('click', function () {
			var text = btn.getAttribute('data-copy');
			var done = function () { btn.textContent = '已复制'; setTimeout(function () { btn.textContent = '复制'; }, 1200); };
			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(text).then(done).catch(function () { window.prompt('复制以下链接', text); });
			} else {
				window.prompt('复制以下链接', text);
			}
		});
	});
})();
</script>
