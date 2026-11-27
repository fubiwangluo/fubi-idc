<?php
/**
 * 后台 · 教程新增/编辑。
 *
 * @var array|null $row
 * @var string     $error
 */
use app\service\TutorialService;

$row   = $row ?: array();
$id    = (int) ( $row['id'] ?? 0 );
$cover = TutorialService::coverUrl( (string) ( $row['cover'] ?? '' ) );
?>
<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
	<div>
		<a class="text-muted small" href="<?php echo fubi_url( 'admin/tutorials' ); ?>"><i class="bi bi-arrow-left"></i> 返回教程列表</a>
		<h2 class="h5 mt-2 mb-1"><?php echo $id ? '编辑教程' : '新增教程'; ?></h2>
	</div>
</div>

<?php if ( '' !== (string) $error ) : ?>
	<div class="alert alert-danger py-2 small"><?php echo e( $error ); ?></div>
<?php endif; ?>

<form method="post" action="<?php echo $id ? fubi_url( 'admin/tutorials/' . $id . '/edit' ) : fubi_url( 'admin/tutorials/create' ); ?>" enctype="multipart/form-data">
	<?php echo admin_csrf_field(); ?>

	<div class="admin-card">
		<div class="admin-card__head">
			<div>
				<h3 class="admin-card__title">基本信息</h3>
				<p class="admin-card__desc">标题、分类与简介会显示在教程中心列表。</p>
			</div>
		</div>
		<div class="row g-3">
			<div class="col-md-8">
				<label class="form-label" for="title">教程标题</label>
				<input class="form-control" id="title" name="title" maxlength="190" value="<?php echo e( (string) ( $row['title'] ?? '' ) ); ?>" required>
			</div>
			<div class="col-md-4">
				<label class="form-label" for="category">分类</label>
				<input class="form-control" id="category" name="category" maxlength="60" list="tutorialCategories" value="<?php echo e( (string) ( $row['category'] ?? '' ) ); ?>" placeholder="如 新手入门 / 云服务器">
				<datalist id="tutorialCategories">
					<option value="新手入门">
					<option value="云服务器">
					<option value="物理机">
					<option value="CDN">
					<option value="计费与续费">
					<option value="常见问题">
				</datalist>
			</div>
			<div class="col-12">
				<label class="form-label" for="summary">简介</label>
				<textarea class="form-control" id="summary" name="summary" rows="2" maxlength="500" placeholder="一句话介绍本教程"><?php echo e( (string) ( $row['summary'] ?? '' ) ); ?></textarea>
			</div>
			<div class="col-md-3">
				<label class="form-label" for="sort">排序</label>
				<input class="form-control" id="sort" name="sort" type="number" value="<?php echo (int) ( $row['sort'] ?? 0 ); ?>">
				<div class="form-text">数字越小越靠前。</div>
			</div>
			<div class="col-md-3">
				<label class="form-label">状态</label>
				<div class="form-check form-switch mt-2">
					<input class="form-check-input" type="checkbox" role="switch" id="enabled" name="enabled" value="1"<?php echo ! $id || (int) ( $row['enabled'] ?? 1 ) === 1 ? ' checked' : ''; ?>>
					<label class="form-check-label" for="enabled">发布到前台</label>
				</div>
			</div>
		</div>
	</div>

	<div class="admin-card">
		<div class="admin-card__head">
			<div>
				<h3 class="admin-card__title">封面与附件</h3>
				<p class="admin-card__desc">封面支持 jpg/png/webp/gif（≤5MB）；附件支持 pdf/zip/rar/7z/doc/docx/xls/xlsx/ppt/pptx/txt/mp4/mov/webm（≤200MB）。</p>
			</div>
		</div>
		<div class="row g-3">
			<div class="col-md-6">
				<label class="form-label" for="cover">封面图</label>
				<input class="form-control" id="cover" name="cover" type="file" accept=".jpg,.jpeg,.png,.webp,.gif">
				<?php if ( '' !== $cover ) : ?>
					<div class="mt-2"><img src="<?php echo e( $cover ); ?>" alt="" style="max-width:240px;max-height:140px;border-radius:8px"></div>
					<div class="form-text">上传新封面会替换当前封面。</div>
				<?php endif; ?>
			</div>
			<div class="col-md-6">
				<label class="form-label" for="file">教程附件</label>
				<input class="form-control" id="file" name="file" type="file" accept=".pdf,.zip,.rar,.7z,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.mp4,.mov,.webm">
				<?php if ( ! empty( $row['file_path'] ) ) : ?>
					<div class="form-text">
						当前附件：<?php echo e( (string) ( $row['file_name'] ?? '' ) ); ?>
						（<?php echo e( \app\service\ContentService::sizeLabel( (int) ( $row['file_size'] ?? 0 ) ) ); ?>）
						· 上传新附件会替换
					</div>
				<?php endif; ?>
			</div>
		</div>
	</div>

	<div class="admin-card">
		<div class="admin-card__head">
			<div>
				<h3 class="admin-card__title">教程正文</h3>
				<p class="admin-card__desc">支持 HTML（标题、图片、代码块、表格等），会原样显示在教程详情页。</p>
			</div>
		</div>
		<textarea class="form-control" name="content" rows="18" placeholder="&lt;p&gt;教程内容…&lt;/p&gt;"><?php echo e( (string) ( $row['content'] ?? '' ) ); ?></textarea>
	</div>

	<div class="d-flex gap-2">
		<button class="btn btn-primary" type="submit">保存教程</button>
		<a class="btn btn-light" href="<?php echo fubi_url( 'admin/tutorials' ); ?>">取消</a>
	</div>
</form>
