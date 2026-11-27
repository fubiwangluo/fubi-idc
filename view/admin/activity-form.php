<?php
/**
 * 后台活动新增 / 编辑。
 *
 * @var array|null $activity
 * @var array      $statuses
 * @var string     $error
 * @var string     $form_action
 */
$a = $activity ?: array();
$published = ! empty( $a['published_at'] ) ? date( 'Y-m-d\TH:i', strtotime( (string) $a['published_at'] ) ) : date( 'Y-m-d\TH:i' );
$coverUrl  = ! empty( $a['cover_url'] ) ? $a['cover_url'] : asset( 'images/sky/news-1.jpg' );
?>
<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
	<div>
		<a class="text-muted small" href="<?php echo fubi_url( 'admin/activities' ); ?>"><i class="bi bi-arrow-left"></i> 返回活动列表</a>
		<h2 class="h5 mt-2 mb-1"><?php echo empty( $a['id'] ) ? '新增活动' : '编辑活动'; ?></h2>
		<p class="text-muted small mb-0">封面建议 16:8,前台会以 170px 高度裁切展示。</p>
	</div>
	<?php if ( ! empty( $a['id'] ) ) : ?>
		<a class="btn btn-sm btn-light" href="<?php echo fubi_url( 'activity/' . (int) $a['id'] ); ?>" target="_blank" rel="noopener">查看前台</a>
	<?php endif; ?>
</div>

<?php if ( $error ) : ?><div class="alert alert-danger py-2"><?php echo e( $error ); ?></div><?php endif; ?>

<form method="post" action="<?php echo e( $form_action ); ?>" enctype="multipart/form-data">
	<?php echo admin_csrf_field(); ?>

	<div class="row g-3">
		<div class="col-lg-8">
			<div class="admin-card">
				<div class="admin-card__head"><h3 class="admin-card__title">活动内容</h3></div>
				<div class="mb-3">
					<label class="form-label" for="title">活动标题</label>
					<input class="form-control" id="title" name="title" type="text" maxlength="255" value="<?php echo e( $a['title'] ?? '' ); ?>" required>
				</div>
				<div class="mb-3">
					<label class="form-label" for="excerpt">活动摘要</label>
					<textarea class="form-control" id="excerpt" name="excerpt" rows="2" maxlength="500" placeholder="展示在活动卡片上,留空自动截取正文"><?php echo e( $a['excerpt'] ?? '' ); ?></textarea>
				</div>
				<div class="mb-3">
					<label class="form-label" for="content">活动详情</label>
					<textarea class="form-control" id="content" name="content" rows="10" placeholder="支持纯文本,前台会保留换行"><?php echo e( $a['content'] ?? '' ); ?></textarea>
				</div>
				<div class="row g-3">
					<div class="col-md-4">
						<label class="form-label" for="activity_status">活动状态</label>
						<select class="form-select" id="activity_status" name="activity_status">
							<?php foreach ( $statuses as $key => $label ) : ?>
								<option value="<?php echo e( $key ); ?>"<?php echo ( $a['activity_status'] ?? 'ongoing' ) === $key ? ' selected' : ''; ?>><?php echo e( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="col-md-4">
						<label class="form-label" for="activity_badge">角标</label>
						<input class="form-control" id="activity_badge" name="activity_badge" type="text" maxlength="40" value="<?php echo e( $a['activity_badge'] ?? '' ); ?>" placeholder="热门 / 特价 / 预告">
					</div>
					<div class="col-md-4">
						<label class="form-label" for="published_at">发布时间</label>
						<input class="form-control" id="published_at" name="published_at" type="datetime-local" value="<?php echo e( $published ); ?>">
					</div>
				</div>
				<div class="mt-3">
					<label class="form-label" for="activity_time">活动时间文案</label>
					<input class="form-control" id="activity_time" name="activity_time" type="text" maxlength="100" value="<?php echo e( $a['activity_time'] ?? '' ); ?>" placeholder="2026-01-01 ~ 2026-12-31 或 长期有效">
				</div>
				<div class="row g-3 mt-1">
					<div class="col-md-6">
						<label class="form-label" for="activity_starts_at">开始时间（倒计时用）</label>
						<input class="form-control" id="activity_starts_at" name="activity_starts_at" type="datetime-local" value="<?php echo e( ! empty( $a['activity_starts_at'] ) ? date( 'Y-m-d\TH:i', strtotime( (string) $a['activity_starts_at'] ) ) : '' ); ?>">
					</div>
					<div class="col-md-6">
						<label class="form-label" for="activity_ends_at">结束时间（倒计时用）</label>
						<input class="form-control" id="activity_ends_at" name="activity_ends_at" type="datetime-local" value="<?php echo e( ! empty( $a['activity_ends_at'] ) ? date( 'Y-m-d\TH:i', strtotime( (string) $a['activity_ends_at'] ) ) : '' ); ?>">
						<div class="form-text">填写后前台活动卡片会显示倒计时。</div>
					</div>
				</div>
			</div>
		</div>

		<div class="col-lg-4">
			<div class="admin-card">
				<div class="admin-card__head"><h3 class="admin-card__title">活动封面</h3></div>
				<img src="<?php echo e( $coverUrl ); ?>" alt="" style="width:100%;aspect-ratio:16/8;object-fit:cover;border-radius:8px;border:1px solid #e5e6eb">
				<div class="mt-3">
					<label class="form-label" for="cover_file">上传新封面</label>
					<input class="form-control" id="cover_file" name="cover_file" type="file" accept="image/jpeg,image/png,image/webp,image/gif">
					<div class="form-text">JPG / PNG / WebP / GIF,不超过 5MB。留空则保留当前封面。</div>
				</div>
				<div class="mt-3">
					<label class="form-label" for="cover">或填写图片地址</label>
					<input class="form-control" id="cover" name="cover" type="text" value="<?php echo e( $a['cover'] ?? '' ); ?>" placeholder="assets/images/sky/hero-1.jpg 或 https://...">
				</div>
				<button class="btn btn-primary w-100 mt-4" type="submit">保存活动</button>
			</div>
		</div>
	</div>
</form>
