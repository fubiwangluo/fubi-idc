<?php
/**
 * 支付宝当面付 · 扫码页（账单 / 充值通用）。
 *
 * @var string $title
 * @var string $number
 * @var float  $amount
 * @var string $qr
 * @var string $poll_url
 * @var string $back_url
 * @var string $back_text
 */
?>
<div class="ac-card pay-qr">
	<div class="pay-qr__head">
		<h2 class="ac-card__title"><?php echo e( $title ?: '支付宝扫码支付' ); ?></h2>
		<p class="ac-card__desc"><?php echo e( $number ); ?> · 应付 ¥<?php echo e( money( (float) $amount ) ); ?></p>
	</div>

	<div class="pay-qr__body">
		<div class="pay-qr__code" id="payQr"></div>
		<div class="pay-qr__side">
			<p class="pay-qr__tip">请打开支付宝「扫一扫」完成付款</p>
			<p class="pay-qr__state" id="payState">等待支付…</p>
			<p class="pay-qr__hint">付款后本页会自动跳转，请勿关闭。</p>
			<a class="ac-btn ac-btn--sm" href="<?php echo e( $back_url ); ?>"><?php echo e( $back_text ?: '返回' ); ?></a>
		</div>
	</div>
</div>

<script src="<?php echo asset_v( 'vendor/qrcode/qrcode.min.js' ); ?>"></script>
<script>
(function () {
	var text = <?php echo json_encode( $qr, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
	var box = document.getElementById('payQr');
	var state = document.getElementById('payState');
	if (window.QRCode && box) {
		new QRCode(box, { text: text, width: 200, height: 200, correctLevel: QRCode.CorrectLevel.M });
	}

	var timer = setInterval(function () {
		fetch(<?php echo json_encode( $poll_url ); ?>, {
			credentials: 'same-origin',
			headers: { 'Accept': 'application/json' }
		}).then(function (r) { return r.json(); }).then(function (res) {
			if (res && res.paid) {
				clearInterval(timer);
				state.textContent = '支付成功，正在跳转…';
				state.classList.add('is-ok');
				window.location.href = <?php echo json_encode( $back_url ); ?>;
			}
		}).catch(function () {});
	}, 3000);
})();
</script>
