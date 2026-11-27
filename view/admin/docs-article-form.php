<?php
/**
 * 后台 · 文档中心文章新增/编辑。
 *
 * @var string $type
 * @var string $type_label
 * @var array  $article
 * @var string $published
 * @var string $error
 * @var string $base
 * @var string $form_action
 */
$a = $article ?: [];
$cover = trim( (string) ( $a['cover'] ?? '' ) );
$coverUrl = '' !== $cover
	? ( preg_match( '#^https?://#i', $cover ) ? $cover : fubi_url( ltrim( $cover, '/' ) ) )
	: asset( 'images/sky/news-1.jpg' );
?>
<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
	<div>
		<a class="text-muted small" href="<?php echo fubi_url( $base ); ?>"><i class="bi bi-arrow-left"></i> 返回<?php echo e( $type_label ); ?>列表</a>
		<h2 class="h5 mt-2 mb-1"><?php echo empty( $a['id'] ) ? '新增' : '编辑'; ?><?php echo e( $type_label ); ?></h2>
		<p class="text-muted small mb-0">保存后会显示在首页「<?php echo 'news' === $type ? '新闻资讯' : '网站公告'; ?>」栏目。</p>
	</div>
	<?php if ( ! empty( $a['id'] ) ) : ?>
		<a class="btn btn-sm btn-light" href="<?php echo fubi_url( 'news/' . (int) $a['id'] ); ?>" target="_blank" rel="noopener">查看前台</a>
	<?php endif; ?>
</div>

<?php if ( '' !== $error ) : ?><div class="alert alert-danger py-2"><?php echo e( $error ); ?></div><?php endif; ?>

<form method="post" action="<?php echo e( $form_action ); ?>" enctype="multipart/form-data">
	<?php echo admin_csrf_field(); ?>

	<div class="row g-3">
		<div class="col-lg-8">
			<div class="admin-card">
				<div class="admin-card__head"><h3 class="admin-card__title">内容</h3></div>
				<div class="mb-3">
					<label class="form-label" for="title">标题</label>
					<input class="form-control" id="title" name="title" maxlength="255" value="<?php echo e( $a['title'] ?? '' ); ?>" required>
				</div>
				<div class="mb-3">
					<label class="form-label" for="excerpt">摘要</label>
					<textarea class="form-control" id="excerpt" name="excerpt" rows="2" maxlength="500" placeholder="留空自动截取正文"><?php echo e( $a['excerpt'] ?? '' ); ?></textarea>
				</div>
				<div class="mb-3">
					<label class="form-label" for="content">正文</label>
					<textarea class="form-control" id="content" name="content" rows="12" placeholder="支持纯文本，前台会保留换行"><?php echo e( $a['content'] ?? '' ); ?></textarea>
				</div>
				<div class="row g-3">
					<div class="col-md-6">
						<label class="form-label" for="published_at">发布时间</label>
						<input class="form-control" id="published_at" name="published_at" type="datetime-local" value="<?php echo e( $published ); ?>">
					</div>
					<div class="col-md-6 d-flex align-items-end">
						<?php echo admin_switch( 'is_top', 'is_top', '置顶显示', (int) ( $a['is_top'] ?? 0 ) === 1, '1', 'mb-2' ); ?>
					</div>
				</div>
			</div>
		</div>

		<div class="col-lg-4">
			<div class="admin-card">
				<div class="admin-card__head"><h3 class="admin-card__title">封面（可选）</h3></div>
				<img src="<?php echo e( $coverUrl ); ?>" alt="" style="width:100%;aspect-ratio:16/8;object-fit:cover;border-radius:8px;border:1px solid #e5e6eb">
				<div class="mt-3">
					<label class="form-label" for="cover_file">上传封面</label>
					<input class="form-control" id="cover_file" name="cover_file" type="file" accept="image/jpeg,image/png,image/webp,image/gif">
					<div class="form-text">JPG / PNG / WebP / GIF，不超过 5MB。</div>
				</div>
				<div class="mt-3">
					<label class="form-label" for="cover">或填写图片地址</label>
					<input class="form-control" id="cover" name="cover" value="<?php echo e( $cover ); ?>" placeholder="uploads/news/xxx.jpg 或 https://...">
				</div>
				<button class="btn btn-primary w-100 mt-4" type="submit">保存<?php echo e( $type_label ); ?></button>
			</div>
		</div>
	</div>
</form>
