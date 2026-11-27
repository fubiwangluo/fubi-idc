<?php
/**
 * 后台 · 实名认证设置（多厂商可切换）。
 *
 * @var array $settings
 */
$enabled    = ! empty( $settings['enabled'] );
$provider   = (string) ( $settings['provider'] ?? 'baidu' );

$bdSkSet    = ! empty( $settings['baidu']['sk_set'] );
$bdAk       = (string) ( $settings['baidu']['ak'] ?? '' );
$bdThreshold= (string) ( $settings['baidu']['threshold'] ?? '80' );
$bdMode     = (string) ( $settings['baidu']['mode'] ?? 'v4' );
$bdPlanId   = (string) ( $settings['baidu']['plan_id'] ?? '' );
$bdIdMode   = (string) ( $settings['baidu']['id_mode'] ?? 'assigned' );
$bdWillText = (string) ( $settings['baidu']['will_text'] ?? '' );
$bdWillAns  = (string) ( $settings['baidu']['will_answer'] ?? '' );

$ali        = (array) ( $settings['aliyun'] ?? array() );
$tx         = (array) ( $settings['tencent'] ?? array() );
$alipay     = (array) ( $settings['alipay'] ?? array() );
$aliAppId   = (string) ( $alipay['app_id'] ?? '' );
$aliPriSet  = ! empty( $alipay['private_key_set'] );
$aliPubKey  = (string) ( $alipay['public_key'] ?? '' );
$aliGateway = (string) ( $alipay['gateway'] ?? 'https://openapi.alipay.com/gateway.do' );
$aliBizCode = (string) ( $alipay['biz_code'] ?? 'SMART_FACE' );
$aliSign    = (string) ( $alipay['sign_type'] ?? 'RSA2' );

$providers = array(
	'baidu'   => array( 'name' => '百度智能云', 'desc' => '人脸实名认证 / 意愿核身', 'ready' => $bdSkSet && '' !== $bdAk ),
	'alipay'  => array( 'name' => '支付宝芝麻信用', 'desc' => '支付宝扫码身份认证', 'ready' => '' !== $aliAppId && $aliPriSet && '' !== $aliPubKey ),
	'aliyun'  => array( 'name' => '阿里云', 'desc' => '实人认证 CloudAuth', 'ready' => ! empty( $ali['sk_set'] ) ),
	'tencent' => array( 'name' => '腾讯云', 'desc' => '慧眼 FaceID', 'ready' => ! empty( $tx['skey_set'] ) ),
);
?>
<?php include __DIR__ . '/partials/auth-settings-tabs.php'; ?>

<form method="post" action="<?php echo fubi_url( 'admin/settings/realname' ); ?>">
	<?php echo admin_csrf_field(); ?>
	<input type="hidden" name="action" value="save">
	<input type="hidden" name="provider" id="provider" value="<?php echo e( $provider ); ?>">

	<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
		<ul class="nav nav-pills admin-provider-tabs" role="tablist" style="margin:0">
			<?php foreach ( $providers as $key => $p ) : ?>
				<li class="nav-item" role="presentation">
					<button class="nav-link<?php echo $key === $provider ? ' active' : ''; ?>" type="button" role="tab" data-provider-tab="<?php echo e( $key ); ?>">
						<?php echo e( $p['name'] ); ?>
						<span class="badge text-bg-<?php echo $p['ready'] ? 'success' : 'secondary'; ?>"><?php echo $p['ready'] ? '已配置' : '未配置'; ?></span>
					</button>
				</li>
			<?php endforeach; ?>
		</ul>
		<div class="d-flex align-items-center gap-2">
			<span class="text-muted small">自动核验总开关</span>
			<?php echo admin_switch( 'enabled', 'enabled', '启用', $enabled ); ?>
		</div>
	</div>

	<div class="tab-content">
		<!-- 百度智能云 -->
		<div class="tab-pane fade<?php echo 'baidu' === $provider ? ' show active' : ''; ?>" data-provider-pane="baidu">
			<div class="row g-3">
				<div class="col-lg-7">
					<div class="admin-card h-100 mb-0">
						<div class="admin-card__head">
							<div>
								<h3 class="admin-card__title">接口凭证</h3>
								<p class="admin-card__desc">百度控制台「人脸识别 → 应用列表」中的 API Key / Secret Key。</p>
							</div>
						</div>
						<div class="row g-3">
							<div class="col-md-6">
								<label class="form-label" for="ak">API Key</label>
								<input class="form-control" id="ak" name="ak" value="<?php echo e( $bdAk ); ?>" placeholder="百度应用的 API Key">
							</div>
							<div class="col-md-6">
								<label class="form-label" for="sk">Secret Key</label>
								<input class="form-control" id="sk" name="sk" type="password" autocomplete="new-password" placeholder="<?php echo $bdSkSet ? '已保存，留空不修改' : '百度应用的 Secret Key'; ?>">
							</div>
						</div>
					</div>
				</div>
				<div class="col-lg-5">
					<div class="admin-card h-100 mb-0">
						<div class="admin-card__head">
							<div>
								<h3 class="admin-card__title">核验参数</h3>
								<p class="admin-card__desc">选择核验方式与通过阈值。</p>
							</div>
						</div>
						<div class="row g-3">
							<div class="col-12">
								<label class="form-label" for="mode">核验方式</label>
								<select class="form-select" id="mode" name="mode">
									<option value="v4"<?php echo 'v4' === $bdMode ? ' selected' : ''; ?>>意愿核身（权威库）· V4</option>
									<option value="v3"<?php echo 'v3' === $bdMode ? ' selected' : ''; ?>>人脸实名认证 V3</option>
									<option value="h5"<?php echo 'h5' === $bdMode ? ' selected' : ''; ?>>意愿核身 H5（手机扫码）</option>
								</select>
							</div>
							<div class="col-12">
								<label class="form-label" for="threshold">通过阈值</label>
								<input class="form-control" id="threshold" name="threshold" type="number" step="0.01" min="50" max="100" value="<?php echo e( $bdThreshold ); ?>">
								<div class="form-text">官方推荐 80。</div>
							</div>
							<div class="col-12">
								<div class="alert alert-light border small mb-0">
									百度通道的启用/停用请在 <a href="<?php echo fubi_url( 'admin/plugins/realname' ); ?>">系统设置 → 接口插件 → 实名插件</a> 中操作。
								</div>
							</div>
						</div>
					</div>
				</div>

				<div class="col-12" id="h5-settings"<?php echo 'h5' === $bdMode ? '' : ' hidden'; ?>>
					<div class="admin-card mb-0">
						<div class="admin-card__head">
							<div>
								<h3 class="admin-card__title">H5 方案设置</h3>
								<p class="admin-card__desc">仅在核验方式选择 H5 时需要，需先在百度「方案管理」创建方案。</p>
							</div>
						</div>
						<div class="row g-3">
							<div class="col-md-3">
								<label class="form-label" for="plan_id">方案 ID</label>
								<input class="form-control" id="plan_id" name="plan_id" type="number" min="0" value="<?php echo e( $bdPlanId ); ?>" placeholder="方案管理里的 ID">
							</div>
							<div class="col-md-3">
								<label class="form-label" for="id_mode">身份信息录入</label>
								<select class="form-select" id="id_mode" name="id_mode">
									<option value="assigned"<?php echo 'assigned' === $bdIdMode ? ' selected' : ''; ?>>业务调用时传入</option>
									<option value="self"<?php echo 'self' === $bdIdMode ? ' selected' : ''; ?>>用户在 H5 填写</option>
								</select>
							</div>
							<div class="col-md-3">
								<label class="form-label" for="will_text">意愿核验问题</label>
								<input class="form-control" id="will_text" name="will_text" type="text" maxlength="150" value="<?php echo e( $bdWillText ); ?>" placeholder="留空不覆盖方案">
							</div>
							<div class="col-md-3">
								<label class="form-label" for="will_answer">预期回答</label>
								<input class="form-control" id="will_answer" name="will_answer" type="text" maxlength="10" value="<?php echo e( $bdWillAns ); ?>" placeholder="配合上方问题">
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>

		<!-- 支付宝芝麻信用 -->
		<div class="tab-pane fade<?php echo 'alipay' === $provider ? ' show active' : ''; ?>" data-provider-pane="alipay">
			<div class="row g-3">
				<div class="col-lg-7">
					<div class="admin-card h-100 mb-0">
						<div class="admin-card__head">
							<div>
								<h3 class="admin-card__title">支付宝开放平台凭证</h3>
								<p class="admin-card__desc">在支付宝开放平台创建应用并开通「身份认证」能力，填写 AppID、应用私钥和支付宝公钥。</p>
							</div>
						</div>
						<div class="row g-3">
							<div class="col-md-6">
								<label class="form-label" for="alipay_app_id">AppID</label>
								<input class="form-control" id="alipay_app_id" name="alipay_app_id" value="<?php echo e( $aliAppId ); ?>" placeholder="支付宝应用 AppID">
							</div>
							<div class="col-md-6">
								<label class="form-label" for="alipay_gateway">网关地址</label>
								<input class="form-control" id="alipay_gateway" name="alipay_gateway" value="<?php echo e( $aliGateway ); ?>" placeholder="https://openapi.alipay.com/gateway.do">
							</div>
							<div class="col-12">
								<label class="form-label" for="alipay_private_key">应用私钥</label>
								<textarea class="form-control font-monospace" id="alipay_private_key" name="alipay_private_key" rows="4" autocomplete="new-password" placeholder="<?php echo $aliPriSet ? '已保存，留空不修改' : '粘贴应用私钥（PKCS8 或 RSA 均可）'; ?>"></textarea>
							</div>
							<div class="col-12">
								<label class="form-label" for="alipay_public_key">支付宝公钥</label>
								<textarea class="form-control font-monospace" id="alipay_public_key" name="alipay_public_key" rows="4" placeholder="粘贴支付宝公钥"><?php echo e( $aliPubKey ); ?></textarea>
							</div>
						</div>
					</div>
				</div>
				<div class="col-lg-5">
					<div class="admin-card h-100 mb-0">
						<div class="admin-card__head">
							<div>
								<h3 class="admin-card__title">认证参数</h3>
								<p class="admin-card__desc">认证方式需与支付宝开放平台开通的能力一致。</p>
							</div>
						</div>
						<div class="row g-3">
							<div class="col-12">
								<label class="form-label" for="alipay_biz_code">认证方式</label>
								<select class="form-select" id="alipay_biz_code" name="alipay_biz_code">
									<option value="SMART_FACE"<?php echo 'SMART_FACE' === $aliBizCode ? ' selected' : ''; ?>>快捷认证（无需识别）</option>
									<option value="FACE"<?php echo 'FACE' === $aliBizCode ? ' selected' : ''; ?>>人脸识别</option>
									<option value="CERT_PHOTO"<?php echo 'CERT_PHOTO' === $aliBizCode ? ' selected' : ''; ?>>身份证识别</option>
									<option value="CERT_PHOTO_FACE"<?php echo 'CERT_PHOTO_FACE' === $aliBizCode ? ' selected' : ''; ?>>人脸 + 身份证</option>
								</select>
							</div>
							<div class="col-12">
								<label class="form-label" for="alipay_sign_type">签名类型</label>
								<select class="form-select" id="alipay_sign_type" name="alipay_sign_type">
									<option value="RSA2"<?php echo 'RSA2' === $aliSign ? ' selected' : ''; ?>>RSA2（推荐）</option>
									<option value="RSA"<?php echo 'RSA' === $aliSign ? ' selected' : ''; ?>>RSA</option>
								</select>
							</div>
							<div class="col-12">
								<div class="alert alert-light border small mb-0">
									用户提交姓名和身份证号后，系统生成支付宝扫码地址；用户在手机支付宝完成认证后，系统轮询认证结果并自动通过。企业实名暂不支持。
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>

		<!-- 阿里云 -->
		<div class="tab-pane fade<?php echo 'aliyun' === $provider ? ' show active' : ''; ?>" data-provider-pane="aliyun">
			<div class="admin-card mb-0">
				<div class="admin-card__head">
					<div>
						<h3 class="admin-card__title">阿里云 · 实人认证</h3>
						<p class="admin-card__desc">在「实人认证 CloudAuth」控制台开通后获取 AccessKey 与场景 ID。</p>
					</div>
				</div>
				<div class="row g-3">
					<div class="col-md-6">
						<label class="form-label" for="aliyun_ak">AccessKey ID</label>
						<input class="form-control" id="aliyun_ak" name="aliyun_ak" value="<?php echo e( (string) ( $ali['ak'] ?? '' ) ); ?>" placeholder="LTAI...">
					</div>
					<div class="col-md-6">
						<label class="form-label" for="aliyun_sk">AccessKey Secret</label>
						<input class="form-control" id="aliyun_sk" name="aliyun_sk" type="password" autocomplete="new-password" placeholder="<?php echo ! empty( $ali['sk_set'] ) ? '已保存，留空不修改' : 'AccessKey Secret'; ?>">
					</div>
					<div class="col-md-6">
						<label class="form-label" for="aliyun_scene">场景 ID</label>
						<input class="form-control" id="aliyun_scene" name="aliyun_scene" value="<?php echo e( (string) ( $ali['scene'] ?? '' ) ); ?>" placeholder="实人认证场景 ID">
					</div>
					<div class="col-md-6">
						<label class="form-label" for="aliyun_endpoint">接入点</label>
						<input class="form-control" id="aliyun_endpoint" name="aliyun_endpoint" value="<?php echo e( (string) ( $ali['endpoint'] ?? 'cloudauth.aliyuncs.com' ) ); ?>">
					</div>
				</div>
				<div class="alert alert-warning small mt-3 mb-0">
					阿里云适配尚未联调。填写凭证后仍需按你开通的具体接口（如 Id2MetaVerify / VerifyMaterial）对接；在此之前，选择阿里云时提交的实名资料会进入人工审核。
				</div>
			</div>
		</div>

		<!-- 腾讯云 -->
		<div class="tab-pane fade<?php echo 'tencent' === $provider ? ' show active' : ''; ?>" data-provider-pane="tencent">
			<div class="admin-card mb-0">
				<div class="admin-card__head">
					<div>
						<h3 class="admin-card__title">腾讯云 · 慧眼 FaceID</h3>
						<p class="admin-card__desc">在「慧眼 FaceID」控制台创建规则后获取 SecretId / SecretKey 与规则 ID。</p>
					</div>
				</div>
				<div class="row g-3">
					<div class="col-md-6">
						<label class="form-label" for="tencent_sid">SecretId</label>
						<input class="form-control" id="tencent_sid" name="tencent_sid" value="<?php echo e( (string) ( $tx['sid'] ?? '' ) ); ?>" placeholder="AKID...">
					</div>
					<div class="col-md-6">
						<label class="form-label" for="tencent_skey">SecretKey</label>
						<input class="form-control" id="tencent_skey" name="tencent_skey" type="password" autocomplete="new-password" placeholder="<?php echo ! empty( $tx['skey_set'] ) ? '已保存，留空不修改' : 'SecretKey'; ?>">
					</div>
					<div class="col-md-4">
						<label class="form-label" for="tencent_region">地域</label>
						<input class="form-control" id="tencent_region" name="tencent_region" value="<?php echo e( (string) ( $tx['region'] ?? 'ap-guangzhou' ) ); ?>">
					</div>
					<div class="col-md-4">
						<label class="form-label" for="tencent_rule">规则 ID</label>
						<input class="form-control" id="tencent_rule" name="tencent_rule" value="<?php echo e( (string) ( $tx['rule'] ?? '' ) ); ?>" placeholder="慧眼规则 ID">
					</div>
					<div class="col-md-4">
						<label class="form-label" for="tencent_endpoint">接入点</label>
						<input class="form-control" id="tencent_endpoint" name="tencent_endpoint" value="<?php echo e( (string) ( $tx['endpoint'] ?? 'faceid.tencentcloudapi.com' ) ); ?>">
					</div>
				</div>
				<div class="alert alert-warning small mt-3 mb-0">
					腾讯云适配尚未联调。填写凭证后仍需按你开通的具体规则对接；在此之前，选择腾讯云时提交的实名资料会进入人工审核。
				</div>
			</div>
		</div>
	</div>

	<div class="admin-savebar">
		<div class="text-muted small">保存后立即生效；测试接口支持百度智能云和支付宝密钥格式校验。</div>
		<div class="d-flex gap-2 flex-wrap">
			<button class="btn btn-outline-secondary" type="submit" name="action" value="test">保存并测试接口</button>
			<button class="btn btn-primary" type="submit" name="action" value="save">保存设置</button>
		</div>
	</div>
</form>

<script>
(function () {
	var provider = document.getElementById('provider');
	var tabs = document.querySelectorAll('[data-provider-tab]');
	var panes = document.querySelectorAll('[data-provider-pane]');

	function showProvider(key) {
		Array.prototype.forEach.call(tabs, function (tab) {
			tab.classList.toggle('active', tab.getAttribute('data-provider-tab') === key);
		});
		Array.prototype.forEach.call(panes, function (pane) {
			var on = pane.getAttribute('data-provider-pane') === key;
			pane.classList.toggle('show', on);
			pane.classList.toggle('active', on);
			pane.hidden = !on;
		});
		if (provider && provider.value !== key) {
			provider.value = key;
		}
	}

	Array.prototype.forEach.call(tabs, function (tab) {
		tab.addEventListener('click', function () {
			showProvider(tab.getAttribute('data-provider-tab'));
		});
	});
	if (provider) {
		provider.addEventListener('change', function () { showProvider(provider.value); });
		showProvider(provider.value);
	}

	var mode = document.getElementById('mode');
	var h5 = document.getElementById('h5-settings');
	if (mode && h5) {
		function syncMode() {
			var on = mode.value === 'h5';
			h5.hidden = !on;
			h5.style.display = on ? '' : 'none';
		}
		mode.addEventListener('change', syncMode);
		syncMode();
	}
})();
</script>
