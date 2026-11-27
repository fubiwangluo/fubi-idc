<?php
/**
 * 后台 · 网站标题设置。
 *
 * @var string $brand_name
 * @var string $brand_slogan
 * @var string $topbar_text
 * @var string $footer_text
 */
?>
<?php include __DIR__ . '/partials/site-settings-tabs.php'; ?>

<form method="post" action="<?php echo fubi_url( 'admin/settings/site' ); ?>">
	<?php echo admin_csrf_field(); ?>

	<div class="admin-card">
		<div class="admin-card__head">
			<div>
				<h3 class="admin-card__title">基础信息</h3>
				<p class="admin-card__desc">站点名称与标语会用在页头、页脚与浏览器标题。</p>
			</div>
		</div>
		<div class="row g-3">
			<div class="col-md-6">
				<label class="form-label" for="brand_name">网站名称</label>
				<input class="form-control" id="brand_name" name="brand_name" maxlength="60" value="<?php echo e( $brand_name ); ?>" placeholder="如 伏笔IDC">
			</div>
			<div class="col-md-6">
				<label class="form-label" for="brand_slogan">网站标语</label>
				<input class="form-control" id="brand_slogan" name="brand_slogan" maxlength="120" value="<?php echo e( $brand_slogan ); ?>" placeholder="如 全球云节点一站开通">
			</div>
			<div class="col-12">
				<label class="form-label" for="topbar_text">顶部公告文字</label>
				<input class="form-control" id="topbar_text" name="topbar_text" maxlength="200" value="<?php echo e( $topbar_text ); ?>" placeholder="显示在最上方横条，留空则不显示">
			</div>
			<div class="col-12">
				<label class="form-label" for="footer_text">页脚说明</label>
				<textarea class="form-control" id="footer_text" name="footer_text" rows="2" maxlength="300" placeholder="留空则使用标语"><?php echo e( $footer_text ); ?></textarea>
			</div>
		</div>
	</div>

	<button class="btn btn-primary" type="submit">保存</button>
</form>
