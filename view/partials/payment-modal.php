<?php
/**
 * 通用收银台弹窗：余额支付、在线跳转、扫码支付。
 */
?>
<div class="pay-modal" id="fubi-pay-modal" aria-hidden="true">
	<div class="pay-modal__mask" data-pay-close></div>
	<div class="pay-modal__box" role="dialog" aria-modal="true" aria-labelledby="fubi-pay-title">
		<button class="pay-modal__close" type="button" data-pay-close aria-label="关闭">×</button>
		<div class="pay-modal__head">
			<span class="pay-modal__eyebrow">收银台</span>
			<h3 class="pay-modal__title" id="fubi-pay-title">订单支付</h3>
			<p class="pay-modal__number" id="fubi-pay-number"></p>
			<div class="pay-modal__amount"><small>应付金额</small><b>&yen;<span id="fubi-pay-amount">0.00</span></b></div>
		</div>
		<div class="pay-modal__body">
			<div class="pay-modal__label">选择支付方式</div>
			<div class="pay-methods" id="fubi-pay-methods"></div>
			<div class="pay-qr" id="fubi-pay-qr-wrap" hidden>
				<div class="pay-qr__code" id="fubi-pay-qr"></div>
				<p class="pay-qr__tip" id="fubi-pay-qr-tip">请使用支付宝「扫一扫」完成付款</p>
				<p class="pay-qr__state" id="fubi-pay-qr-state">等待支付…</p>
			</div>
			<div class="pay-offline" id="fubi-pay-offline" hidden>
				<i class="bi bi-info-circle"></i>
				<div>
					<b>线下转账</b>
					<p id="fubi-pay-offline-msg">充值申请已提交，请完成转账后联系客服确认到账。</p>
					<p class="is-muted" id="fubi-pay-offline-number"></p>
				</div>
			</div>
			<p class="pay-msg" id="fubi-pay-msg"></p>
			<button class="pay-submit" id="fubi-pay-submit" type="button" disabled>确认支付</button>
			<button class="pay-later" type="button" data-pay-close>稍后支付</button>
		</div>
	</div>
</div>

<script src="<?php echo asset_v( 'vendor/qrcode/qrcode.min.js' ); ?>"></script>
<script>
(function () {
	var csrf = <?php echo json_encode( csrf_token() ); ?>;
	var base = <?php echo json_encode( rtrim( fubi_url(), '/' ) ); ?>;
	var modal = document.getElementById('fubi-pay-modal');
	if (!modal) { return; }
	var els = {
		title: document.getElementById('fubi-pay-title'),
		number: document.getElementById('fubi-pay-number'),
		amount: document.getElementById('fubi-pay-amount'),
		methods: document.getElementById('fubi-pay-methods'),
		qrWrap: document.getElementById('fubi-pay-qr-wrap'),
		qrBox: document.getElementById('fubi-pay-qr'),
		qrTip: document.getElementById('fubi-pay-qr-tip'),
		qrState: document.getElementById('fubi-pay-qr-state'),
		offline: document.getElementById('fubi-pay-offline'),
		offlineMsg: document.getElementById('fubi-pay-offline-msg'),
		offlineNumber: document.getElementById('fubi-pay-offline-number'),
		msg: document.getElementById('fubi-pay-msg'),
		submit: document.getElementById('fubi-pay-submit')
	};
	var state = {
		mode: '',
		invoiceId: 0,
		amount: 0,
		note: '',
		successUrl: '',
		onPaid: null,
		methods: [],
		selected: '',
		poll: null,
		busy: false
	};

	function open() {
		modal.classList.add('is-open');
		modal.setAttribute('aria-hidden', 'false');
		document.body.classList.add('pay-modal-open');
	}
	function close() {
		modal.classList.remove('is-open');
		modal.setAttribute('aria-hidden', 'true');
		document.body.classList.remove('pay-modal-open');
		clearPoll();
		state.busy = false;
	}
	function clearPoll() {
		if (state.poll) { clearInterval(state.poll); state.poll = null; }
	}
	function setMsg(text, type) {
		els.msg.textContent = text || '';
		els.msg.className = 'pay-msg' + (type ? ' is-' + type : '');
	}
	function setBusy(busy) {
		state.busy = busy;
		els.submit.disabled = busy || !state.selected;
		els.submit.textContent = busy ? '处理中…' : submitLabel();
	}
	function submitLabel() {
		if ('recharge' === state.mode && 'offline' === state.selected) { return '提交充值申请'; }
		if ('balance' === state.selected) { return '确认余额支付'; }
		if ('alipay' === state.selected) { return '生成支付二维码'; }
		if (0 === state.selected.indexOf('epay_')) { return '前往支付页面'; }
		return '确认支付';
	}
	function iconFor(key) {
		if ('balance' === key) { return 'bi-wallet2'; }
		if ('alipay' === key) { return 'bi-qr-code-scan'; }
		if ('offline' === key) { return 'bi-bank'; }
		return 'bi-credit-card';
	}
	function renderMethods(methods, balance) {
		state.methods = methods || [];
		state.selected = state.methods.length ? state.methods[0].key : '';
		els.methods.innerHTML = '';
		state.methods.forEach(function (m) {
			var btn = document.createElement('button');
			btn.type = 'button';
			btn.className = 'pay-method' + (m.key === state.selected ? ' is-active' : '');
			btn.setAttribute('data-method', m.key);
			var label = m.label;
			if ('balance' === m.key && balance !== undefined && balance !== null) {
				label += '（余额 ¥' + Number(balance).toFixed(2) + '）';
			}
			btn.innerHTML = '<span class="pay-method__icon"><i class="bi ' + iconFor(m.key) + '"></i></span>'
				+ '<span class="pay-method__body"><b>' + escapeHtml(label) + '</b><small>' + methodDesc(m.key) + '</small></span>'
				+ '<span class="pay-method__check"><i class="bi bi-check-lg"></i></span>';
			btn.addEventListener('click', function () {
				if (state.busy) { return; }
				state.selected = m.key;
				Array.prototype.forEach.call(els.methods.querySelectorAll('.pay-method'), function (el) {
					el.classList.toggle('is-active', el.getAttribute('data-method') === state.selected);
				});
				setBusy(false);
			});
			els.methods.appendChild(btn);
		});
		if (!state.methods.length) {
			setMsg('当前没有可用的支付方式，请联系客服。', 'error');
		}
		setBusy(false);
	}
	function methodDesc(key) {
		if ('balance' === key) { return '使用账户余额，立即到账'; }
		if ('alipay' === key) { return '打开支付宝扫码支付'; }
		if ('offline' === key) { return '转账后由客服人工确认'; }
		return '跳转到第三方支付页面';
	}
	function escapeHtml(text) {
		return String(text).replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	}
	function reset() {
		clearPoll();
		state.busy = false;
		state.methods = [];
		state.selected = '';
		els.methods.innerHTML = '';
		els.qrWrap.hidden = true;
		els.qrBox.innerHTML = '';
		els.offline.hidden = true;
		els.offlineNumber.textContent = '';
		setMsg('');
		els.submit.hidden = false;
		els.submit.disabled = true;
		els.submit.textContent = '确认支付';
	}
	function showQr(data) {
		clearPoll();
		els.submit.hidden = true;
		els.qrWrap.hidden = false;
		els.qrBox.innerHTML = '';
		els.qrState.textContent = '等待支付…';
		els.qrState.className = 'pay-qr__state';
		if (window.QRCode) {
			new QRCode(els.qrBox, { text: data.qr, width: 200, height: 200, correctLevel: QRCode.CorrectLevel.M });
		} else {
			els.qrTip.textContent = '二维码组件加载失败，请刷新页面重试。';
		}
		state.poll = setInterval(function () {
			fetch(data.poll_url, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
				.then(function (r) { return r.json(); })
				.then(function (res) {
					if (res && res.paid) {
						clearPoll();
						els.qrState.textContent = '支付成功，正在跳转…';
						els.qrState.className = 'pay-qr__state is-ok';
						success('支付成功');
					}
				})
				.catch(function () {});
		}, 3000);
	}
	function showOffline(data) {
		els.qrWrap.hidden = true;
		els.submit.hidden = true;
		els.offline.hidden = false;
		els.offlineMsg.textContent = data.message || '充值申请已提交，请完成转账后联系客服确认到账。';
		els.offlineNumber.textContent = data.number ? '充值单号：' + data.number : '';
		setMsg('', '');
	}
	function success(text) {
		clearPoll();
		setMsg(text || '支付成功', 'ok');
		els.submit.hidden = true;
		if (typeof state.onPaid === 'function') {
			try { state.onPaid(); } catch (e) {}
		}
		if (state.successUrl) {
			window.setTimeout(function () { window.location.href = state.successUrl; }, 1200);
		}
	}
	function post(url, body) {
		var data = new URLSearchParams();
		Object.keys(body || {}).forEach(function (key) { data.append(key, body[key]); });
		return fetch(url, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
				'X-CSRF-Token': csrf,
				'Accept': 'application/json'
			},
			body: data.toString()
		}).then(function (r) { return r.json().then(function (j) { return { ok: r.ok, data: j }; }); });
	}
	function handle(res) {
		if (!res.ok || !res.data || false === res.data.ok) {
			setMsg((res.data && res.data.message) || '支付发起失败，请稍后重试。', 'error');
			setBusy(false);
			return;
		}
		var data = res.data;
		if ('paid' === data.type) { success(data.message || '支付成功'); return; }
		if ('redirect' === data.type) { setMsg('正在打开支付页面…', 'ok'); window.location.href = data.url; return; }
		if ('qr' === data.type) { showQr(data); return; }
		if ('offline' === data.type) { showOffline(data); return; }
		setMsg(data.message || '支付发起失败，请稍后重试。', 'error');
		setBusy(false);
	}
	els.submit.addEventListener('click', function () {
		if (state.busy || !state.selected) { return; }
		setBusy(true);
		setMsg('正在发起支付…');
		if ('invoice' === state.mode) {
			post(base + '/account/invoices/' + state.invoiceId + '/pay', { method: state.selected, ajax: '1' })
				.then(handle)
				.catch(function () { setMsg('网络异常，请稍后重试。', 'error'); setBusy(false); });
		} else {
			post(base + '/account/recharge', {
				amount: state.amount,
				method: state.selected,
				note: state.note,
				ajax: '1'
			}).then(handle).catch(function () { setMsg('网络异常，请稍后重试。', 'error'); setBusy(false); });
		}
	});
	Array.prototype.forEach.call(document.querySelectorAll('[data-pay-close]'), function (el) {
		el.addEventListener('click', close);
	});
	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape' && modal.classList.contains('is-open')) { close(); }
	});

	Array.prototype.forEach.call(document.querySelectorAll('[data-pay-renew]'), function (form) {
		form.addEventListener('submit', function (event) {
			event.preventDefault();
			var btn = form.querySelector('button[type="submit"]');
			var original = btn ? btn.textContent : '';
			if (btn) { btn.disabled = true; btn.textContent = '正在创建…'; }
			var data = new FormData(form);
			data.append('ajax', '1');
			fetch(form.action, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'X-CSRF-Token': csrf, 'Accept': 'application/json' },
				body: data
			}).then(function (r) { return r.json(); }).then(function (res) {
				if (!res || !res.ok) { throw new Error((res && res.message) || '创建续费账单失败'); }
				window.FubiPay.openInvoice(res.invoice_id, {
					amount: res.amount,
					number: res.invoice_number,
					title: '续费支付',
					successUrl: window.location.href
				});
			}).catch(function (e) {
				if (window.Swal) { Swal.fire({ icon: 'error', title: '续费失败', text: e.message || '请稍后重试' }); }
				else { alert(e.message || '续费失败'); }
			}).then(function () {
				if (btn) { btn.disabled = false; btn.textContent = original; }
			});
		});
	});

	window.FubiPay = {
		openInvoice: function (invoiceId, opts) {
			opts = opts || {};
			reset();
			state.mode = 'invoice';
			state.invoiceId = parseInt(invoiceId, 10) || 0;
			state.successUrl = opts.successUrl || window.location.href;
			state.onPaid = opts.onPaid || null;
			state.amount = Number(opts.amount || 0);
			state.note = '';
			els.title.textContent = opts.title || '订单支付';
			els.number.textContent = opts.number || '';
			els.amount.textContent = state.amount.toFixed(2);
			els.submit.disabled = true;
			setMsg('正在获取支付方式…');
			open();
			fetch(base + '/account/invoices/' + state.invoiceId + '/pay-info', {
				credentials: 'same-origin',
				headers: { 'Accept': 'application/json' }
			}).then(function (r) { return r.json(); }).then(function (data) {
				if (!data || !data.ok) {
					setMsg((data && data.message) || '账单不存在或已失效。', 'error');
					return;
				}
				if (data.paid) { success('账单已支付'); return; }
				var inv = data.invoice || {};
				els.title.textContent = opts.title || inv.title || '订单支付';
				els.number.textContent = inv.number || opts.number || '';
				state.amount = Number(inv.amount || state.amount || 0);
				els.amount.textContent = state.amount.toFixed(2);
				renderMethods(data.methods || [], data.balance);
				setMsg('');
			}).catch(function () {
				setMsg('获取支付方式失败，请刷新页面重试。', 'error');
			});
		},
		openRecharge: function (opts) {
			opts = opts || {};
			reset();
			state.mode = 'recharge';
			state.amount = Number(opts.amount || 0);
			state.note = opts.note || '';
			state.successUrl = opts.successUrl || window.location.href;
			state.onPaid = opts.onPaid || null;
			els.title.textContent = '账户充值';
			els.number.textContent = '';
			els.amount.textContent = state.amount.toFixed(2);
			open();
			renderMethods(opts.methods || [], null);
		},
		close: close
	};
})();
</script>
