<?php
/**
 * 登录。
 *
 * @var string $error
 * @var string $next
 * @var string $email
 * @var bool   $email_login_enabled
 * @var bool   $phone_enabled
 * @var string $login_tab
 */
$emailLoginEnabled = ! empty( $email_login_enabled );
$phoneEnabled      = ! empty( $phone_enabled );
$loginTab          = isset( $login_tab ) ? (string) $login_tab : ( $emailLoginEnabled ? 'email' : ( $phoneEnabled ? 'phone' : '' ) );
$accountLogin      = $emailLoginEnabled || $phoneEnabled;
$tabCount          = ( $accountLogin ? 1 : 0 ) + ( $emailLoginEnabled ? 1 : 0 ) + ( $phoneEnabled ? 1 : 0 );
?>
<?php if ( ! empty( $wechat_error ) ) : ?>
	<div class="auth-alert" role="alert"><?php echo e( $wechat_error ); ?></div>
<?php endif; ?>

<?php if ( ! $emailLoginEnabled && ! $phoneEnabled ) : ?>
	<div class="auth-empty">
		<h3>登录方式暂未开放</h3>
		<p>管理员尚未开启邮箱或手机号登录，请稍后再试或联系客服。</p>
	</div>
<?php else : ?>
	<?php if ( $tabCount > 1 ) : ?>
		<div class="auth-tabs" role="tablist" aria-label="登录方式">
			<?php if ( $accountLogin ) : ?>
				<button class="auth-tab<?php echo 'email' === $loginTab ? ' is-active' : ''; ?>" type="button" role="tab" aria-selected="<?php echo 'email' === $loginTab ? 'true' : 'false'; ?>" data-auth-tab="email">账号登录</button>
			<?php endif; ?>
			<?php if ( $emailLoginEnabled ) : ?>
				<button class="auth-tab<?php echo 'code' === $loginTab ? ' is-active' : ''; ?>" type="button" role="tab" aria-selected="<?php echo 'code' === $loginTab ? 'true' : 'false'; ?>" data-auth-tab="code">验证码登录</button>
			<?php endif; ?>
			<?php if ( $phoneEnabled ) : ?>
				<button class="auth-tab<?php echo 'phone' === $loginTab ? ' is-active' : ''; ?>" type="button" role="tab" aria-selected="<?php echo 'phone' === $loginTab ? 'true' : 'false'; ?>" data-auth-tab="phone">手机登录</button>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<div class="auth-panels">
		<?php if ( $accountLogin ) : ?>
			<div class="auth-panel<?php echo 'email' === $loginTab ? ' is-active' : ''; ?>" data-auth-panel="email" role="tabpanel">
				<?php if ( ! empty( $error ) ) : ?>
					<div class="auth-alert" role="alert"><?php echo e( $error ); ?></div>
				<?php endif; ?>

				<form class="auth-form" method="post" action="<?php echo fubi_url( 'login' ); ?>">
					<input type="hidden" name="_csrf" value="<?php echo e( csrf_token() ); ?>">
					<input type="hidden" name="next" value="<?php echo e( $next ); ?>">

					<div class="auth-field">
						<input class="auth-input" id="email" name="email" type="text" value="<?php echo e( $email ); ?>" placeholder="邮箱 / 手机号" aria-label="邮箱或手机号" autocomplete="username" required autofocus>
					</div>

					<div class="auth-field">
						<input class="auth-input" id="password" name="password" type="password" placeholder="密码" aria-label="密码" autocomplete="current-password" required>
					</div>

					<div class="auth-row">
						<span></span>
						<a class="auth-link" href="<?php echo fubi_url( 'forgot-password' ); ?>">忘记密码?</a>
					</div>

					<button class="auth-btn" type="submit">登录</button>
				</form>
			</div>

			<div class="auth-panel<?php echo 'code' === $loginTab ? ' is-active' : ''; ?>" data-auth-panel="code" role="tabpanel">
				<?php if ( ! empty( $code_error ) ) : ?>
					<div class="auth-alert" role="alert"><?php echo e( $code_error ); ?></div>
				<?php endif; ?>

				<form class="auth-form" method="post" action="<?php echo fubi_url( 'login' ); ?>">
					<input type="hidden" name="_csrf" value="<?php echo e( csrf_token() ); ?>">
					<input type="hidden" name="next" value="<?php echo e( $next ); ?>">
					<input type="hidden" name="mode" value="code">

					<div class="auth-field">
						<input class="auth-input" id="login_email" name="email" type="email" value="<?php echo e( isset( $code_email ) ? $code_email : '' ); ?>" placeholder="邮箱地址" aria-label="邮箱地址" autocomplete="email" required>
					</div>

					<div class="auth-field auth-field--code">
						<input class="auth-input" id="login_email_code" name="email_code" type="text" inputmode="numeric" placeholder="邮箱验证码" aria-label="邮箱验证码" autocomplete="one-time-code" required>
						<button class="auth-code-btn" type="button" data-send-code data-purpose="login">获取验证码</button>
					</div>
					<p class="auth-code-msg" data-code-msg></p>

					<button class="auth-btn" type="submit">登录</button>
				</form>
			</div>
		<?php endif; ?>

		<?php if ( $phoneEnabled ) : ?>
			<div class="auth-panel<?php echo 'phone' === $loginTab ? ' is-active' : ''; ?>" data-auth-panel="phone" role="tabpanel">
				<?php if ( ! empty( $phone_error ) ) : ?>
					<div class="auth-alert" role="alert"><?php echo e( $phone_error ); ?></div>
				<?php endif; ?>

				<form class="auth-form" method="post" action="<?php echo fubi_url( 'login' ); ?>">
					<input type="hidden" name="_csrf" value="<?php echo e( csrf_token() ); ?>">
					<input type="hidden" name="next" value="<?php echo e( $next ); ?>">
					<input type="hidden" name="mode" value="phone">

					<div class="auth-field">
						<input class="auth-input" id="login_phone" name="phone" type="tel" inputmode="numeric" maxlength="20" value="<?php echo e( isset( $phone_value ) ? $phone_value : '' ); ?>" placeholder="手机号" aria-label="手机号" autocomplete="tel" required>
					</div>

					<div class="auth-field auth-field--code">
						<input class="auth-input" id="login_phone_code" name="phone_code" type="text" inputmode="numeric" placeholder="短信验证码" aria-label="短信验证码" autocomplete="one-time-code" required>
						<button class="auth-code-btn" type="button" data-send-code data-purpose="login">获取验证码</button>
					</div>
					<p class="auth-code-msg" data-code-msg></p>

					<button class="auth-btn" type="submit">登录</button>
				</form>
			</div>
		<?php endif; ?>
	</div>
<?php endif; ?>

<?php if ( ! empty( $wechat_enabled ) ) : ?>
	<div class="auth-other">
		<div class="auth-divider"><span>其他登录方式</span></div>
		<ul class="auth-methods">
			<li>
				<a class="auth-method auth-method--wechat" href="<?php echo fubi_url( 'auth/wechat' ); ?><?php echo '' !== (string) $next ? '?next=' . rawurlencode( (string) $next ) : ''; ?>" title="微信扫码登录">
					<svg viewBox="0 0 20 20" width="16" height="16" aria-hidden="true"><path d="M8.1 3.4c-3.3 0-6 2.1-6 4.8 0 1.5.8 2.8 2.1 3.7l-.5 1.6 1.8-.9c.8.2 1.7.4 2.6.4 3.3 0 6-2.1 6-4.8s-2.7-4.8-6-4.8Zm-2 4.2a.9.9 0 1 1 0-1.8.9.9 0 0 1 0 1.8Zm4 0a.9.9 0 1 1 0-1.8.9.9 0 0 1 0 1.8ZM18 11.7c0-2.2-2.1-4-4.8-4-.3 0-.6 0-.9.1.6.8 1 1.8 1 2.8 0 2.7-2.3 4.9-5.3 5.3.7 1.2 2.2 2 3.9 2 .8 0 1.5-.1 2.2-.4l1.5.8-.4-1.4c1.7-.8 2.8-2.1 2.8-3.6Z" fill="currentColor"/></svg>
					微信
				</a>
			</li>
		</ul>
	</div>
<?php endif; ?>

<div class="auth-card__bottom">
	<a href="<?php echo fubi_url( 'tutorials' ); ?>">忘记账号</a>
	<?php if ( $emailLoginEnabled ) : ?>
		<i aria-hidden="true"></i>
		<a href="<?php echo fubi_url( 'forgot-password' ); ?>">忘记密码</a>
	<?php endif; ?>
	<i aria-hidden="true"></i>
	<a href="<?php echo fubi_url( 'tutorials' ); ?>">登录帮助</a>
</div>
