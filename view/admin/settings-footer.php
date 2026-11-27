<?php
/**
 * 后台 · 页脚设置。
 *
 * @var string $icp
 * @var string $gongan
 * @var string $gongan_url
 * @var string $copyright
 * @var string $contact_text
 * @var string $contact_phone
 * @var string $contact_email
 * @var string $qq_group
 * @var string $wechat_name
 * @var string $wechat_qr
 * @var string $miniapp_name
 * @var string $miniapp_qr
 */
$qr = static function ( string $path ) : string {
	$path = trim( $path );
	if ( '' === $path ) {
		return '';
	}
	return preg_match( '#^https?://#i', $path ) ? $path : fubi_url( ltrim( $path, '/' ) );
};
?>
<?php include __DIR__ . '/partials/site-settings-tabs.php'; ?>

<div class="alert alert-light border py-2 small">
	未填写的备案号、公安备案和版权会显示系统默认值；二维码未上传时前台显示占位图，不会留空。
</div>

<style>
.footer-qr-box { border: 1px solid #E5E6EB; border-radius: 8px; padding: 16px; height: 100%; }
.footer-qr-preview {
	display: flex; align-items: center; justify-content: center;
	width: 104px; height: 104px; margin-top: 8px;
	border: 1px dashed #C9CDD4; border-radius: 8px;
	background: #FAFAFA; color: #86909C; font-size: 30px;
}
.footer-qr-preview img { width: 100%; height: 100%; object-fit: contain; border-radius: 6px; background: #fff; padding: 4px; }
.footer-qr-preview span { font-size: 12px; }
</style>

<form method="post" action="<?php echo fubi_url( 'admin/settings/footer' ); ?>" enctype="multipart/form-data">
	<?php echo admin_csrf_field(); ?>

		<div class="admin-card">
			<div class="admin-card__head">
				<div>
					<h3 class="admin-card__title">备案信息</h3>
					<p class="admin-card__desc">留空则不在页脚显示对应条目。</p>
				</div>
			</div>
		<div class="row g-3">
			<div class="col-md-6">
				<label class="form-label" for="icp">ICP 备案号</label>
				<input class="form-control" id="icp" name="icp" maxlength="100" value="<?php echo e( $icp ); ?>" placeholder="如 粤ICP备2026000000号-1">
				<div class="form-text">显示为链接，指向 beian.miit.gov.cn。</div>
			</div>
			<div class="col-md-6">
				<label class="form-label" for="gongan">公安备案号</label>
				<input class="form-control" id="gongan" name="gongan" maxlength="100" value="<?php echo e( $gongan ); ?>" placeholder="如 粤公网安备 44030002000000号">
			</div>
			<div class="col-12">
				<label class="form-label" for="gongan_url">公安备案链接</label>
				<input class="form-control" id="gongan_url" name="gongan_url" maxlength="255" value="<?php echo e( $gongan_url ); ?>" placeholder="可选，如 https://beian.mps.gov.cn/#/query/webSearch?code=...">
				<div class="form-text">填写后公安备案号会变成可点击链接；留空则只显示文字。</div>
			</div>
		</div>
	</div>

	<div class="admin-card">
		<div class="admin-card__head">
			<div>
				<h3 class="admin-card__title">版权与联系方式</h3>
				<p class="admin-card__desc">版权信息留空时使用「© 年份 站点名称」。</p>
			</div>
		</div>
		<div class="row g-3">
			<div class="col-12">
				<label class="form-label" for="copyright">版权信息</label>
				<input class="form-control" id="copyright" name="copyright" maxlength="200" value="<?php echo e( $copyright ); ?>" placeholder="如 © 2026 伏笔IDC 版权所有">
			</div>
			<div class="col-12">
				<label class="form-label" for="contact_text">联系我们</label>
				<textarea class="form-control" id="contact_text" name="contact_text" rows="3" maxlength="500" placeholder="每行一条，如：&#10;售前咨询：400-000-0000&#10;售后支持：support@example.com"><?php echo e( $contact_text ); ?></textarea>
				<div class="form-text">显示在页脚「关于我们」栏目，每行一条。</div>
			</div>
			<div class="col-md-4">
				<label class="form-label" for="contact_phone">联系电话</label>
				<input class="form-control" id="contact_phone" name="contact_phone" maxlength="60" value="<?php echo e( $contact_phone ); ?>" placeholder="如 400-000-0000">
			</div>
			<div class="col-md-4">
				<label class="form-label" for="contact_email">联系邮箱</label>
				<input class="form-control" id="contact_email" name="contact_email" maxlength="120" value="<?php echo e( $contact_email ); ?>" placeholder="如 support@example.com">
			</div>
			<div class="col-md-4">
				<label class="form-label" for="qq_group">QQ 群</label>
				<input class="form-control" id="qq_group" name="qq_group" maxlength="60" value="<?php echo e( $qq_group ); ?>" placeholder="可选">
			</div>
		</div>
	</div>

	<div class="admin-card">
		<div class="admin-card__head">
			<div>
				<h3 class="admin-card__title">公众号 / 小程序</h3>
				<p class="admin-card__desc">上传二维码后会显示在页脚站点简介下方，最多 5MB，支持 JPG / PNG / WebP / GIF。</p>
			</div>
		</div>
		<div class="row g-4">
			<div class="col-md-6">
				<div class="footer-qr-box">
					<label class="form-label" for="wechat_name">公众号名称</label>
					<input class="form-control" id="wechat_name" name="wechat_name" maxlength="60" value="<?php echo e( $wechat_name ); ?>" placeholder="如 伏笔IDC 公众号">
					<label class="form-label mt-3" for="wechat_qr_file">公众号二维码</label>
					<input class="form-control" id="wechat_qr_file" name="wechat_qr_file" type="file" accept="image/jpeg,image/png,image/webp,image/gif">
					<input class="form-control mt-2" name="wechat_qr" value="<?php echo e( $wechat_qr ); ?>" placeholder="或填写图片地址 uploads/footer/xxx.png">
					<div class="footer-qr-preview">
						<?php if ( '' !== $wechat_qr ) : ?>
							<img src="<?php echo e( $qr( $wechat_qr ) ); ?>" alt="公众号二维码">
						<?php else : ?>
							<i class="bi bi-qr-code"></i><span>待上传</span>
						<?php endif; ?>
					</div>
					<div class="form-text">未上传时前台显示占位图。</div>
				</div>
			</div>
			<div class="col-md-6">
				<div class="footer-qr-box">
					<label class="form-label" for="miniapp_name">小程序名称</label>
					<input class="form-control" id="miniapp_name" name="miniapp_name" maxlength="60" value="<?php echo e( $miniapp_name ); ?>" placeholder="如 伏笔IDC 小程序">
					<label class="form-label mt-3" for="miniapp_qr_file">小程序二维码</label>
					<input class="form-control" id="miniapp_qr_file" name="miniapp_qr_file" type="file" accept="image/jpeg,image/png,image/webp,image/gif">
					<input class="form-control mt-2" name="miniapp_qr" value="<?php echo e( $miniapp_qr ); ?>" placeholder="或填写图片地址 uploads/footer/xxx.png">
					<div class="footer-qr-preview">
						<?php if ( '' !== $miniapp_qr ) : ?>
							<img src="<?php echo e( $qr( $miniapp_qr ) ); ?>" alt="小程序二维码">
						<?php else : ?>
							<i class="bi bi-qr-code"></i><span>待上传</span>
						<?php endif; ?>
					</div>
					<div class="form-text">未上传时前台显示占位图。</div>
				</div>
			</div>
		</div>
	</div>

	<button class="btn btn-primary" type="submit">保存页脚设置</button>
</form>
