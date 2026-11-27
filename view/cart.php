<?php
/**
 * 购物车（新版布局）。
 *
 * @var array  $rows
 * @var int    $count
 * @var string $total
 * @var string $balance
 */
$user = current_user();
$cyc  = cycles();
?>
<main class="container py-4">
	<div class="c-card mb-3 reveal">
		<div class="c-card__head">
			<div>
				<h1 class="h5 fw-bold mb-1"><i class="bi bi-cart3 text-primary me-1"></i>购物车</h1>
				<p class="text-muted small mb-0">共 <?php echo (int) $count; ?> 件商品。结算后按所选配置自动提交上游开通。</p>
			</div>
			<a class="btn btn-sm btn-light" href="<?php echo fubi_url( 'product' ); ?>">继续选购</a>
		</div>
	</div>

	<?php if ( empty( $rows ) ) : ?>
		<div class="c-card p-5 text-center text-muted reveal">
			<i class="bi bi-cart-x fs-1 d-block mb-2"></i>
			<div class="fw-semibold text-dark mb-1">购物车是空的</div>
			<p class="small mb-3">先挑选一台服务器吧。</p>
			<a class="btn btn-primary px-4" href="<?php echo fubi_url( 'product' ); ?>">去选购 <i class="bi bi-arrow-right ms-1"></i></a>
		</div>
	<?php else : ?>
		<div class="row g-3">
			<div class="col-lg-8">
				<div class="d-grid gap-3">
					<?php foreach ( $rows as $row ) : ?>
						<?php
						$summary  = (array) ( $row['config_summary'] ?? [] );
						$cfgCount = count( (array) ( $row['config_options'] ?? [] ) );
						$cycleZh  = $cyc[ $row['cycle'] ][0] ?? $row['cycle'];
						$qty      = max( 1, (int) $row['qty'] );
						$unit     = (float) $row['unit_total'];
						?>
						<div class="c-card p-3 p-lg-4 reveal" data-key="<?php echo e( $row['key'] ); ?>" data-unit="<?php echo e( number_format( $unit, 2, '.', '' ) ); ?>">
							<div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3">
								<div>
									<h2 class="h6 fw-bold mb-1"><?php echo e( $row['name'] ); ?></h2>
									<span class="badge bg-primary-subtle text-primary"><?php echo e( $cycleZh ); ?> · <?php echo (int) $row['months']; ?> 个月</span>
								</div>
								<button class="btn btn-sm btn-light text-danger" type="button" data-remove><i class="bi bi-trash me-1"></i>移除</button>
							</div>

							<div class="row g-3">
								<div class="col-md-7">
									<div class="small text-muted mb-1">配置明细</div>
									<?php if ( $summary ) : ?>
										<dl class="row g-1 mb-0 small">
											<?php foreach ( $summary as $cfg ) : ?>
												<div class="col-6 d-flex gap-1">
													<dt class="fw-normal text-muted mb-0"><?php echo e( $cfg['label'] ?: '配置' ); ?></dt>
													<dd class="mb-0"><?php echo e( $cfg['value'] ); ?></dd>
												</div>
											<?php endforeach; ?>
										</dl>
									<?php elseif ( $cfgCount > 0 ) : ?>
										<p class="small text-muted mb-0">已保存 <?php echo (int) $cfgCount; ?> 项配置</p>
									<?php else : ?>
										<p class="small text-muted mb-0">使用商品默认配置</p>
									<?php endif; ?>

									<?php if ( '' !== (string) $row['host'] || '' !== (string) $row['password'] ) : ?>
										<div class="small text-muted mt-2">
											<?php if ( '' !== (string) $row['host'] ) : ?>主机名：<?php echo e( $row['host'] ); ?><?php endif; ?>
											<?php if ( '' !== (string) $row['password'] ) : ?> · 密码：<?php echo e( str_repeat( '•', 8 ) ); ?><?php endif; ?>
										</div>
									<?php endif; ?>
								</div>

								<div class="col-md-5">
									<div class="d-flex align-items-end justify-content-between gap-2">
										<div>
											<div class="small text-muted">小计</div>
											<div class="fs-5 fw-bold text-primary" data-line-total>&yen;<?php echo e( number_format( $unit * $qty, 2, '.', '' ) ); ?></div>
											<div class="small text-muted" data-line-note>&yen;<?php echo e( number_format( $unit, 2, '.', '' ) ); ?> × <?php echo $qty; ?></div>
										</div>
										<div class="input-group input-group-sm" style="width:130px">
											<button class="btn btn-outline-secondary" type="button" data-qty="-1">−</button>
											<input class="form-control text-center" type="number" min="1" max="20" value="<?php echo $qty; ?>" data-qty-input>
											<button class="btn btn-outline-secondary" type="button" data-qty="1">+</button>
										</div>
									</div>
								</div>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
			</div>

			<div class="col-lg-4">
				<div class="c-card p-4 reveal" style="position:sticky;top:84px">
					<h2 class="h6 fw-bold mb-3">结算</h2>
					<div class="d-flex justify-content-between small mb-2"><span class="text-muted">商品件数</span><b data-sum-count><?php echo (int) $count; ?> 件</b></div>
					<div class="d-flex justify-content-between small mb-2"><span class="text-muted">订单金额</span><b id="ct-total" class="text-primary">&yen;<?php echo e( $total ); ?></b></div>
					<div class="ct-coupon mb-3">
						<div class="d-flex gap-2">
							<input class="form-control form-control-sm" id="ct-coupon-code" type="text" placeholder="输入优惠码" autocomplete="off">
							<button class="btn btn-sm btn-outline-primary" type="button" id="ct-coupon-apply">使用</button>
						</div>
						<p class="small mb-0 mt-1" id="ct-coupon-msg"></p>
						<div class="d-flex justify-content-between small mt-1" id="ct-discount-row" hidden><span class="text-muted">优惠</span><b class="text-success">-&yen;<span id="ct-discount">0.00</span></b></div>
					</div>
					<div class="d-flex justify-content-between small mb-3"><span class="text-muted">账户余额</span><b>&yen;<?php echo e( $balance ); ?></b></div>
					<p class="small text-muted">支持余额支付、支付宝扫码或第三方支付，支付成功后自动开通。</p>
					<?php if ( $user ) : ?>
						<button class="btn btn-primary w-100" type="button" id="ct-checkout">去支付</button>
					<?php else : ?>
						<a class="btn btn-primary w-100" href="<?php echo fubi_url( 'login' ) . '?next=' . rawurlencode( 'cart' ); ?>">登录后结算</a>
					<?php endif; ?>
					<p class="small mt-2 mb-0" id="ct-msg"></p>
				</div>
			</div>
		</div>
	<?php endif; ?>
</main>

<script>
(function () {
	var csrf = <?php echo json_encode( csrf_token() ); ?>;
	var api  = <?php echo json_encode( fubi_url( 'api' ) ); ?>;
	var msgEl = document.getElementById('ct-msg');
	var couponInput = document.getElementById('ct-coupon-code');
	var couponBtn = document.getElementById('ct-coupon-apply');
	var couponMsg = document.getElementById('ct-coupon-msg');
	var discountRow = document.getElementById('ct-discount-row');
	var discountEl = document.getElementById('ct-discount');
	var couponCode = '';
	var cartTotal = parseFloat(<?php echo json_encode( (float) $total ); ?>) || 0;
	function setCouponMessage(text, ok) {
		if (!couponMsg) { return; }
		couponMsg.textContent = text || '';
		couponMsg.className = 'small mb-0 mt-1 ' + (ok ? 'text-success' : 'text-danger');
	}
	function resetCoupon(message) {
		couponCode = '';
		if (discountRow) { discountRow.hidden = true; }
		if (discountEl) { discountEl.textContent = '0.00'; }
		var totalEl = document.getElementById('ct-total');
		if (totalEl) { totalEl.textContent = money(cartTotal); }
		if (message) { setCouponMessage(message, false); }
	}
	if (couponBtn && couponInput) {
		couponBtn.addEventListener('click', function () {
			var code = couponInput.value.trim();
			if (!code) { setCouponMessage('请输入优惠码。', false); return; }
			couponBtn.disabled = true;
			setCouponMessage('正在校验…', true);
			post('/coupon/validate', { coupon_code: code }).then(function (res) {
				if (!res.ok || !res.data || !res.data.ok) {
					throw new Error((res.data && res.data.message) || '优惠码不可用');
				}
				couponCode = res.data.code || code.toUpperCase();
				if (discountEl) { discountEl.textContent = money(res.data.discount).replace('¥', ''); }
				if (discountRow) { discountRow.hidden = false; }
				var totalEl = document.getElementById('ct-total');
				if (totalEl) { totalEl.textContent = money(res.data.total); }
				setCouponMessage(res.data.message || '优惠码已应用', true);
			}).catch(function (e) {
				resetCoupon(e.message || '优惠码不可用');
			}).then(function () {
				couponBtn.disabled = false;
			});
		});
	}

	function post(path, body) {
		return fetch(api + path, {
			method: 'POST',
			headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
			credentials: 'same-origin',
			body: JSON.stringify(body)
		}).then(function (r) { return r.json().then(function (j) { return { ok: r.ok, data: j }; }); });
	}
	function money(n) { return '¥' + (Math.round(n * 100) / 100).toFixed(2); }
	function updateBadge(count) {
		var sumCount = document.querySelector('[data-sum-count]');
		if (sumCount && count !== undefined) { sumCount.textContent = count + ' 件'; }
		var navBadge = document.querySelector('.site-nav .badge.bg-primary');
		if (navBadge && count !== undefined) {
			navBadge.textContent = count;
			navBadge.style.display = count > 0 ? '' : 'none';
		}
	}

	Array.prototype.forEach.call(document.querySelectorAll('[data-key]'), function (item) {
		if (!item.hasAttribute('data-unit')) { return; }
		var key = item.getAttribute('data-key');
		var unit = parseFloat(item.getAttribute('data-unit')) || 0;
		var input = item.querySelector('[data-qty-input]');

		function paint(qty) {
			var totalEl = item.querySelector('[data-line-total]');
			var noteEl = item.querySelector('[data-line-note]');
			if (totalEl) { totalEl.textContent = money(unit * qty); }
			if (noteEl) { noteEl.textContent = money(unit) + ' × ' + qty; }
		}

		function apply(qty) {
			qty = Math.max(1, Math.min(20, qty));
			input.value = qty;
			post('/cart/qty', { key: key, qty: qty }).then(function (res) {
				if (res.data && res.data.ok) {
					paint(qty);
					cartTotal = Number(res.data.total) || 0;
					if (couponCode) {
						resetCoupon('购物车已变化，请重新使用优惠码。');
					} else {
						var totalEl = document.getElementById('ct-total');
						if (totalEl) { totalEl.textContent = money(cartTotal); }
					}
					updateBadge(res.data.count);
				}
			});
		}

		Array.prototype.forEach.call(item.querySelectorAll('[data-qty]'), function (btn) {
			btn.addEventListener('click', function () {
				apply((parseInt(input.value, 10) || 1) + parseInt(btn.getAttribute('data-qty'), 10));
			});
		});
		input.addEventListener('change', function () { apply(parseInt(input.value, 10) || 1); });

		var rm = item.querySelector('[data-remove]');
		if (rm) {
			rm.addEventListener('click', function () {
				post('/cart/remove', { key: key }).then(function () { window.location.reload(); });
			});
		}
	});

	var checkout = document.getElementById('ct-checkout');
	if (checkout) {
		checkout.addEventListener('click', function () {
			checkout.disabled = true;
			msgEl.className = 'small mt-2 mb-0 text-muted';
			msgEl.textContent = '正在创建订单…';
			post('/cart/checkout', { coupon_code: couponCode }).then(function (res) {
				if (!res.ok) {
					if (res.data && res.data.code === 'legal_consent' && res.data.url) {
						window.location.href = res.data.url;
						return;
					}
					throw new Error(res.data.message || '结算失败');
				}
				msgEl.textContent = '订单已创建，请选择支付方式。';
				if (window.FubiPay) {
					window.FubiPay.openInvoice(res.data.invoice_id, {
						amount: res.data.amount,
						number: res.data.invoice_number,
						title: '订单支付',
						successUrl: <?php echo json_encode( fubi_url( 'account/services' ) ); ?>,
						onPaid: function () {
							fetch(api + '/cart/clear', {
								method: 'POST',
								credentials: 'same-origin',
								keepalive: true,
								headers: { 'X-CSRF-Token': csrf }
							});
						}
					});
				} else {
					window.location.href = <?php echo json_encode( fubi_url( 'account/invoices' ) ); ?> + '?pay_invoice=' + res.data.invoice_id;
				}
			}).catch(function (e) {
				msgEl.className = 'small mt-2 mb-0 text-danger';
				msgEl.textContent = e.message;
			}).then(function () {
				checkout.disabled = false;
			});
		});
	}
})();
</script>
