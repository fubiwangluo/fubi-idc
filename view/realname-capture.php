<?php
/**
 * 手机端人脸照片采集页（扫码打开，凭一次性 token 授权）。
 *
 * @var string $token
 * @var string $state  form | done | expired
 * @var string $error
 */
$brand = '伏笔IDC';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<title>人脸照片采集 · <?php echo e( $brand ); ?></title>
	<style>
		*{box-sizing:border-box}
		body{margin:0;padding:24px 18px 40px;background:#F7F8FA;color:#1D2129;font:15px/1.6 -apple-system,BlinkMacSystemFont,"Segoe UI","PingFang SC","Hiragino Sans GB","Microsoft YaHei",sans-serif}
		.wrap{max-width:440px;margin:0 auto}
		.brand{display:flex;align-items:center;gap:8px;margin-bottom:20px;font-size:14px;color:#4E5969}
		.brand i{width:8px;height:8px;border-radius:50%;background:#1D2129;display:inline-block}
		.card{background:#fff;border:1px solid #E5E6EB;border-radius:10px;padding:22px 20px}
		h1{margin:0 0 6px;font-size:19px;font-weight:600}
		.desc{margin:0 0 20px;color:#86909C;font-size:13px}
		.tips{margin:0 0 20px;padding:0;list-style:none;font-size:13px;color:#4E5969}
		.tips li{position:relative;padding-left:16px;margin-bottom:6px}
		.tips li::before{content:"";position:absolute;left:0;top:8px;width:5px;height:5px;border-radius:50%;background:#C9CDD4}
		.shot{display:block;width:100%;padding:13px;border:1px solid #1D2129;border-radius:8px;background:#1D2129;color:#fff;font-size:15px;text-align:center;cursor:pointer}
		.shot:active{opacity:.85}
		.preview{margin:0 0 16px;border:1px solid #E5E6EB;border-radius:8px;overflow:hidden;background:#F2F3F5}
		.preview img{display:block;width:100%;height:auto}
		.ok{display:flex;align-items:flex-start;gap:10px;font-size:14px}
		.ok svg{flex:0 0 auto;margin-top:2px}
		.err{margin:0 0 16px;padding:10px 12px;border-radius:8px;background:#FFF1F0;color:#CB2634;font-size:13px}
		.hint{margin:16px 0 0;font-size:12px;color:#86909C;text-align:center}
		input[type=file]{display:none}
	</style>
</head>
<body>
<div class="wrap">
	<div class="brand"><i></i><?php echo e( $brand ); ?></div>

	<div class="card">
		<?php if ( 'expired' === $state ) : ?>
			<h1>链接已失效</h1>
			<p class="desc">这个二维码已过期或已被使用。</p>
			<p class="tips"><li>请回到电脑上的实名认证页面，刷新后重新扫码。</li></p>
		<?php elseif ( 'done' === $state ) : ?>
			<div class="ok">
				<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><circle cx="12" cy="12" r="10" fill="none" stroke="#00A870" stroke-width="1.6"/><path d="m7.6 12.3 3 3 5.8-6" fill="none" stroke="#00A870" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg>
				<div>
					<h1 style="margin-bottom:4px">照片已上传</h1>
					<p class="desc" style="margin:0">请回到电脑上继续填写并提交实名资料，本页可以关闭。</p>
				</div>
			</div>
		<?php else : ?>
			<h1>拍摄人脸照片</h1>
			<p class="desc">用于与你的姓名、证件号做实名核验。</p>

			<?php if ( '' !== $error ) : ?><div class="err"><?php echo e( $error ); ?></div><?php endif; ?>

			<ul class="tips">
				<li>在光线充足的地方，正对镜头</li>
				<li>不要戴帽子、口罩、墨镜</li>
				<li>不要翻拍照片或屏幕</li>
			</ul>

			<form method="post" action="<?php echo e( fubi_url( 'realname/face/' . $token ) ); ?>" enctype="multipart/form-data" id="face-form">
				<label class="shot" for="face_photo">打开相机拍摄</label>
				<input id="face_photo" name="face_photo" type="file" accept="image/*" capture="user" required>
			</form>

			<p class="hint">照片仅用于本次实名核验，不会公开。</p>
		<?php endif; ?>
	</div>
</div>

<?php if ( 'form' === $state ) : ?>
<script>
(function () {
	var input = document.getElementById('face_photo');
	var form = document.getElementById('face-form');
	var label = document.querySelector('.shot');
	if (!input || !form) return;
	input.addEventListener('change', function () {
		if (!input.files || !input.files.length) return;
		label.textContent = '正在上传…';
		form.submit();
	});
})();
</script>
<?php endif; ?>
</body>
</html>
