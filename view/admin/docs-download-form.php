<?php
/**
 * 后台 · 资源下载新增/编辑。
 *
 * @var array  $download
 * @var string $published
 * @var string $error
 * @var string $form_action
 */
use app\service\ContentService;

$d = $download ?: [];
?>
<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
	<div>
		<a class="text-muted small" href="<?php echo fubi_url( 'admin/docs/downloads' ); ?>"><i class="bi bi-arrow-left"></i> 返回资源列表</a>
		<h2 class="h5 mt-2 mb-1"><?php echo empty( $d['id'] ) ? '新增资源' : '编辑资源'; ?></h2>
		<p class="text-muted small mb-0">文件保存在非公开目录，前台通过下载路由读取。</p>
	</div>
</div>

<?php if ( '' !== $error ) : ?><div class="alert alert-danger py-2"><?php echo e( $error ); ?></div><?php endif; ?>

<form method="post" action="<?php echo e( $form_action ); ?>" enctype="multipart/form-data">
	<?php echo admin_csrf_field(); ?>

	<div class="row g-3">
		<div class="col-lg-8">
			<div class="admin-card">
				<div class="admin-card__head"><h3 class="admin-card__title">资源信息</h3></div>
				<div class="mb-3">
					<label class="form-label" for="title">资源名称</label>
					<input class="form-control" id="title" name="title" maxlength="190" value="<?php echo e( $d['title'] ?? '' ); ?>" required>
				</div>
				<div class="row g-3 mb-3">
					<div class="col-md-6">
						<label class="form-label" for="category">分类</label>
						<input class="form-control" id="category" name="category" maxlength="60" value="<?php echo e( $d['category'] ?? '' ); ?>" placeholder="如 常用工具 / 系统镜像 / 使用文档">
					</div>
					<div class="col-md-3">
						<label class="form-label" for="sort">排序</label>
						<input class="form-control" id="sort" name="sort" type="number" value="<?php echo (int) ( $d['sort'] ?? 0 ); ?>">
						<div class="form-text">数字越小越靠前。</div>
					</div>
					<div class="col-md-3">
						<label class="form-label" for="published_at">发布时间</label>
						<input class="form-control" id="published_at" name="published_at" type="datetime-local" value="<?php echo e( $published ); ?>">
					</div>
				</div>
				<div class="mb-3">
					<label class="form-label" for="description">资源说明</label>
					<textarea class="form-control" id="description" name="description" rows="6" placeholder="版本、适用系统、安装说明等"><?php echo e( $d['description'] ?? '' ); ?></textarea>
				</div>
				<?php echo admin_switch( 'enabled', 'enabled', '上架，前台可见并可下载', (int) ( $d['enabled'] ?? 1 ) === 1 ); ?>
			</div>
		</div>

		<div class="col-lg-4">
			<div class="admin-card">
				<div class="admin-card__head"><h3 class="admin-card__title">资源文件</h3></div>
				<?php if ( ! empty( $d['file_path'] ) ) : ?>
					<div class="mb-3 p-3 rounded" style="background:#f7f8fa;border:1px solid #e5e6eb">
						<div class="small fw-semibold"><?php echo e( $d['file_name'] ?: '已上传文件' ); ?></div>
						<div class="text-muted small"><?php echo e( ContentService::sizeLabel( (int) $d['file_size'] ) ); ?> · 已下载 <?php echo (int) $d['downloads']; ?> 次</div>
					</div>
				<?php endif; ?>
				<label class="form-label" for="file"><?php echo empty( $d['file_path'] ) ? '上传文件' : '替换文件（可选）'; ?></label>
				<input class="form-control" id="file" name="file" type="file">
				<div class="form-text">支持 zip/rar/7z/tar/gz/pdf/doc/docx/xls/xlsx/ppt/pptx/txt/iso/img/apk/exe，最大 50MB。</div>
				<button class="btn btn-primary w-100 mt-4" type="submit">保存资源</button>
			</div>
		</div>
	</div>
</form>
