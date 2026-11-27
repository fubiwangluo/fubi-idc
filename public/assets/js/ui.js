/*
 * 通用交互：SweetAlert2 确认框 / 提示 / 服务端 flash 消息。
 */
(function () {
	'use strict';

	if (typeof window.Swal === 'undefined') {
		return;
	}

	var Swal = window.Swal;
	var brand = '#1D2129';

	var base = {
		confirmButtonColor: brand,
		cancelButtonColor: '#86909C',
		reverseButtons: true,
		customClass: {
			popup: 'fubi-swal'
		}
	};

	function confirmBox(message, opts) {
		opts = opts || {};
		return Swal.fire(Object.assign({}, base, {
			title: opts.title || '请确认',
			text: message,
			icon: opts.icon || 'warning',
			showCancelButton: true,
			confirmButtonText: opts.confirmText || '确定',
			cancelButtonText: opts.cancelText || '取消'
		})).then(function (res) {
			return !!res.isConfirmed;
		});
	}

	function alertBox(message, type) {
		var icon = type === 'success' ? 'success' : (type === 'danger' || type === 'error' ? 'error' : (type === 'warning' ? 'warning' : 'info'));
		return Swal.fire(Object.assign({}, base, {
			title: icon === 'success' ? '操作成功' : (icon === 'error' ? '操作失败' : '提示'),
			text: message,
			icon: icon,
			confirmButtonText: '知道了'
		}));
	}

	function toast(message, type) {
		var icon = type === 'success' ? 'success' : (type === 'danger' || type === 'error' ? 'error' : (type === 'warning' ? 'warning' : 'info'));
		Swal.fire(Object.assign({}, base, {
			toast: true,
			position: 'top-end',
			icon: icon,
			title: message,
			showConfirmButton: false,
			timer: 2600,
			timerProgressBar: true
		}));
	}

	window.FubiUI = {
		confirm: confirmBox,
		alert: alertBox,
		toast: toast
	};

	// data-confirm：点击/提交前弹 SweetAlert2 确认
	function bindConfirm(root) {
		Array.prototype.forEach.call((root || document).querySelectorAll('[data-confirm]'), function (el) {
			if (el.getAttribute('data-confirm-bound') === '1') {
				return;
			}
			el.setAttribute('data-confirm-bound', '1');
			var message = el.getAttribute('data-confirm') || '确定执行此操作？';
			var handler = function (event) {
				if (el.getAttribute('data-confirmed') === '1') {
					return;
				}
				event.preventDefault();
				event.stopPropagation();
				confirmBox(message, { confirmText: el.getAttribute('data-confirm-text') || '确定' }).then(function (ok) {
					if (!ok) {
						return;
					}
					el.setAttribute('data-confirmed', '1');
					if (el.tagName === 'FORM') {
						el.submit();
					} else if (el.tagName === 'A' && el.getAttribute('href')) {
						window.location.href = el.getAttribute('href');
					} else {
						el.click();
					}
					window.setTimeout(function () { el.removeAttribute('data-confirmed'); }, 800);
				});
			};
			el.addEventListener(el.tagName === 'FORM' ? 'submit' : 'click', handler, true);
		});
	}

	// 服务端 flash：<div class="alert" data-flash-type data-flash-message>
	function showFlashes() {
		Array.prototype.forEach.call(document.querySelectorAll('[data-flash-message]'), function (el) {
			var message = el.getAttribute('data-flash-message') || '';
			var type = el.getAttribute('data-flash-type') || 'info';
			if ('' !== message) {
				toast(message, type);
			}
			el.remove();
		});
	}

	document.addEventListener('DOMContentLoaded', function () {
		bindConfirm(document);
		showFlashes();
	});
})();
