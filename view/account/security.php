<?php
/**
 * 安全中心。
 *
 * @var string $error
 * @var array  $user
 */
?>
<?php if ( empty( $user['email'] ) && empty( $user['phone'] ) ) : ?>
	<div class="ac-alert ac-alert--warning" style="margin-bottom:12px">
		当前账号还没有绑定手机号或邮箱，请至少绑定一项，以便找回账号和接收通知。
	</div>
<?php endif; ?>
<div class="ac-grid-2">
	<div class="ac-card">
		<div class="ac-card__head"><h2 class="ac-card__title">账号安全</h2></div>
		<div class="ac-kv">
			<div class="ac-kv__row"><span>登录邮箱</span><span><?php echo e( $user['email'] ?: '未绑定' ); ?></span></div>
			<div class="ac-kv__row"><span>手机号</span><span><?php echo e( ! empty( $user['phone'] ) ? $user['phone'] : '未绑定' ); ?></span></div>
			<div class="ac-kv__row"><span>微信</span><span><?php echo ! empty( $wechat_binding ) ? '已绑定' . ( ! empty( $wechat_binding['nickname'] ) ? '（' . e( (string) $wechat_binding['nickname'] ) . '）' : '' ) : '未绑定'; ?></span></div>
			<div class="ac-kv__row"><span>邮箱验证</span><span><span class="ac-badge ac-badge--success">注册/重置密码均需邮箱验证码</span></span></div>
			<div class="ac-kv__row"><span>当前密码</span><span>已设置</span></div>
		</div>
		<p class="ac-note" style="margin-top:12px">如果忘记当前密码,请退出登录后使用登录页的「忘记密码」通过邮箱验证码重置。</p>

		<?php if ( ! empty( $mail_enabled ) && empty( $user['email'] ) ) : ?>
			<form class="ac-form" method="post" action="<?php echo fubi_url( 'account/security' ); ?>" style="margin-top:16px">
				<input type="hidden" name="_csrf" value="<?php echo e( csrf_token() ); ?>">
				<input type="hidden" name="action" value="bind_email">
				<div class="ac-field">
					<label for="bind_email">绑定邮箱</label>
					<input class="ac-input" id="bind_email" name="email" type="email" placeholder="邮箱地址" required>
				</div>
				<div class="ac-field">
					<label for="bind_email_code">邮箱验证码</label>
					<div class="d-flex gap-2">
						<input class="ac-input" id="bind_email_code" name="email_code" type="text" inputmode="numeric" placeholder="验证码" required>
						<button class="ac-btn ac-btn--ghost" type="button" id="bindEmailCodeBtn" data-email-send>获取验证码</button>
					</div>
				</div>
				<button class="ac-btn ac-btn--primary" type="submit">绑定邮箱</button>
				<p class="ac-note" id="bindEmailMsg"></p>
			</form>
		<?php endif; ?>

		<?php if ( ! empty( $sms_enabled ) ) : ?>
			<?php if ( empty( $user['phone'] ) ) : ?>
				<form class="ac-form" method="post" action="<?php echo fubi_url( 'account/security' ); ?>" style="margin-top:16px">
					<input type="hidden" name="_csrf" value="<?php echo e( csrf_token() ); ?>">
					<input type="hidden" name="action" value="bind_phone">
					<div class="ac-field">
						<label for="bind_phone">绑定手机号</label>
						<input class="ac-input" id="bind_phone" name="phone" type="tel" maxlength="20" placeholder="手机号" required>
					</div>
					<div class="ac-field">
						<label for="bind_phone_code">短信验证码</label>
						<div class="d-flex gap-2">
							<input class="ac-input" id="bind_phone_code" name="phone_code" type="text" inputmode="numeric" placeholder="验证码" required>
							<button class="ac-btn ac-btn--ghost" type="button" id="bindPhoneCodeBtn" data-phone-send>获取验证码</button>
						</div>
					</div>
					<button class="ac-btn ac-btn--primary" type="submit">绑定手机号</button>
					<p class="ac-note" id="bindPhoneMsg"></p>
				</form>
			<?php else : ?>
				<form class="ac-form" method="post" action="<?php echo fubi_url( 'account/security' ); ?>" style="margin-top:16px" onsubmit="return confirm('确认解绑当前手机号吗？');">
					<input type="hidden" name="_csrf" value="<?php echo e( csrf_token() ); ?>">
					<input type="hidden" name="action" value="unbind_phone">
					<div class="ac-field">
						<label for="unbind_password">解绑手机号需输入当前密码</label>
						<input class="ac-input" id="unbind_password" name="current_password" type="password" autocomplete="current-password" required>
					</div>
					<button class="ac-btn ac-btn--ghost" type="submit">解绑手机号</button>
				</form>
			<?php endif; ?>
		<?php endif; ?>

		<?php if ( ! empty( $wechat_enabled ) ) : ?>
			<?php if ( ! empty( $wechat_binding ) ) : ?>
				<form class="ac-form" method="post" action="<?php echo fubi_url( 'account/security' ); ?>" style="margin-top:12px" onsubmit="return confirm('确认解绑微信吗？解绑后将不能用微信登录。');">
					<input type="hidden" name="_csrf" value="<?php echo e( csrf_token() ); ?>">
					<input type="hidden" name="action" value="unbind_wechat">
					<button class="ac-btn ac-btn--ghost" type="submit">解绑微信</button>
				</form>
			<?php else : ?>
				<div style="margin-top:12px">
					<a class="ac-btn ac-btn--primary" href="<?php echo fubi_url( 'auth/wechat?bind=1' ); ?>">绑定微信</a>
					<div class="ac-note" style="margin-top:6px">绑定后可以使用微信扫码登录。</div>
				</div>
			<?php endif; ?>
		<?php endif; ?>
	</div>

	<div class="ac-card">
		<div class="ac-card__head"><h2 class="ac-card__title">修改密码</h2></div>
		<?php if ( ! empty( $error ) ) : ?><div class="ac-alert ac-alert--danger"><?php echo e( $error ); ?></div><?php endif; ?>
		<form class="ac-form" method="post" action="<?php echo fubi_url( 'account/security' ); ?>">
			<input type="hidden" name="_csrf" value="<?php echo e( csrf_token() ); ?>">
			<div class="ac-field">
				<label for="current_password">当前密码</label>
				<input class="ac-input" id="current_password" name="current_password" type="password" autocomplete="current-password" required>
			</div>
			<div class="ac-field">
				<label for="new_password">新密码</label>
				<input class="ac-input" id="new_password" name="new_password" type="password" minlength="8" autocomplete="new-password" required>
			</div>
			<div class="ac-field">
				<label for="confirm_password">确认新密码</label>
				<input class="ac-input" id="confirm_password" name="confirm_password" type="password" minlength="8" autocomplete="new-password" required>
			</div>
			<button class="ac-btn ac-btn--primary" type="submit">更新密码</button>
		</form>
	</div>
</div>

<script>
(function () {
	var btn = document.getElementById('bindEmailCodeBtn');
	if (!btn) { return; }
	var csrfMeta = document.querySelector('meta[name="csrf-token"]');
	var apiMeta = document.querySelector('meta[name="api-base"]');
	var msg = document.getElementById('bindEmailMsg');
	function say(text, ok) {
		if (!msg) { return; }
		msg.textContent = text;
		msg.style.color = ok ? '#00b42a' : '#f53f3f';
	}
	btn.addEventListener('click', function () {
		if (btn.disabled || !csrfMeta || !apiMeta) { return; }
		var input = document.getElementById('bind_email');
		var email = input ? String(input.value || '').trim() : '';
		if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(email)) { say('请输入正确的邮箱地址', false); if (input) { input.focus(); } return; }
		var original = btn.textContent;
		btn.disabled = true;
		btn.textContent = '发送中…';
		fetch(apiMeta.getAttribute('content').replace(/\/+$/, '') + '/auth/email-code', {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrfMeta.getAttribute('content') },
			body: JSON.stringify({ email: email, purpose: 'bind' })
		}).then(function (r) { return r.json().then(function (j) { return { ok: r.ok, data: j }; }); })
			.then(function (res) {
				if (!res.ok) { throw new Error(res.data.message || '发送失败'); }
				say(res.data.message || '验证码已发送', true);
				var left = parseInt(res.data.cooldown, 10) || 60;
				btn.textContent = left + 's';
				var timer = window.setInterval(function () {
					left--;
					if (left <= 0) { window.clearInterval(timer); btn.disabled = false; btn.textContent = original; }
					else { btn.textContent = left + 's'; }
				}, 1000);
			})
			.catch(function (e) { btn.disabled = false; btn.textContent = original; say(e.message || '发送失败', false); });
	});
})();
</script>

<script>
(function () {
	var btn = document.getElementById('bindPhoneCodeBtn');
	if (!btn) { return; }
	var csrfMeta = document.querySelector('meta[name="csrf-token"]');
	var apiMeta = document.querySelector('meta[name="api-base"]');
	var msg = document.getElementById('bindPhoneMsg');
	function say(text, ok) {
		if (!msg) { return; }
		msg.textContent = text;
		msg.style.color = ok ? '#00b42a' : '#f53f3f';
	}
	btn.addEventListener('click', function () {
		if (btn.disabled || !csrfMeta || !apiMeta) { return; }
		var input = document.getElementById('bind_phone');
		var phone = input ? String(input.value || '').trim() : '';
		if (!/^1[3-9]\d{9}$/.test(phone)) { say('请输入正确的手机号', false); if (input) { input.focus(); } return; }
		var original = btn.textContent;
		btn.disabled = true;
		btn.textContent = '发送中…';
		fetch(apiMeta.getAttribute('content').replace(/\/+$/, '') + '/auth/sms-code', {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrfMeta.getAttribute('content') },
			body: JSON.stringify({ phone: phone, purpose: 'bind' })
		}).then(function (r) { return r.json().then(function (j) { return { ok: r.ok, data: j }; }); })
			.then(function (res) {
				if (!res.ok) { throw new Error(res.data.message || '发送失败'); }
				say(res.data.message || '验证码已发送', true);
				var left = parseInt(res.data.cooldown, 10) || 60;
				btn.textContent = left + 's';
				var timer = window.setInterval(function () {
					left--;
					if (left <= 0) { window.clearInterval(timer); btn.disabled = false; btn.textContent = original; }
					else { btn.textContent = left + 's'; }
				}, 1000);
			})
			.catch(function (e) { btn.disabled = false; btn.textContent = original; say(e.message || '发送失败', false); });
	});
})();
</script>
