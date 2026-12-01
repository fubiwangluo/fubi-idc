<?php
/**
 * 后台登录与注册设置。
 *
 * @var array $settings
 * @var bool  $mail_configured
 * @var bool  $sms_configured
 * @var bool  $wechat_configured
 * @var bool  $realname_enabled
 */
$v = static function ( $key, $default = '' ) use ( $settings ) {
	return isset( $settings[ $key ] ) ? (string) $settings[ $key ] : (string) $default;
};
$emailLogin = '1' === $v( 'email_login_enabled', '1' );
$emailReg   = '1' === $v( 'email_register_enabled', '1' );
$phoneLogin = '1' === $v( 'phone_login_enabled', '0' );
$phoneReg   = '1' === $v( 'phone_register_enabled', '0' );
$wechatOn   = '1' === $v( 'wechat_enabled', '0' );
$wechatAuto = '1' === $v( 'wechat_auto_register', '0' );
$authTheme  = $v( 'auth_theme', 'farm' );
?>
<?php include __DIR__ . '/partials/auth-settings-tabs.php'; ?>

<form method="post" action="<?php echo fubi_url( 'admin/settings/auth' ); ?>">
	<?php echo admin_csrf_field(); ?>
	<input type="hidden" name="action" value="save">

	<div class="admin-card">
		<div class="admin-card__head">
			<div>
				<h3 class="admin-card__title">登录页样式</h3>
				<p class="admin-card__desc">选择前台登录 / 注册页面的视觉风格，保存后立即生效。</p>
			</div>
		</div>

		<div class="row g-3">
			<div class="col-md-6">
				<label class="border rounded-3 p-3 d-block h-100" style="cursor:pointer">
					<div class="form-check">
						<input class="form-check-input" type="radio" name="auth_theme" value="farm" id="auth_theme_farm" <?php echo 'brand' !== $authTheme ? 'checked' : ''; ?>>
						<label class="form-check-label fw-semibold" for="auth_theme_farm">农场风</label>
					</div>
					<div class="text-muted small mt-2">清新农场场景、风车与草地装饰，绿色配色，适合偏轻松的品牌形象。</div>
				</label>
			</div>
			<div class="col-md-6">
				<label class="border rounded-3 p-3 d-block h-100" style="cursor:pointer">
					<div class="form-check">
						<input class="form-check-input" type="radio" name="auth_theme" value="brand" id="auth_theme_brand" <?php echo 'brand' === $authTheme ? 'checked' : ''; ?>>
						<label class="form-check-label fw-semibold" for="auth_theme_brand">品牌分栏</label>
					</div>
					<div class="text-muted small mt-2">左侧深蓝品牌介绍栏，右侧白色表单，蓝色科技风，适合企业化、云服务品牌。</div>
				</label>
			</div>
		</div>

		<div class="admin-card__foot d-flex flex-wrap gap-3 align-items-center">
			<span class="text-muted small">保存后可打开前台查看：</span>
			<a class="btn btn-sm btn-light" href="<?php echo fubi_url( 'login' ); ?>" target="_blank" rel="noopener">预览登录页</a>
			<a class="btn btn-sm btn-light" href="<?php echo fubi_url( 'register' ); ?>" target="_blank" rel="noopener">预览注册页</a>
		</div>
	</div>

	<div class="admin-card">
		<div class="admin-card__head">
			<div>
				<h3 class="admin-card__title">登录与注册方式</h3>
				<p class="admin-card__desc">统一控制前台可用的登录、注册方式。关闭后对应入口会在登录页隐藏，接口也会同步拒绝。</p>
			</div>
		</div>

		<div class="auth-toggle-grid">
			<label class="auth-toggle">
				<input type="checkbox" name="email_login_enabled" value="1" id="email_login_enabled" <?php echo $emailLogin ? 'checked' : ''; ?>>
				<span class="auth-toggle__body">
					<span class="auth-toggle__title">邮箱登录
						<?php if ( ! $mail_configured ) : ?><span class="auth-toggle__tag is-warn">邮箱未配置</span><?php endif; ?>
					</span>
					<span class="auth-toggle__desc">允许客户使用邮箱 + 密码，或邮箱验证码登录。</span>
				</span>
				<span class="auth-toggle__switch" aria-hidden="true"><span></span></span>
			</label>

			<label class="auth-toggle">
				<input type="checkbox" name="email_register_enabled" value="1" id="email_register_enabled" <?php echo $emailReg ? 'checked' : ''; ?>>
				<span class="auth-toggle__body">
					<span class="auth-toggle__title">邮箱注册
						<?php if ( ! $mail_configured ) : ?><span class="auth-toggle__tag is-warn">邮箱未配置</span><?php endif; ?>
					</span>
					<span class="auth-toggle__desc">允许客户使用邮箱 + 验证码注册账号。</span>
				</span>
				<span class="auth-toggle__switch" aria-hidden="true"><span></span></span>
			</label>

			<label class="auth-toggle">
				<input type="checkbox" name="phone_login_enabled" value="1" id="phone_login_enabled" <?php echo $phoneLogin ? 'checked' : ''; ?>>
				<span class="auth-toggle__body">
					<span class="auth-toggle__title">手机号登录
						<?php if ( ! $sms_configured ) : ?><span class="auth-toggle__tag is-warn">短信未配置</span><?php endif; ?>
					</span>
					<span class="auth-toggle__desc">允许客户使用手机号 + 短信验证码登录，也支持手机号 + 密码。</span>
				</span>
				<span class="auth-toggle__switch" aria-hidden="true"><span></span></span>
			</label>

			<label class="auth-toggle">
				<input type="checkbox" name="phone_register_enabled" value="1" id="phone_register_enabled" <?php echo $phoneReg ? 'checked' : ''; ?>>
				<span class="auth-toggle__body">
					<span class="auth-toggle__title">手机号注册
						<?php if ( ! $sms_configured ) : ?><span class="auth-toggle__tag is-warn">短信未配置</span><?php endif; ?>
					</span>
					<span class="auth-toggle__desc">允许客户使用手机号 + 短信验证码注册账号。</span>
				</span>
				<span class="auth-toggle__switch" aria-hidden="true"><span></span></span>
			</label>

			<label class="auth-toggle">
				<input type="checkbox" name="wechat_enabled" value="1" id="wechat_enabled" <?php echo $wechatOn ? 'checked' : ''; ?>>
				<span class="auth-toggle__body">
					<span class="auth-toggle__title">微信登录
						<?php if ( ! $wechat_configured ) : ?><span class="auth-toggle__tag is-warn">微信未配置</span><?php endif; ?>
					</span>
					<span class="auth-toggle__desc">登录页显示微信扫码入口；未绑定账号时可自动注册。</span>
				</span>
				<span class="auth-toggle__switch" aria-hidden="true"><span></span></span>
			</label>

			<label class="auth-toggle">
				<input type="checkbox" name="wechat_auto_register" value="1" id="wechat_auto_register" <?php echo $wechatAuto ? 'checked' : ''; ?>>
				<span class="auth-toggle__body">
					<span class="auth-toggle__title">微信自动注册</span>
					<span class="auth-toggle__desc">首次微信扫码时自动创建账号，登录后会提示绑定手机号或邮箱。</span>
				</span>
				<span class="auth-toggle__switch" aria-hidden="true"><span></span></span>
			</label>
		</div>

		<div class="admin-card__foot d-flex justify-content-end">
			<button class="btn btn-primary" type="submit">保存设置</button>
		</div>
	</div>
</form>

<div class="admin-card">
	<div class="admin-card__head">
		<div>
			<h3 class="admin-card__title">服务配置状态</h3>
			<p class="admin-card__desc">开关只控制前台入口，具体发信、发短信、微信授权与实名接口仍需在对应页面配置。</p>
		</div>
	</div>
	<div class="auth-status-grid">
		<a class="auth-status" href="<?php echo fubi_url( 'admin/settings/mail' ); ?>">
			<span class="auth-status__icon"><i class="bi bi-envelope-at"></i></span>
			<span class="auth-status__body">
				<b>邮箱服务</b>
				<small>SMTP 发信与验证码模板</small>
			</span>
			<span class="badge text-bg-<?php echo $mail_configured ? 'success' : 'warning'; ?>"><?php echo $mail_configured ? '已配置' : '待配置'; ?></span>
		</a>
		<a class="auth-status" href="<?php echo fubi_url( 'admin/settings/sms' ); ?>">
			<span class="auth-status__icon"><i class="bi bi-phone"></i></span>
			<span class="auth-status__body">
				<b>短信服务</b>
				<small>阿里云 / 创蓝 / HTTP 网关</small>
			</span>
			<span class="badge text-bg-<?php echo $sms_configured ? 'success' : 'warning'; ?>"><?php echo $sms_configured ? '已配置' : '待配置'; ?></span>
		</a>
		<a class="auth-status" href="<?php echo fubi_url( 'admin/settings/wechat' ); ?>">
			<span class="auth-status__icon"><i class="bi bi-wechat"></i></span>
			<span class="auth-status__body">
				<b>微信登录</b>
				<small>公众号网页授权 / 开放平台扫码</small>
			</span>
			<span class="badge text-bg-<?php echo $wechat_configured ? 'success' : 'warning'; ?>"><?php echo $wechat_configured ? '已配置' : '待配置'; ?></span>
		</a>
		<a class="auth-status" href="<?php echo fubi_url( 'admin/settings/realname' ); ?>">
			<span class="auth-status__icon"><i class="bi bi-person-vcard"></i></span>
			<span class="auth-status__body">
				<b>实名认证</b>
				<small>百度实名接口与审核策略</small>
			</span>
			<span class="badge text-bg-<?php echo $realname_enabled ? 'success' : 'secondary'; ?>"><?php echo $realname_enabled ? '已启用' : '未启用'; ?></span>
		</a>
	</div>
</div>
