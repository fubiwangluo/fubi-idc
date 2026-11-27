<?php
/**
 * 后台短信与手机号登录设置。
 *
 * @var array $settings
 * @var bool  $configured
 */
$v = static function ( $key, $default = '' ) use ( $settings ) {
	return isset( $settings[ $key ] ) ? (string) $settings[ $key ] : (string) $default;
};
$enabled     = '1' === $v( 'sms_enabled', '0' );
$debug       = '1' === $v( 'sms_debug', '1' );
$provider    = $v( 'sms_provider', 'debug' );
$skSet       = ! empty( $settings['sms_sk_set'] );
$param       = $v( 'sms_template_param', '{"code":"{code}"}' );
$notifyTpl   = $v( 'sms_notify_template', '【{sign}】{content}' );
$notifyCode  = $v( 'sms_notify_template_code' );
?>
<?php include __DIR__ . '/partials/auth-settings-tabs.php'; ?>

<?php if ( $debug ) : ?>
	<div class="alert alert-warning py-2 small">调试模式已开启：验证码不会真实发送，只写入 <code>storage/sms-debug.log</code>。正式上线前请关闭。</div>
<?php endif; ?>

<form method="post" action="<?php echo fubi_url( 'admin/settings/sms' ); ?>">
	<?php echo admin_csrf_field(); ?>
	<input type="hidden" name="action" value="save">

	<div class="admin-card">
		<div class="admin-card__head">
			<div>
				<h3 class="admin-card__title">短信通道</h3>
				<p class="admin-card__desc">用于手机号注册、手机号登录和绑定手机号验证码。SecretKey 使用 AES-256-GCM 加密后存储。</p>
			</div>
			<div class="d-flex gap-2">
				<span class="badge text-bg-<?php echo $enabled ? 'success' : 'secondary'; ?>"><?php echo $enabled ? '已启用' : '未启用'; ?></span>
				<span class="badge text-bg-<?php echo $configured ? 'success' : 'warning'; ?>"><?php echo $configured ? '通道已配置' : '通道未配置完整'; ?></span>
			</div>
		</div>

		<div class="row g-3">
			<div class="col-md-4">
				<label class="form-label">启用短信服务</label>
				<div class="form-check form-switch">
					<input class="form-check-input" type="checkbox" role="switch" name="sms_enabled" value="1" id="sms_enabled" <?php echo $enabled ? 'checked' : ''; ?>>
					<label class="form-check-label small" for="sms_enabled">开启后才能发送短信验证码</label>
				</div>
			</div>
			<div class="col-md-4">
				<label class="form-label" for="sms_provider">短信通道</label>
				<select class="form-select" id="sms_provider" name="sms_provider">
					<option value="aliyun"<?php echo 'aliyun' === $provider ? ' selected' : ''; ?>>阿里云短信</option>
					<option value="chuanglan"<?php echo 'chuanglan' === $provider ? ' selected' : ''; ?>>创蓝云智（253）</option>
					<option value="http"<?php echo 'http' === $provider ? ' selected' : ''; ?>>自定义 HTTP 网关</option>
					<option value="debug"<?php echo 'debug' === $provider ? ' selected' : ''; ?>>调试（不真实发送）</option>
				</select>
			</div>
			<div class="col-md-4">
				<label class="form-label">调试模式</label>
				<div class="form-check form-switch">
					<input class="form-check-input" type="checkbox" role="switch" name="sms_debug" value="1" id="sms_debug" <?php echo $debug ? 'checked' : ''; ?>>
					<label class="form-check-label small" for="sms_debug">验证码只写日志</label>
				</div>
			</div>

			<div class="col-md-6" data-sms-for="aliyun">
				<label class="form-label" for="sms_ak">AccessKey ID</label>
				<input class="form-control" id="sms_ak" name="sms_ak" value="<?php echo e( $v( 'sms_ak' ) ); ?>" placeholder="阿里云 AccessKey ID">
			</div>
			<div class="col-md-6" data-sms-for="aliyun">
				<label class="form-label" for="sms_sk">AccessKey Secret</label>
				<input class="form-control" id="sms_sk" name="sms_sk" type="password" autocomplete="new-password" placeholder="<?php echo $skSet ? '已保存，留空不修改' : '阿里云 AccessKey Secret'; ?>">
			</div>
			<div class="col-md-4" data-sms-for="aliyun,chuanglan">
				<label class="form-label" for="sms_sign">短信签名</label>
				<input class="form-control" id="sms_sign" name="sms_sign" value="<?php echo e( $v( 'sms_sign' ) ); ?>" placeholder="例如：伏笔IDC">
			</div>
			<div class="col-md-4" data-sms-for="aliyun">
				<label class="form-label" for="sms_template_code">模板 Code</label>
				<input class="form-control" id="sms_template_code" name="sms_template_code" value="<?php echo e( $v( 'sms_template_code' ) ); ?>" placeholder="SMS_123456789">
			</div>
			<div class="col-md-4" data-sms-for="aliyun">
				<label class="form-label" for="sms_template_param">模板参数（JSON）</label>
				<input class="form-control" id="sms_template_param" name="sms_template_param" value="<?php echo e( $param ); ?>" placeholder='{"code":"{code}"}'>
				<div class="form-text"><code>{code}</code> 会被替换为验证码。</div>
			</div>

			<div class="col-md-6" data-sms-for="http">
				<label class="form-label" for="sms_http_url">HTTP 网关地址</label>
				<input class="form-control" id="sms_http_url" name="sms_http_url" value="<?php echo e( $v( 'sms_http_url' ) ); ?>" placeholder="https://sms.example.com/send">
				<div class="form-text">提交 JSON：phone / code / sign / template / expires_in；返回 HTTP 2xx 视为成功。</div>
			</div>
			<div class="col-md-6" data-sms-for="http">
				<label class="form-label" for="sms_http_method">请求方式</label>
				<select class="form-select" id="sms_http_method" name="sms_http_method">
					<option value="POST"<?php echo 'GET' !== $v( 'sms_http_method', 'POST' ) ? ' selected' : ''; ?>>POST（JSON）</option>
					<option value="GET"<?php echo 'GET' === $v( 'sms_http_method' ) ? ' selected' : ''; ?>>GET（查询串）</option>
				</select>
			</div>

			<div class="col-md-4" data-sms-for="chuanglan">
				<label class="form-label" for="sms_cl_account">创蓝账号</label>
				<input class="form-control" id="sms_cl_account" name="sms_cl_account" value="<?php echo e( $v( 'sms_cl_account' ) ); ?>" placeholder="创蓝云智 API 账号">
			</div>
			<div class="col-md-4" data-sms-for="chuanglan">
				<label class="form-label" for="sms_cl_password">创蓝密码</label>
				<input class="form-control" id="sms_cl_password" name="sms_cl_password" type="password" autocomplete="new-password" placeholder="<?php echo ! empty( $settings['sms_cl_password_set'] ) ? '已保存，留空不修改' : '创蓝云智 API 密码'; ?>">
			</div>
			<div class="col-md-4" data-sms-for="chuanglan">
				<label class="form-label" for="sms_cl_url">接口地址</label>
				<input class="form-control" id="sms_cl_url" name="sms_cl_url" value="<?php echo e( $v( 'sms_cl_url', 'https://smssh1.253.com/msg/send/json' ) ); ?>" placeholder="https://smssh1.253.com/msg/send/json">
			</div>
			<div class="col-12" data-sms-for="chuanglan">
				<label class="form-label" for="sms_cl_template">短信模板</label>
				<input class="form-control" id="sms_cl_template" name="sms_cl_template" value="<?php echo e( $v( 'sms_cl_template', '【{sign}】您的验证码是{code}，{expires}分钟内有效，请勿泄露。' ) ); ?>">
				<div class="form-text">
					<code>{code}</code> 验证码、<code>{sign}</code> 短信签名、<code>{expires}</code> 有效分钟数。
					创蓝要求内容与已报备模板一致；旧版文本接口可把地址改为 <code>https://smssh1.253.com/msg/HttpBatchSendSM</code>。
				</div>
			</div>
		</div>
	</div>

	<div class="admin-card">
		<div class="admin-card__head">
			<div>
				<h3 class="admin-card__title">通知短信</h3>
				<p class="admin-card__desc">用于服务到期、暂停、终止等通知，不是验证码。创蓝/HTTP 直接发送文本；阿里云需要单独的通知模板 Code。</p>
			</div>
		</div>
		<div class="row g-3">
			<div class="col-md-6">
				<label class="form-label" for="sms_notify_template">通知短信模板</label>
				<input class="form-control" id="sms_notify_template" name="sms_notify_template" value="<?php echo e( $notifyTpl ); ?>" placeholder="【{sign}】{content}">
				<div class="form-text"><code>{sign}</code> 短信签名、<code>{content}</code> 通知正文（创蓝/HTTP/调试通道使用）。</div>
			</div>
			<div class="col-md-6">
				<label class="form-label" for="sms_notify_template_code">阿里云通知模板 Code</label>
				<input class="form-control" id="sms_notify_template_code" name="sms_notify_template_code" value="<?php echo e( $notifyCode ); ?>" placeholder="SMS_123456789">
				<div class="form-text">模板变量需包含 <code>content</code>；未填写时阿里云通道不会发送通知短信。</div>
			</div>
		</div>
	</div>

	<script>
	(function () {
		var sel = document.getElementById('sms_provider');
		if (!sel) { return; }
		function sync() {
			var current = sel.value;
			Array.prototype.forEach.call(document.querySelectorAll('[data-sms-for]'), function (el) {
				var list = String(el.getAttribute('data-sms-for')).split(',');
				el.hidden = list.indexOf(current) === -1;
			});
		}
		sel.addEventListener('change', sync);
		sync();
	})();
	</script>

	<div class="admin-card">
		<div class="admin-card__head">
			<div>
				<h3 class="admin-card__title">手机号注册与登录</h3>
				<p class="admin-card__desc">手机号登录/注册的开关已统一放到「登录与注册」页面，这里只配置短信通道。</p>
			</div>
			<a class="btn btn-light btn-sm" href="<?php echo fubi_url( 'admin/settings/auth' ); ?>">前往登录与注册</a>
		</div>
		<div class="mt-3">
			<button class="btn btn-primary" type="submit">保存短信配置</button>
		</div>
	</div>
</form>

<form class="admin-card mb-0" method="post" action="<?php echo fubi_url( 'admin/settings/sms' ); ?>">
	<?php echo admin_csrf_field(); ?>
	<input type="hidden" name="action" value="test">
	<div class="admin-card__head">
		<div>
			<h3 class="admin-card__title">发送测试短信</h3>
			<p class="admin-card__desc">使用当前通道向指定手机号发送一条绑定验证码，用于验证配置。</p>
		</div>
	</div>
	<div class="row g-2 align-items-end">
		<div class="col-md-4">
			<label class="form-label" for="test_phone">手机号</label>
			<input class="form-control" id="test_phone" name="test_phone" placeholder="13800000000" required>
		</div>
		<div class="col-md-4">
			<button class="btn btn-outline-primary" type="submit">发送测试</button>
		</div>
	</div>
</form>
