/*
 * 后台交互:移动端侧栏、提示自动消失。
 */
(function () {
	'use strict';

	var sidebar = document.getElementById('adminSidebar');
	var backdrop = document.getElementById('adminBackdrop');
	var toggle = document.querySelector('[data-admin-toggle]');

	function closeSidebar() {
		if (sidebar) { sidebar.classList.remove('is-open'); }
		if (backdrop) { backdrop.classList.remove('is-open'); }
	}

	if (toggle && sidebar) {
		toggle.addEventListener('click', function () {
			var open = sidebar.classList.toggle('is-open');
			if (backdrop) { backdrop.classList.toggle('is-open', open); }
		});
	}
	if (backdrop) {
		backdrop.addEventListener('click', closeSidebar);
	}
	document.addEventListener('keydown', function (event) {
		if (event.key === 'Escape') { closeSidebar(); }
	});

	document.querySelectorAll('.alert-dismissible').forEach(function (alert) {
		if (alert.querySelector('.btn-close')) { return; }
		window.setTimeout(function () {
			alert.style.transition = 'opacity .25s';
			alert.style.opacity = '0';
			window.setTimeout(function () { alert.remove(); }, 260);
		}, 6000);
	});
})();

/*
 * 全局加载提示：AdminUI.loading('正在拉取…') 显示遮罩，返回的函数用于关闭。
 * AdminUI.button(btn, '拉取中…') 给按钮加转圈，返回的函数用于恢复。
 */
(function () {
	'use strict';

	var overlay = null;

	function ensureOverlay() {
		if (overlay) { return overlay; }
		overlay = document.createElement('div');
		overlay.className = 'admin-loading';
		overlay.setAttribute('hidden', 'hidden');
		overlay.innerHTML = '<div class="admin-loading__box">'
			+ '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>'
			+ '<span class="admin-loading__text">加载中…</span>'
			+ '</div>';
		document.body.appendChild(overlay);
		return overlay;
	}

	function loading(text) {
		var el = ensureOverlay();
		el.querySelector('.admin-loading__text').textContent = text || '加载中…';
		el.removeAttribute('hidden');
		var closed = false;
		return function () {
			if (closed) { return; }
			closed = true;
			el.setAttribute('hidden', 'hidden');
		};
	}

	function button(btn, text) {
		if (!btn) { return function () {}; }
		var html = btn.innerHTML;
		btn.disabled = true;
		btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>'
			+ (text || '处理中…');
		var done = false;
		return function () {
			if (done) { return; }
			done = true;
			btn.disabled = false;
			btn.innerHTML = html;
		};
	}

	window.AdminUI = { loading: loading, button: button };
})();
