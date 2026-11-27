<?php
/**
 * 后台邮件设置。
 *
 * @var array $settings
 * @var bool  $configured
 */
$v = static function ( $key, $default = '' ) use ( $settings ) {
	return isset( $settings[ $key ] ) ? (string) $settings[ $key ] : (string) $default;
};
$enabled = '1' === $v( 'mail_enabled', '0' );
$debug   = '1' === $v( 'mail_debug', '0' );
$body    = $v( 'mail_code_body' );
if ( '' === trim( $body ) ) {
	$body = mail_default_code_body();
}
$hasPass = '' !== $v( 'mail_pass' );
?>
<?php include __DIR__ . '/partials/auth-settings-tabs.php'; ?>

<?php if ( $debug ) : ?>
	<div class="alert alert-warning py-2 small">调试模式已开启:验证码不会真实发送,只写入 <code>storage/mail-debug.log</code>。正式上线前请关闭。</div>
<?php endif; ?>

<form method="post" action="<?php echo fubi_url( 'admin/settings/mail' ); ?>">
	<?php echo admin_csrf_field(); ?>
	<input type="hidden" name="action" value="save">

	<div class="admin-card">
		<div class="admin-card__head">
			<div>
				<h3 class="admin-card__title">SMTP 发信配置</h3>
				<p class="admin-card__desc">用于注册、登录、重置密码验证码以及工单/支付通知。支持 SSL / STARTTLS；密码使用 AES-256-GCM 加密后存储。</p>
			</div>
			<div class="d-flex gap-2">
				<span class="badge text-bg-<?php echo $enabled ? 'success' : 'secondary'; ?>"><?php echo $enabled ? '已启用' : '未启用'; ?></span>
				<span class="badge text-bg-<?php echo $configured ? 'success' : 'warning'; ?>"><?php echo $configured ? 'SMTP 已配置' : 'SMTP 未配置完整'; ?></span>
			</div>
		</div>

		<div class="row g-3">
			<div class="col-md-4">
				<label class="form-label" for="mail_host">SMTP 主机</label>
				<input class="form-control" id="mail_host" name="mail_host" type="text" value="<?php echo e( $v( 'mail_host' ) ); ?>" placeholder="smtp.example.com">
			</div>
			<div class="col-md-2">
				<label class="form-label" for="mail_port">端口</label>
				<input class="form-control" id="mail_port" name="mail_port" type="number" value="<?php echo e( $v( 'mail_port', '465' ) ); ?>" placeholder="465">
			</div>
			<div class="col-md-3">
				<label class="form-label" for="mail_secure">加密方式</label>
				<select class="form-select" id="mail_secure" name="mail_secure">
					<?php foreach ( array( 'ssl' => 'SSL(465)', 'tls' => 'STARTTLS(587)', 'none' => '不加密' ) as $key => $label ) : ?>
						<option value="<?php echo e( $key ); ?>"<?php echo $v( 'mail_secure', 'ssl' ) === $key ? ' selected' : ''; ?>><?php echo e( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="col-md-3">
				<label class="form-label" for="mail_user">SMTP 用户名</label>
				<input class="form-control" id="mail_user" name="mail_user" type="text" value="<?php echo e( $v( 'mail_user' ) ); ?>" placeholder="通常与发件邮箱相同">
			</div>
			<div class="col-md-6">
				<label class="form-label" for="mail_pass">SMTP 密码 / 授权码</label>
				<input class="form-control" id="mail_pass" name="mail_pass" type="password" autocomplete="new-password" placeholder="<?php echo $hasPass ? '已保存,留空不修改' : '请输入 SMTP 密码或授权码'; ?>">
			</div>
			<div class="col-md-3">
				<label class="form-label" for="mail_from">发件人邮箱</label>
				<input class="form-control" id="mail_from" name="mail_from" type="email" value="<?php echo e( $v( 'mail_from' ) ); ?>" placeholder="noreply@example.com">
			</div>
			<div class="col-md-3">
				<label class="form-label" for="mail_from_name">发件人名称</label>
				<input class="form-control" id="mail_from_name" name="mail_from_name" type="text" value="<?php echo e( $v( 'mail_from_name' ) ); ?>" placeholder="伏笔IDC">
			</div>
			<div class="col-md-6">
				<label class="form-label" for="notify_email">客服通知邮箱</label>
				<input class="form-control" id="notify_email" name="notify_email" type="email" value="<?php echo e( $v( 'notify_email' ) ); ?>" placeholder="留空则使用发件人邮箱">
				<div class="form-text">新工单、客户回复工单等内部提醒会发送到这里。</div>
			</div>
		</div>

		<div class="d-flex flex-wrap gap-4 mt-3">
			<?php echo admin_switch( 'mail_enabled', 'mail_enabled', '启用邮件发送', $enabled ); ?>
			<?php echo admin_switch( 'mail_debug', 'mail_debug', '调试模式(验证码写入日志,不实际发送)', $debug ); ?>
		</div>
	</div>

	<div class="admin-card">
		<div class="admin-card__head">
			<div>
				<h3 class="admin-card__title">验证码邮件模板</h3>
				<p class="admin-card__desc">可用变量:<code>{brand}</code> 品牌名、<code>{code}</code> 验证码、<code>{purpose}</code> 用途、<code>{expires}</code> 有效分钟数。</p>
			</div>
		</div>

		<div class="mb-3">
			<label class="form-label" for="mail_code_subject">邮件主题</label>
			<input class="form-control" id="mail_code_subject" name="mail_code_subject" type="text" value="<?php echo e( $v( 'mail_code_subject', '【{brand}】{purpose}验证码' ) ); ?>">
		</div>
		<div class="mb-3">
			<label class="form-label" for="mail_code_body">邮件正文(HTML)</label>
			<textarea class="form-control" id="mail_code_body" name="mail_code_body" rows="14" style="font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:12px;line-height:1.7"><?php echo e( $body ); ?></textarea>
			<div class="form-text">留空则使用系统默认模板。支持 HTML 与内联样式。</div>
		</div>

		<button class="btn btn-primary" type="submit">保存设置</button>
	</div>
</form>

<form class="admin-card mb-0" method="post" action="<?php echo fubi_url( 'admin/settings/mail' ); ?>">
	<?php echo admin_csrf_field(); ?>
	<input type="hidden" name="action" value="test">
	<div class="admin-card__head">
		<div>
			<h3 class="admin-card__title">发送测试邮件</h3>
			<p class="admin-card__desc">使用当前已保存的 SMTP 配置发送一封测试邮件。</p>
		</div>
	</div>
	<div class="row g-2 align-items-end">
		<div class="col-md-6">
			<label class="form-label" for="test_to">测试收件邮箱</label>
			<input class="form-control" id="test_to" name="test_to" type="email" placeholder="you@example.com" required>
		</div>
		<div class="col-md-3">
			<button class="btn btn-outline-primary" type="submit">发送测试</button>
		</div>
	</div>
	<?php if ( $debug ) : ?>
		<div class="form-text mt-2">当前调试模式开启,测试邮件只会写入日志,不会真实发送。</div>
	<?php endif; ?>
</form>
