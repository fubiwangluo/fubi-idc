<?php
/**
 * 注册。
 *
 * @var string $error
 * @var string $next
 * @var string $email
 * @var bool   $email_register_enabled
 * @var bool   $phone_enabled
 * @var string $register_tab
 */
$emailRegEnabled = ! empty( $email_register_enabled );
$phoneEnabled    = ! empty( $phone_enabled );
$registerTab     = isset( $register_tab ) ? (string) $register_tab : ( $emailRegEnabled ? 'email' : ( $phoneEnabled ? 'phone' : '' ) );
$tabCount        = ( $emailRegEnabled ? 1 : 0 ) + ( $phoneEnabled ? 1 : 0 );
?>
<?php if ( ! $emailRegEnabled && ! $phoneEnabled ) : ?>
	<div class="auth-empty">
		<h3>注册暂未开放</h3>
		<p>管理员尚未开启邮箱或手机号注册，请稍后再试或联系客服。</p>
	</div>
<?php else : ?>
	<?php if ( $tabCount > 1 ) : ?>
		<div class="auth-tabs" role="tablist" aria-label="注册方式">
			<?php if ( $emailRegEnabled ) : ?>
				<button class="auth-tab<?php echo 'email' === $registerTab ? ' is-active' : ''; ?>" type="button" role="tab" aria-selected="<?php echo 'email' === $registerTab ? 'true' : 'false'; ?>" data-auth-tab="email">邮箱注册</button>
			<?php endif; ?>
			<?php if ( $phoneEnabled ) : ?>
				<button class="auth-tab<?php echo 'phone' === $registerTab ? ' is-active' : ''; ?>" type="button" role="tab" aria-selected="<?php echo 'phone' === $registerTab ? 'true' : 'false'; ?>" data-auth-tab="phone">手机注册</button>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<div class="auth-panels">
		<?php if ( $emailRegEnabled ) : ?>
			<div class="auth-panel<?php echo 'email' === $registerTab ? ' is-active' : ''; ?>" data-auth-panel="email" role="tabpanel">
				<?php if ( ! empty( $error ) ) : ?>
					<div class="auth-alert" role="alert"><?php echo e( $error ); ?></div>
				<?php endif; ?>

				<form class="auth-form" method="post" action="<?php echo fubi_url( 'register' ); ?>">
					<input type="hidden" name="_csrf" value="<?php echo e( csrf_token() ); ?>">
					<input type="hidden" name="next" value="<?php echo e( $next ); ?>">

					<div class="auth-field">
						<input class="auth-input" id="reg_email" name="email" type="email" value="<?php echo e( $email ); ?>" placeholder="邮箱地址" aria-label="邮箱地址" autocomplete="email" required autofocus>
					</div>

					<div class="auth-field auth-field--code">
						<input class="auth-input" id="reg_email_code" name="email_code" type="text" inputmode="numeric" placeholder="邮箱验证码" aria-label="邮箱验证码" autocomplete="one-time-code" required>
						<button class="auth-code-btn" type="button" data-send-code data-purpose="register">获取验证码</button>
					</div>
					<p class="auth-code-msg" data-code-msg></p>

					<div class="auth-field">
						<input class="auth-input" id="reg_password" name="password" type="password" placeholder="密码(8-72 位)" aria-label="密码" autocomplete="new-password" required>
					</div>

					<div class="auth-field">
						<input class="auth-input" id="reg_password2" name="password2" type="password" placeholder="确认密码" aria-label="确认密码" autocomplete="new-password" required>
					</div>

					<label class="auth-check">
						<input type="checkbox" name="agree" value="1" required>
						<span>我已阅读并同意<a href="<?php echo fubi_url( 'terms' ); ?>" target="_blank" rel="noopener">《服务协议》</a>和<a href="<?php echo fubi_url( 'privacy' ); ?>" target="_blank" rel="noopener">《隐私政策》</a></span>
					</label>

					<button class="auth-btn" type="submit">注册</button>
				</form>
			</div>
		<?php endif; ?>

		<?php if ( $phoneEnabled ) : ?>
			<div class="auth-panel<?php echo 'phone' === $registerTab ? ' is-active' : ''; ?>" data-auth-panel="phone" role="tabpanel">
				<?php if ( ! empty( $phone_error ) ) : ?>
					<div class="auth-alert" role="alert"><?php echo e( $phone_error ); ?></div>
				<?php endif; ?>

				<form class="auth-form" method="post" action="<?php echo fubi_url( 'register' ); ?>">
					<input type="hidden" name="_csrf" value="<?php echo e( csrf_token() ); ?>">
					<input type="hidden" name="next" value="<?php echo e( $next ); ?>">
					<input type="hidden" name="mode" value="phone">

					<div class="auth-field">
						<input class="auth-input" id="reg_phone" name="phone" type="tel" inputmode="numeric" maxlength="20" value="<?php echo e( isset( $phone_value ) ? $phone_value : '' ); ?>" placeholder="手机号" aria-label="手机号" autocomplete="tel" required>
					</div>

					<div class="auth-field auth-field--code">
						<input class="auth-input" id="reg_phone_code" name="phone_code" type="text" inputmode="numeric" placeholder="短信验证码" aria-label="短信验证码" autocomplete="one-time-code" required>
						<button class="auth-code-btn" type="button" data-send-code data-purpose="register">获取验证码</button>
					</div>
					<p class="auth-code-msg" data-code-msg></p>

					<div class="auth-field">
						<input class="auth-input" id="reg_phone_email" name="email" type="email" value="<?php echo e( $email ); ?>" placeholder="邮箱(选填，用于找回密码)" aria-label="邮箱" autocomplete="email">
					</div>

					<div class="auth-field">
						<input class="auth-input" id="reg_phone_password" name="password" type="password" placeholder="密码(8-72 位)" aria-label="密码" autocomplete="new-password" required>
					</div>

					<div class="auth-field">
						<input class="auth-input" id="reg_phone_password2" name="password2" type="password" placeholder="确认密码" aria-label="确认密码" autocomplete="new-password" required>
					</div>

					<label class="auth-check">
						<input type="checkbox" name="agree" value="1" required>
						<span>我已阅读并同意<a href="<?php echo fubi_url( 'terms' ); ?>" target="_blank" rel="noopener">《服务协议》</a>和<a href="<?php echo fubi_url( 'privacy' ); ?>" target="_blank" rel="noopener">《隐私政策》</a></span>
					</label>

					<button class="auth-btn" type="submit">注册</button>
				</form>
			</div>
		<?php endif; ?>
	</div>
<?php endif; ?>

<div class="auth-card__bottom">
	<span>不知道如何注册?可查阅</span>
	<a href="<?php echo fubi_url( 'tutorials' ); ?>">注册指南</a>
</div>
