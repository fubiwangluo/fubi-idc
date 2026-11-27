<?php
/**
 * 后台 · 支付设置。
 *
 * @var array $settings
 * @var array $methods
 */
$epay   = $settings;
$alipay = $settings;
$tabs   = [
	'balance' => ['label' => '余额支付', 'enabled' => ! empty( $settings['balance_enabled'] )],
	'epay'    => ['label' => '易支付', 'enabled' => ! empty( $epay['epay_enabled'] )],
	'alipay'  => ['label' => '支付宝当面付', 'enabled' => ! empty( $alipay['alipay_enabled'] )],
];
$active = 'balance';
foreach ( $tabs as $key => $tab ) {
	if ( $tab['enabled'] ) {
		$active = $key;
		break;
	}
}
?>
<form method="post" action="<?php echo fubi_url( 'admin/settings/payment' ); ?>">
	<?php echo admin_csrf_field(); ?>

	<div class="d-flex align-items-start justify-content-between flex-wrap gap-2 mb-3">
		<ul class="nav nav-pills admin-provider-tabs" role="tablist" style="margin:0">
			<?php foreach ( $tabs as $key => $tab ) : ?>
				<li class="nav-item" role="presentation">
					<button class="nav-link<?php echo $key === $active ? ' active' : ''; ?>" type="button" role="tab" data-pay-tab="<?php echo e( $key ); ?>">
						<?php echo e( $tab['label'] ); ?>
						<span class="badge text-bg-<?php echo $tab['enabled'] ? 'success' : 'secondary'; ?>"><?php echo $tab['enabled'] ? '已启用' : '未启用'; ?></span>
					</button>
				</li>
			<?php endforeach; ?>
		</ul>
		<span class="badge text-bg-secondary">可用方式：<?php echo count( $methods ); ?> 种</span>
	</div>

	<div class="alert alert-light border small">
		支付接口的启用/停用已统一到 <a href="<?php echo fubi_url( 'admin/plugins/payment' ); ?>">系统设置 → 支付插件</a>；本页只维护余额支付开关和第三方接口凭证。
	</div>

	<div class="tab-content">
		<!-- 余额支付 -->
		<div class="tab-pane fade<?php echo 'balance' === $active ? ' show active' : ''; ?>" data-pay-pane="balance">
			<div class="admin-card mb-0">
				<div class="admin-card__head">
					<div>
						<h3 class="admin-card__title">余额支付</h3>
						<p class="admin-card__desc">用户账户余额直接扣款，不需要第三方接口。启用后客户可在账单页选择余额支付。</p>
					</div>
					<?php echo admin_switch( 'balance_enabled', 'balance_enabled', '启用', ! empty( $settings['balance_enabled'] ) ); ?>
				</div>
				<div class="alert alert-light border small mb-0">
					余额支付不产生第三方手续费；客户余额不足时无法完成支付，需要先充值或由后台调整余额。
				</div>
			</div>
		</div>

		<!-- 易支付 -->
		<div class="tab-pane fade<?php echo 'epay' === $active ? ' show active' : ''; ?>" data-pay-pane="epay">
			<div class="admin-card mb-0">
				<div class="admin-card__head">
					<div>
						<h3 class="admin-card__title">易支付</h3>
						<p class="admin-card__desc">通用聚合支付接口，支持支付宝、微信等通道，按易支付标准协议（MD5 签名）对接。</p>
					</div>
					<div class="d-flex align-items-center gap-2">
						<span class="badge text-bg-<?php echo ! empty( $epay['epay_enabled'] ) ? 'success' : 'secondary'; ?>"><?php echo ! empty( $epay['epay_enabled'] ) ? '已启用' : '未启用'; ?></span>
						<a class="btn btn-sm btn-light" href="<?php echo fubi_url( 'admin/plugins/payment' ); ?>">插件管理</a>
					</div>
				</div>

				<div class="row g-3">
					<div class="col-md-6">
						<label class="form-label" for="epay_api">接口地址</label>
						<input class="form-control" id="epay_api" name="epay_api" value="<?php echo e( $epay['epay_api'] ); ?>" placeholder="https://pay.example.com">
						<div class="form-text">填站点根地址，系统会自动拼接 <code>/submit.php</code>。</div>
					</div>
					<div class="col-md-3">
						<label class="form-label" for="epay_pid">商户 ID（pid）</label>
						<input class="form-control" id="epay_pid" name="epay_pid" value="<?php echo e( $epay['epay_pid'] ); ?>" placeholder="1001">
					</div>
					<div class="col-md-3">
						<label class="form-label" for="epay_key">商户密钥</label>
						<input class="form-control" id="epay_key" name="epay_key" type="password" autocomplete="new-password" placeholder="<?php echo ! empty( $epay['epay_key_set'] ) ? '已保存，留空不修改' : '接口密钥'; ?>">
					</div>
					<div class="col-md-4">
						<label class="form-label" for="epay_types">可用通道</label>
						<input class="form-control" id="epay_types" name="epay_types" value="<?php echo e( $epay['epay_types'] ); ?>" placeholder="alipay,wxpay">
						<div class="form-text">逗号分隔，可选 <code>alipay</code>、<code>wxpay</code>、<code>qqpay</code>、<code>usdt</code>。</div>
					</div>
					<div class="col-md-4">
						<label class="form-label" for="epay_usdt_type">USDT 通道编码</label>
						<input class="form-control" id="epay_usdt_type" name="epay_usdt_type" value="<?php echo e( $epay['epay_usdt_type'] ?? 'usdt' ); ?>" placeholder="usdt">
						<div class="form-text">易支付后台的 USDT 支付方式编码。</div>
					</div>
					<div class="col-md-4">
						<label class="form-label" for="epay_name">收银台显示名称</label>
						<input class="form-control" id="epay_name" name="epay_name" value="<?php echo e( $epay['epay_name'] ); ?>" placeholder="留空显示「易支付 · 支付宝」">
					</div>
					<div class="col-12">
						<div class="alert alert-light border small mb-2">
							微信、支付宝、QQ 钱包、USDT 四个独立通道在 <a href="<?php echo fubi_url( 'admin/plugins/payment' ); ?>">系统设置 → 支付插件</a> 中分别启用；它们共用上方的易支付商户信息。
						</div>
						<div class="pay-callback">
							<span>异步通知地址</span>
							<code><?php echo e( fubi_url( 'pay/notify/epay' ) ); ?></code>
						</div>
					</div>
				</div>
			</div>
		</div>

		<!-- 支付宝当面付 -->
		<div class="tab-pane fade<?php echo 'alipay' === $active ? ' show active' : ''; ?>" data-pay-pane="alipay">
			<div class="admin-card mb-0">
				<div class="admin-card__head">
					<div>
						<h3 class="admin-card__title">支付宝当面付</h3>
						<p class="admin-card__desc">用户扫码付款，使用应用私钥 RSA2 签名，回调使用支付宝公钥验签。</p>
					</div>
					<div class="d-flex align-items-center gap-2">
						<span class="badge text-bg-<?php echo ! empty( $alipay['alipay_enabled'] ) ? 'success' : 'secondary'; ?>"><?php echo ! empty( $alipay['alipay_enabled'] ) ? '已启用' : '未启用'; ?></span>
						<a class="btn btn-sm btn-light" href="<?php echo fubi_url( 'admin/plugins/payment' ); ?>">插件管理</a>
					</div>
				</div>

				<div class="row g-3">
					<div class="col-md-6">
						<label class="form-label" for="alipay_app_id">APPID</label>
						<input class="form-control" id="alipay_app_id" name="alipay_app_id" value="<?php echo e( $alipay['alipay_app_id'] ); ?>" placeholder="2021...">
					</div>
					<div class="col-md-6">
						<label class="form-label">异步通知地址</label>
						<input class="form-control" value="<?php echo e( fubi_url( 'pay/notify/alipay' ) ); ?>" readonly>
					</div>
					<div class="col-md-6">
						<label class="form-label" for="alipay_private_key">应用私钥</label>
						<textarea class="form-control" id="alipay_private_key" name="alipay_private_key" rows="4" style="font-family:ui-monospace,monospace;font-size:12px" placeholder="<?php echo ! empty( $alipay['alipay_private_set'] ) ? '已保存，留空不修改' : '可直接粘贴纯 base64，或带 BEGIN/END 的 PEM'; ?>"></textarea>
					</div>
					<div class="col-md-6">
						<label class="form-label" for="alipay_public_key">支付宝公钥</label>
						<textarea class="form-control" id="alipay_public_key" name="alipay_public_key" rows="4" style="font-family:ui-monospace,monospace;font-size:12px" placeholder="<?php echo ! empty( $alipay['alipay_public_set'] ) ? '已保存，留空不修改' : '可直接粘贴纯 base64，或带 BEGIN/END 的 PEM'; ?>"></textarea>
					</div>
					<div class="col-12">
						<div class="form-text">
							在支付宝开放平台创建「当面付」应用并签约后获取：应用私钥用「支付宝开放平台开发助手」生成（RSA2），支付宝公钥在应用详情页查看。
							注意填的是<b>支付宝公钥</b>，不是应用公钥。
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>

	<div class="admin-savebar">
		<div class="text-muted small">修改后点击保存，账单页会立即按启用状态展示支付方式。</div>
		<button class="btn btn-primary" type="submit">保存设置</button>
	</div>
</form>

<script>
(function () {
	var tabs = document.querySelectorAll('[data-pay-tab]');
	var panes = document.querySelectorAll('[data-pay-pane]');
	function show(key) {
		Array.prototype.forEach.call(tabs, function (tab) {
			tab.classList.toggle('active', tab.getAttribute('data-pay-tab') === key);
		});
		Array.prototype.forEach.call(panes, function (pane) {
			var on = pane.getAttribute('data-pay-pane') === key;
			pane.classList.toggle('show', on);
			pane.classList.toggle('active', on);
			pane.hidden = !on;
		});
	}
	Array.prototype.forEach.call(tabs, function (tab) {
		tab.addEventListener('click', function () { show(tab.getAttribute('data-pay-tab')); });
	});
	var first = document.querySelector('[data-pay-tab].active');
	if (first) { show(first.getAttribute('data-pay-tab')); }
})();
</script>
