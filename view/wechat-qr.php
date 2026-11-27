<?php
/**
 * 微信扫码登录（PC 端）。
 *
 * @var string $url
 * @var string $state
 * @var bool   $bind
 */
?>
<main class="container py-5">
	<div class="c-card p-4 p-lg-5 mx-auto" style="max-width:440px;text-align:center">
		<h1 class="h5 fw-bold mb-1"><i class="bi bi-wechat text-success me-1"></i>微信扫码登录</h1>
		<p class="text-muted small mb-4">请使用微信「扫一扫」扫描下方二维码，并在手机上确认授权。</p>

		<div id="wxqr" class="d-flex justify-content-center align-items-center" style="min-height:220px"></div>
		<p class="mt-3 mb-2 small" id="wxstatus">等待扫码…</p>

		<div class="d-flex flex-column gap-2 mt-3">
			<a class="btn btn-outline-success btn-sm" href="<?php echo e( $url ); ?>">在微信中打开</a>
			<a class="btn btn-light btn-sm" href="<?php echo fubi_url( 'login' ); ?>">返回登录</a>
		</div>
	</div>
</main>

<script src="<?php echo fubi_url( 'assets/vendor/qrcode/qrcode.min.js' ); ?>"></script>
<script>
window.addEventListener('DOMContentLoaded', function () {
	var url   = <?php echo json_encode( $url, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
	var state = <?php echo json_encode( $state ); ?>;
	var box   = document.getElementById('wxqr');
	var tip   = document.getElementById('wxstatus');

	if (window.QRCode) {
		new QRCode(box, { text: url, width: 220, height: 220, correctLevel: QRCode.CorrectLevel.M });
	} else {
		tip.textContent = '二维码组件加载失败，请点「在微信中打开」。';
	}

	var timer = window.setInterval(function () {
		fetch(<?php echo json_encode( fubi_url( 'auth/wechat/status' ) ); ?> + '?state=' + encodeURIComponent(state), {
			credentials: 'same-origin',
			headers: { 'Accept': 'application/json' }
		}).then(function (r) { return r.json(); }).then(function (res) {
			if (!res) { return; }
			if (res.status === 'ok') {
				window.clearInterval(timer);
				tip.textContent = '授权成功，正在登录…';
				window.location.href = res.redirect;
				return;
			}
			if (res.status === 'error') {
				window.clearInterval(timer);
				tip.className = 'mt-3 mb-2 small text-danger';
				tip.textContent = res.message || '授权失败，请重试。';
				return;
			}
			tip.textContent = '已扫码，请在手机上确认…';
		}).catch(function () {});
	}, 2000);
});
</script>
