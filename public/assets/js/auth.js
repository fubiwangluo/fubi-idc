/*
 * 登录 / 注册页交互:页签切换、公告关闭。
 */
(function () {
	'use strict';

	var tabScopes = Array.prototype.slice.call(document.querySelectorAll('[data-auth-mode-panel]'));
	if (!tabScopes.length) {
		tabScopes = [document];
	}

	// 每个登录/注册面板独立管理自己的方式页签，互不影响。
	tabScopes.forEach(function (scope) {
		var tabs = Array.prototype.slice.call(scope.querySelectorAll('[data-auth-tab]'));
		var panels = Array.prototype.slice.call(scope.querySelectorAll('[data-auth-panel]'));
		if (!tabs.length) { return; }

		function activate(name) {
			tabs.forEach(function (tab) {
				var on = tab.getAttribute('data-auth-tab') === name;
				tab.classList.toggle('is-active', on);
				tab.setAttribute('aria-selected', on ? 'true' : 'false');
				tab.setAttribute('tabindex', on ? '0' : '-1');
			});
			panels.forEach(function (panel) {
				var on = panel.getAttribute('data-auth-panel') === name;
				panel.classList.toggle('is-active', on);
				panel.setAttribute('aria-hidden', on ? 'false' : 'true');
			});
		}

		tabs.forEach(function (tab, index) {
			tab.addEventListener('click', function () {
				activate(tab.getAttribute('data-auth-tab'));
			});
			tab.addEventListener('keydown', function (event) {
				if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') {
					return;
				}
				event.preventDefault();
				var next = (index + (event.key === 'ArrowRight' ? 1 : -1) + tabs.length) % tabs.length;
				tabs[next].focus();
				activate(tabs[next].getAttribute('data-auth-tab'));
			});
		});

		Array.prototype.forEach.call(scope.querySelectorAll('[data-auth-switch]'), function (btn) {
			btn.addEventListener('click', function () {
				var name = btn.getAttribute('data-auth-switch');
				activate(name);
				var target = scope.querySelector('[data-auth-tab="' + name + '"]');
				if (target) {
					target.focus();
				}
			});
		});

		// 服务端指定初始页签(如验证码登录报错)只作用于当前显示的面板。
		var initial = (window.location.hash || '').replace('#', '') || document.body.getAttribute('data-auth-initial') || '';
		var visible = (scope === document) || scope.classList.contains('is-active');
		if (visible && initial && tabs.some(function (tab) {
			return tab.getAttribute('data-auth-tab') === initial;
		})) {
			activate(initial);
		}
	});

	var csrfMeta = document.querySelector('meta[name="csrf-token"]');
	var apiMeta = document.querySelector('meta[name="api-base"]');

	Array.prototype.forEach.call(document.querySelectorAll('[data-send-code]'), function (btn) {
		btn.addEventListener('click', function () {
			if (btn.disabled) { return; }
			var form = btn.closest('form');
			var phoneInput = form ? form.querySelector('input[name="phone"]') : null;
			var emailInput = form ? form.querySelector('input[type="email"]') : null;
			var msg = form ? form.querySelector('[data-code-msg]') : null;
			var isPhone = !!phoneInput;
			var target = isPhone ? phoneInput : emailInput;
			if (!target || !target.value.trim()) {
				if (msg) {
					msg.className = 'auth-code-msg is-error';
					msg.textContent = isPhone ? '请先填写手机号。' : '请先填写邮箱地址。';
				}
				if (target) { target.focus(); }
				return;
			}
			if (!csrfMeta || !apiMeta) { return; }

			var original = btn.textContent;
			var purpose = btn.getAttribute('data-purpose') || 'register';
			btn.disabled = true;
			btn.textContent = '发送中…';
			if (msg) { msg.className = 'auth-code-msg'; msg.textContent = ''; }

			var endpoint = isPhone ? '/auth/sms-code' : '/auth/email-code';
			var payload = isPhone
				? { phone: target.value.trim(), purpose: purpose }
				: { email: target.value.trim(), purpose: purpose };

			fetch(apiMeta.getAttribute('content').replace(/\/+$/, '') + endpoint, {
				method: 'POST',
				credentials: 'same-origin',
				headers: {
					'Content-Type': 'application/json',
					'X-CSRF-Token': csrfMeta.getAttribute('content')
				},
				body: JSON.stringify(payload)
			}).then(function (r) {
				return r.json().then(function (j) { return { ok: r.ok, data: j }; });
			}).then(function (res) {
				if (!res.ok) { throw new Error(res.data.message || '验证码发送失败'); }
				if (msg) {
					msg.className = 'auth-code-msg is-ok';
					msg.textContent = res.data.message || '验证码已发送,请查收邮件。';
					if (res.data.debug_code) {
						msg.textContent += ' 调试验证码:' + res.data.debug_code;
					}
				}
				var left = parseInt(res.data.cooldown, 10) || 60;
				btn.textContent = left + 's';
				var timer = window.setInterval(function () {
					left--;
					if (left <= 0) {
						window.clearInterval(timer);
						btn.disabled = false;
						btn.textContent = original;
					} else {
						btn.textContent = left + 's';
					}
				}, 1000);
			}).catch(function (e) {
				btn.disabled = false;
				btn.textContent = original;
				if (msg) { msg.className = 'auth-code-msg is-error'; msg.textContent = e.message; }
			});
		});
	});

	var notice = document.getElementById('auth-notice');
	if (notice) {
		var close = notice.querySelector('[data-notice-close]');
		if (close) {
			close.addEventListener('click', function () {
				notice.classList.add('is-hidden');
			});
		}
	}

	// 登录 / 注册分段切换：同一张卡片内切换，不整页跳转。
	var modeBtns = Array.prototype.slice.call(document.querySelectorAll('[data-auth-mode-btn]'));
	var modePanels = Array.prototype.slice.call(document.querySelectorAll('[data-auth-mode-panel]'));
	var modeTrack = document.querySelector('.auth-mode');
	var modeUrls = {
		login: document.body.getAttribute('data-mode-url-login') || '',
		register: document.body.getAttribute('data-mode-url-register') || ''
	};

	function applyMode(name) {
		modeBtns.forEach(function (btn) {
			var on = btn.getAttribute('data-auth-mode-btn') === name;
			btn.classList.toggle('is-active', on);
			btn.setAttribute('aria-selected', on ? 'true' : 'false');
		});
		modePanels.forEach(function (panel) {
			panel.classList.toggle('is-active', panel.getAttribute('data-auth-mode-panel') === name);
		});
		if (modeTrack) {
			modeTrack.classList.toggle('is-register', name === 'register');
		}
		document.body.setAttribute('data-auth-mode', name);
	}

	var card = document.querySelector('.auth-card');
	var cardTimer = null;

	function setMode(name, updateUrl) {
		var current = null;
		var next = null;
		modePanels.forEach(function (panel) {
			if (panel.classList.contains('is-active')) { current = panel; }
			if (panel.getAttribute('data-auth-mode-panel') === name) { next = panel; }
		});

		if (card && current && next && current !== next) {
			// 先锁定当前高度，切换内容后再动画到新高度，避免卡片上下跳动。
			var startH = card.offsetHeight;
			card.style.height = startH + 'px';
			card.style.overflow = 'hidden';
			void card.offsetHeight;

			applyMode(name);

			card.style.height = 'auto';
			var endH = card.offsetHeight;
			card.style.height = startH + 'px';
			void card.offsetHeight;
			card.style.height = endH + 'px';

			window.clearTimeout(cardTimer);
			cardTimer = window.setTimeout(function () {
				card.style.height = '';
				card.style.overflow = '';
			}, 340);
		} else {
			applyMode(name);
		}

		if (updateUrl && modeUrls[name]) {
			try {
				window.history.replaceState(null, '', modeUrls[name]);
			} catch (e) {}
			var titleParts = document.title.split(' - ');
			if (titleParts.length > 1) {
				document.title = (name === 'register' ? '注册' : '登录') + ' - ' + titleParts.slice(1).join(' - ');
			}
		}
	}

	modeBtns.forEach(function (btn) {
		btn.addEventListener('click', function (event) {
			event.preventDefault();
			setMode(btn.getAttribute('data-auth-mode-btn'), true);
		});
	});

	var initialMode = document.body.getAttribute('data-auth-mode') || 'login';
	if (window.location.hash === '#register') { initialMode = 'register'; }
	if (modePanels.length && modePanels.some(function (panel) {
		return panel.getAttribute('data-auth-mode-panel') === initialMode;
	})) {
		setMode(initialMode, false);
	}
})();
