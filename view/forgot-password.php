<?php
/**
 * 忘记密码 / 重置密码。
 *
 * @var string $error
 * @var string $email
 * @var bool   $success
 */
?>
<div class="auth-panels">
	<div class="auth-panel is-active" data-auth-panel="email" role="tabpanel">
		<?php if ( $success ) : ?>
			<div class="auth-success">
				<span class="auth-success__icon">
					<svg viewBox="0 0 24 24" width="28" height="28" aria-hidden="true"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="m8 12.2 2.6 2.6L16.2 9" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
				</span>
				<h3>密码已重置</h3>
				<p>请使用新密码登录你的账号。如非本人操作,请尽快联系客服。</p>
				<a class="auth-btn" href="<?php echo fubi_url( 'login' ); ?>">去登录</a>
			</div>
		<?php else : ?>
			<?php if ( ! empty( $error ) ) : ?>
				<div class="auth-alert" role="alert"><?php echo e( $error ); ?></div>
			<?php endif; ?>

			<form class="auth-form" method="post" action="<?php echo fubi_url( 'forgot-password' ); ?>">
				<input type="hidden" name="_csrf" value="<?php echo e( csrf_token() ); ?>">

				<div class="auth-field">
					<input class="auth-input" id="reset_email" name="email" type="email" value="<?php echo e( $email ); ?>" placeholder="注册邮箱" aria-label="注册邮箱" autocomplete="email" required autofocus>
				</div>

				<div class="auth-field auth-field--code">
					<input class="auth-input" id="reset_email_code" name="email_code" type="text" inputmode="numeric" placeholder="邮箱验证码" aria-label="邮箱验证码" autocomplete="one-time-code" required>
					<button class="auth-code-btn" type="button" data-send-code data-purpose="reset">获取验证码</button>
				</div>
				<p class="auth-code-msg" data-code-msg></p>

				<div class="auth-field">
					<input class="auth-input" id="reset_password" name="password" type="password" placeholder="新密码(8-72 位)" aria-label="新密码" autocomplete="new-password" required>
				</div>

				<div class="auth-field">
					<input class="auth-input" id="reset_password2" name="password2" type="password" placeholder="确认新密码" aria-label="确认新密码" autocomplete="new-password" required>
				</div>

				<button class="auth-btn" type="submit">重置密码</button>
			</form>

			<p class="auth-switch">想起密码了?<a href="<?php echo fubi_url( 'login' ); ?>">返回登录</a></p>
		<?php endif; ?>
	</div>
</div>

<div class="auth-card__bottom">
	<a href="<?php echo fubi_url( 'login' ); ?>">返回登录</a>
	<i aria-hidden="true"></i>
	<a href="<?php echo fubi_url( 'register' ); ?>">注册新账号</a>
	<i aria-hidden="true"></i>
	<a href="<?php echo fubi_url( 'tutorials' ); ?>">登录帮助</a>
</div>
