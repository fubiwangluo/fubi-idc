<?php
/**
 * 产品与服务页。
 *
 * @var array $product_groups
 * @var array $products
 * @var array $cats
 */
// 展示所有启用分组（包括暂无商品的），避免后台有、前台看不到。
$groupList   = array_values( $product_groups ?? array() );
$activeGroup = $groupList[0]['key'] ?? '';
$user        = $user ?? current_user();
?>
<main class="container py-4">
	<div class="c-card reveal">
		<div class="c-card__head">
			<div>
				<h1 class="h5 fw-bold mb-1"><i class="bi bi-grid-3x3-gap text-primary me-1"></i>产品与服务</h1>
				<p class="text-muted small mb-0">选择分组查看对应产品，点击「立即购买」选择配置后加入购物车。</p>
			</div>
			<span class="badge text-bg-secondary">共 <?php echo count( $products ); ?> 款产品</span>
		</div>
		<div class="c-card__body">
			<?php if ( empty( $groupList ) ) : ?>
				<div class="text-center py-5 text-muted">
					<i class="bi bi-inbox fs-1 d-block mb-2"></i>
					暂无可售商品。
				</div>
			<?php else : ?>
				<?php
				$catIcons  = array( 'ecs' => 'bi-cloud', 'physical' => 'bi-server', 'cdn' => 'bi-globe2', 'kvm' => 'bi-pc-display' );
				$renderCard = static function ( array $p, string $groupName, $user ) : void {
					$soldOut   = 0 === (int) ( $p['stock'] ?? -1 );
					$descLines = product_desc_extra( $p );
					$descPairs = array();
					$descPlain = array();
					foreach ( $descLines as $line ) {
						if ( preg_match( '/^([^：:]{1,14})[：:]\s*(.+)$/u', $line, $m ) ) {
							$descPairs[] = array( 'label' => trim( $m[1] ), 'value' => trim( $m[2] ) );
						} else {
							$descPlain[] = $line;
						}
					}
					$rows  = array_merge( product_spec_map( $p ), $descPairs );
					$stock = (int) ( $p['stock'] ?? -1 );
					?>
					<div class="product-card d-flex flex-column">
						<div class="product-card__top">
							<div class="d-flex justify-content-between align-items-start gap-2">
								<span class="badge bg-primary-subtle text-primary"><?php echo e( $groupName ); ?></span>
								<?php if ( $soldOut ) : ?>
									<span class="product-stock product-stock--out"><i class="bi bi-x-circle"></i>已售罄</span>
								<?php else : ?>
									<span class="product-stock<?php echo $stock >= 0 && $stock <= 5 ? ' product-stock--low' : ''; ?>"><i class="bi bi-box-seam"></i><?php echo e( $stock >= 0 ? ( '库存 ' . $stock ) : '库存充足' ); ?></span>
								<?php endif; ?>
							</div>
							<h3 class="product-card__name"><?php echo e( $p['name'] ); ?></h3>
						</div>
						<?php if ( $rows ) : ?>
							<ul class="product-specs">
								<?php foreach ( $rows as $row ) : ?>
									<li>
										<i class="bi <?php echo e( product_spec_icon( (string) $row['label'] ) ); ?>"></i>
										<?php if ( '' !== (string) $row['label'] ) : ?>
											<span class="product-specs__label"><?php echo e( $row['label'] ); ?></span>
										<?php endif; ?>
										<span class="product-specs__value"><?php echo e( $row['value'] ); ?></span>
									</li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
						<?php if ( $descPlain ) : ?>
							<p class="product-card__desc"><?php echo nl2br( e( implode( "\n", $descPlain ) ) ); ?></p>
						<?php endif; ?>
						<div class="product-card__foot">
							<div><span class="price">¥<?php echo e( money( (float) $p['price'] ) ); ?></span><span class="text-muted small"> /月起</span></div>
							<?php if ( $soldOut ) : ?>
								<button class="btn btn-secondary" type="button" disabled>已售罄</button>
							<?php elseif ( $user ) : ?>
								<button class="btn btn-primary" type="button"
									data-buy="<?php echo (int) $p['id']; ?>"
									data-name="<?php echo e( $p['name'] ); ?>">立即购买 <i class="bi bi-arrow-right ms-1"></i></button>
							<?php else : ?>
								<a class="btn btn-primary" href="<?php echo fubi_url( 'login' ) . '?next=' . rawurlencode( 'product' ); ?>">登录购买</a>
							<?php endif; ?>
						</div>
					</div>
					<?php
				};
				?>
				<div class="c-tabs c-tabs--region mb-3" role="tablist">
					<span class="c-tabs__label"><i class="bi bi-geo-alt"></i>地域</span>
					<?php foreach ( $groupList as $g ) : ?>
						<?php $catIcon = $catIcons[ $g['cat'] ] ?? 'bi-box-seam'; ?>
						<button class="c-tab<?php echo $g['key'] === $activeGroup ? ' active' : ''; ?>" type="button" role="tab" data-group-tab="<?php echo e( $g['key'] ); ?>">
							<i class="bi <?php echo e( $catIcon ); ?>"></i>
							<?php echo e( $g['name'] ); ?>
							<span class="badge rounded-pill"><?php echo count( $g['all_products'] ?? $g['products'] ); ?></span>
						</button>
					<?php endforeach; ?>
				</div>

				<?php foreach ( $groupList as $g ) : ?>
					<?php // 二级分组全部展示（即使暂无商品），点击一级分组即可看到并可切换。 ?>
					<?php $children = array_values( $g['children'] ?? array() ); ?>
					<div data-group-pane="<?php echo e( $g['key'] ); ?>"<?php echo $g['key'] === $activeGroup ? '' : ' hidden'; ?>>
						<?php if ( '' !== trim( (string) ( $g['description'] ?? '' ) ) ) : ?>
							<div class="group-intro"><i class="bi bi-info-circle me-1"></i><?php echo nl2br( e( (string) $g['description'] ) ); ?></div>
						<?php endif; ?>

						<?php if ( empty( $g['products'] ) && empty( $children ) ) : ?>
							<div class="text-center py-5 text-muted">
								<i class="bi bi-inbox fs-1 d-block mb-2"></i>
								该分组暂无商品。
							</div>
						<?php else : ?>
							<?php if ( ! empty( $g['products'] ) ) : ?>
								<?php if ( ! $children ) : ?>
									<div class="c-tabs__label mb-2"><i class="bi bi-box-seam"></i>产品</div>
								<?php endif; ?>
								<div class="product-grid mb-4">
									<?php foreach ( $g['products'] as $p ) : ?>
										<?php $renderCard( $p, (string) $g['name'], $user ); ?>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>

							<?php if ( $children ) : ?>
								<div class="c-tabs c-tabs--sub c-tabs--product mb-3" role="tablist">
									<span class="c-tabs__label"><i class="bi bi-box-seam"></i>产品</span>
									<?php foreach ( $children as $child ) : ?>
										<button class="c-tab<?php echo $child['key'] === $children[0]['key'] ? ' active' : ''; ?>" type="button" role="tab" data-sub-tab="<?php echo e( $child['key'] ); ?>">
											<?php echo e( $child['name'] ); ?><span class="badge rounded-pill"><?php echo count( $child['products'] ); ?></span>
										</button>
									<?php endforeach; ?>
								</div>

								<?php foreach ( $children as $child ) : ?>
									<div data-sub-pane="<?php echo e( $child['key'] ); ?>"<?php echo $child['key'] === $children[0]['key'] ? '' : ' hidden'; ?>>
										<?php if ( '' !== trim( (string) ( $child['description'] ?? '' ) ) ) : ?>
											<div class="group-intro"><i class="bi bi-info-circle me-1"></i><?php echo nl2br( e( (string) $child['description'] ) ); ?></div>
										<?php endif; ?>
										<?php if ( empty( $child['products'] ) ) : ?>
											<div class="region-group__empty">该分组暂无商品。</div>
										<?php else : ?>
											<div class="product-grid">
												<?php foreach ( $child['products'] as $p ) : ?>
													<?php $renderCard( $p, (string) $child['name'], $user ); ?>
												<?php endforeach; ?>
											</div>
										<?php endif; ?>
									</div>
								<?php endforeach; ?>
							<?php endif; ?>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			<?php endif; ?>
		</div>
	</div>

	<div class="row g-3 mt-1">
		<div class="col-md-4">
			<div class="c-card reveal h-100 p-3 d-flex align-items-center gap-3">
				<span class="stat-icon"><i class="bi bi-headset"></i></span>
				<div><div class="fw-semibold">7×24 全天候服务</div><div class="text-muted small">售前售后随时响应</div></div>
			</div>
		</div>
		<div class="col-md-4">
			<div class="c-card reveal h-100 p-3 d-flex align-items-center gap-3">
				<span class="stat-icon"><i class="bi bi-lightning-charge"></i></span>
				<div><div class="fw-semibold">秒级交付</div><div class="text-muted small">支付后自动开通</div></div>
			</div>
		</div>
		<div class="col-md-4">
			<div class="c-card reveal h-100 p-3 d-flex align-items-center gap-3">
				<span class="stat-icon"><i class="bi bi-shield-check"></i></span>
				<div><div class="fw-semibold">安全稳定</div><div class="text-muted small">多节点冗余与防护</div></div>
			</div>
		</div>
	</div>
</main>

<div class="modal fade" id="buyModal" tabindex="-1" aria-hidden="true">
	<div class="modal-dialog modal-lg modal-dialog-scrollable modal-dialog-centered">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title"><i class="bi bi-sliders text-primary me-1"></i><span id="buyName">选择配置</span></h5>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="关闭"></button>
			</div>
			<div class="modal-body">
				<div id="buyLoading" class="text-center text-muted py-5">
					<span class="spinner-border spinner-border-sm me-2"></span>正在加载配置…
				</div>
				<form id="buyForm" hidden>
					<div class="row g-3">
						<div class="col-md-6">
							<label class="form-label" for="buyCycle">计费周期</label>
							<select class="form-select" id="buyCycle" name="cycle"></select>
						</div>
						<div class="col-12" id="buyOptions"></div>
						<div class="col-md-6" id="buyHostWrap" hidden>
							<label class="form-label" for="buyHost">主机名</label>
							<input class="form-control" id="buyHost" name="host" autocomplete="off">
							<div class="form-text" id="buyHostHint"></div>
						</div>
						<div class="col-md-6" id="buyPassWrap" hidden>
							<label class="form-label" for="buyPass">主机密码</label>
							<input class="form-control" id="buyPass" name="password">
						</div>
					</div>
					<div class="buy-summary">
						<div>
							<div class="small text-muted">应付金额</div>
							<div class="buy-summary__amount" id="buyAmount">—</div>
						</div>
						<div class="small text-muted text-end" id="buyHint">价格按当前配置实时计算</div>
					</div>
				</form>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-light me-auto" data-bs-dismiss="modal">取消</button>
				<button type="button" class="btn btn-outline-primary" id="buyCart" disabled><i class="bi bi-cart-plus me-1"></i>加入购物车</button>
				<button type="button" class="btn btn-primary" id="buyConfirm" disabled>立即购买 <i class="bi bi-arrow-right ms-1"></i></button>
			</div>
		</div>
	</div>
</div>

<script>
window.addEventListener('DOMContentLoaded', function () {
	var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var tabs  = document.querySelectorAll('[data-group-tab]');
	var panes = document.querySelectorAll('[data-group-pane]');

	function show(key) {
		Array.prototype.forEach.call(tabs, function (tab) {
			tab.classList.toggle('active', tab.getAttribute('data-group-tab') === key);
		});
		Array.prototype.forEach.call(panes, function (pane) {
			pane.hidden = pane.getAttribute('data-group-pane') !== key;
		});
	}
	Array.prototype.forEach.call(tabs, function (tab) {
		tab.addEventListener('click', function () { show(tab.getAttribute('data-group-tab')); });
	});
	var active = document.querySelector('[data-group-tab].active');
	if (active) { show(active.getAttribute('data-group-tab')); }

	// 二级分组：每个一级面板内部独立切换。
	Array.prototype.forEach.call(panes, function (pane) {
		var subTabs  = pane.querySelectorAll('[data-sub-tab]');
		var subPanes = pane.querySelectorAll('[data-sub-pane]');
		if (!subTabs.length) { return; }
		function showSub(key) {
			Array.prototype.forEach.call(subTabs, function (t) {
				t.classList.toggle('active', t.getAttribute('data-sub-tab') === key);
			});
			Array.prototype.forEach.call(subPanes, function (sp) {
				sp.hidden = sp.getAttribute('data-sub-pane') !== key;
			});
		}
		Array.prototype.forEach.call(subTabs, function (t) {
			t.addEventListener('click', function () { showSub(t.getAttribute('data-sub-tab')); });
		});
		// 默认显示第一个二级分组，不再提供「全部」。
		showSub(subTabs[0].getAttribute('data-sub-tab'));
	});

	var csrfMeta = document.querySelector('meta[name="csrf-token"]');
	var csrf = csrfMeta ? csrfMeta.getAttribute('content') : '';
	var apiMeta = document.querySelector('meta[name="api-base"]');
	var apiBase = apiMeta ? apiMeta.getAttribute('content') : '/api';

	var modalEl = document.getElementById('buyModal');
	var bsModal = modalEl && window.bootstrap ? new bootstrap.Modal(modalEl) : null;
		var state = { id: 0, timer: null, hide: [], recommendDc: 0 };

	function money(v) { return '¥' + (Math.round(parseFloat(v || 0) * 100) / 100).toFixed(2); }
	function esc(v) {
		return String(v === null || v === undefined ? '' : v)
			.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;').replace(/'/g, '&#39;');
	}

	function renderOptions(opts) {
		var box = document.getElementById('buyOptions');
		box.innerHTML = '<div class="row g-3" id="buyOptionsRow"></div>';
		var row = document.getElementById('buyOptionsRow');
		state.hide = opts.hide || [];
		state.recommendDc = 0;
		var modeCount = { custom: 0, recommend: 0 };
		(opts.options || []).forEach(function (o) {
			if (state.hide.indexOf(o.id) !== -1) { return; }
			if (o.mode === 'custom') { modeCount.custom++; }
			if (o.mode === 'recommend') { modeCount.recommend++; }
			var wrap = document.createElement('div');
			wrap.className = o.kind === 'disks' ? 'col-12' : 'col-md-6';
			if (o.mode) { wrap.setAttribute('data-mode', o.mode); }
			var label = '<label class="form-label">' + esc(o.name) + '</label>';
			if (o.kind === 'quantity') {
				var min = o.min === '' || o.min === null ? 0 : Number(o.min);
				var max = o.max === '' || o.max === null ? 0 : Number(o.max);
				var hint = '范围 ' + min + (max > 0 ? '–' + max : ' 起') + (o.unit ? ' ' + o.unit : '') +
					(o.step && Number(o.step) > 1 ? '，步长 ' + o.step : '');
				wrap.innerHTML = label + '<input class="form-control buy-cfg" type="number"' +
					' data-id="' + esc(o.id) + '" data-min="' + min + '" data-max="' + max + '" data-step="' + (Number(o.step) || 1) + '"' +
					' value="' + esc(o.default || min) + '" min="' + min + '"' + (max > 0 ? ' max="' + max + '"' : '') +
					' step="' + (Number(o.step) || 1) + '">' +
					'<div class="form-text">' + esc(hint) + '</div>';
				row.appendChild(wrap);
				return;
			}
			if (o.kind === 'disks') {
				wrap.innerHTML = label +
					'<div class="disk-rows" data-disk-rows="' + esc(o.id) + '"></div>' +
					'<button type="button" class="btn btn-sm btn-outline-primary mt-2" data-add-disk="' + esc(o.id) + '">' +
					'<i class="bi bi-plus-lg me-1"></i>添加数据盘</button>' +
					'<div class="form-text">' + esc(o.notes || '') + (Number(o.max) > 0 ? '，最多 ' + Number(o.max) + ' 块' : '') + '</div>';
				row.appendChild(wrap);
				state.diskOptions = state.diskOptions || {};
				state.diskOptions[o.id] = o;
				wrap.querySelector('[data-add-disk]').addEventListener('click', function () { addDiskRow(o.id); });
				return;
			}
			if (o.kind === 'network') {
				var netHtml = label + '<select class="form-select buy-cfg" data-id="' + esc(o.id) + '">';
				(o.subs || []).forEach(function (s) {
					netHtml += '<option value="' + esc(s.id) + '"' + (String(s.id) === String(o.default) ? ' selected' : '') + '>' + esc(s.name) + '</option>';
				});
				netHtml += '</select><div class="vpc-fields mt-2" hidden>' +
					'<input class="form-control buy-cfg mb-2" data-id="vpc_name" placeholder="VPC 名称（可选，留空自动生成）">' +
					'<input class="form-control buy-cfg" data-id="vpc_ips" placeholder="VPC 网段，如 10.0.0.0/24（可选）">' +
					'</div><div class="form-text">' + esc(o.notes || '') + '</div>';
				wrap.innerHTML = netHtml;
				row.appendChild(wrap);
				var netSel = wrap.querySelector('select');
				var vpcBox = wrap.querySelector('.vpc-fields');
				function syncVpc() { vpcBox.hidden = netSel.value !== 'vpc'; }
				netSel.addEventListener('change', function () { syncVpc(); requestQuote(); });
				syncVpc();
				return;
			}
			var subs = o.subs || [];
			if (!subs.length) {
				wrap.innerHTML = label + '<input class="form-control buy-cfg" type="text" data-id="' + esc(o.id) + '" placeholder="' + esc(o.notes || '') + '">';
				row.appendChild(wrap);
				return;
			}
			var html = label + '<select class="form-select buy-cfg" data-id="' + esc(o.id) + '">';
			var lastGroup = null;
			subs.forEach(function (s) {
				if (o.kind === 'grouped' && s.group && s.group !== lastGroup) {
					if (lastGroup !== null) { html += '</optgroup>'; }
					html += '<optgroup label="' + esc(s.group) + '">';
					lastGroup = s.group;
				}
				html += '<option value="' + esc(s.id) + '"' +
					(s.dc ? ' data-dc="' + esc(s.dc) + '"' : '') +
					(String(s.id) === String(o.default) ? ' selected' : '') + '>' + esc(s.name) + '</option>';
			});
			if (lastGroup !== null) { html += '</optgroup>'; }
			html += '</select>';
			if (o.notes) { html += '<div class="form-text">' + esc(o.notes) + '</div>'; }
			wrap.innerHTML = html;
			row.appendChild(wrap);
			if (o.id === 'recommend_config_id') {
				var recSel = wrap.querySelector('select');
				function syncRecommend() {
					var opt = recSel.options[recSel.selectedIndex];
					state.recommendDc = opt ? parseInt(opt.getAttribute('data-dc'), 10) || 0 : 0;
				}
				recSel.addEventListener('change', function () { syncRecommend(); requestQuote(); });
				syncRecommend();
			}
		});

		// 同时存在自定义配置和套餐时，提供「配置方式」切换。
		if (modeCount.custom > 0 && modeCount.recommend > 0) {
			var modeWrap = document.createElement('div');
			modeWrap.className = 'col-12';
			modeWrap.innerHTML = '<label class="form-label">配置方式</label>' +
				'<select class="form-select" id="buyConfigMode">' +
				'<option value="custom">自定义配置</option><option value="recommend">套餐</option></select>' +
				'<div class="form-text">选择套餐后，CPU/内存/系统盘/带宽按套餐固定</div>';
			row.insertBefore(modeWrap, row.firstChild);
			var modeSel = document.getElementById('buyConfigMode');
			function applyMode(mode) {
				Array.prototype.forEach.call(row.querySelectorAll('[data-mode]'), function (w) {
					var m = w.getAttribute('data-mode');
					var hide = (mode === 'custom' && m === 'recommend') || (mode === 'recommend' && m === 'custom');
					w.hidden = hide;
					Array.prototype.forEach.call(w.querySelectorAll('select, input, button'), function (el) {
						el.disabled = hide;
					});
				});
			}
			modeSel.addEventListener('change', function () {
				applyMode(modeSel.value);
				requestQuote();
			});
			applyMode('custom');
		}
	}

	function addDiskRow(key) {
		var o = (state.diskOptions || {})[key];
		var box = document.querySelector('[data-disk-rows="' + key + '"]');
		if (!o || !box) { return; }
		var max = Number(o.max) || 0;
		if (max > 0 && box.querySelectorAll('.disk-row').length >= max) {
			document.getElementById('buyHint').textContent = '最多添加 ' + max + ' 块数据盘';
			return;
		}
		var rowEl = document.createElement('div');
		rowEl.className = 'disk-row d-flex gap-2 mb-2';
		var html = '<select class="form-select disk-select">';
		var lastGroup = null;
		(o.subs || []).forEach(function (s, idx) {
			if (s.group && s.group !== lastGroup) {
				if (lastGroup !== null) { html += '</optgroup>'; }
				html += '<optgroup label="' + esc(s.group) + '">';
				lastGroup = s.group;
			}
			html += '<option value="' + esc(s.id) + '"' + (idx === 0 ? ' selected' : '') + '>' + esc(s.name) + '</option>';
		});
		if (lastGroup !== null) { html += '</optgroup>'; }
		html += '</select><button type="button" class="btn btn-outline-danger" data-remove-disk="1"><i class="bi bi-x-lg"></i></button>';
		rowEl.innerHTML = html;
		box.appendChild(rowEl);
		rowEl.querySelector('[data-remove-disk]').addEventListener('click', function () {
			rowEl.remove();
			requestQuote();
		});
		rowEl.querySelector('select').addEventListener('change', requestQuote);
		requestQuote();
	}

	function collect() {
		var cfg = {};
		Array.prototype.forEach.call(document.querySelectorAll('.buy-cfg'), function (el) {
			if (el.disabled) { return; }
			if ('' !== el.value) { cfg[el.getAttribute('data-id')] = el.value; }
		});
		// 多数据盘：把选中的磁盘对象序列化为 JSON 数组。
		Array.prototype.forEach.call(document.querySelectorAll('[data-disk-rows]'), function (box) {
			var list = [];
			Array.prototype.forEach.call(box.querySelectorAll('.disk-select'), function (sel) {
				try { list.push(JSON.parse(sel.value)); } catch (e) {}
			});
			if (list.length) { cfg[box.getAttribute('data-disk-rows')] = JSON.stringify(list); }
			else { delete cfg[box.getAttribute('data-disk-rows')]; }
		});
		// 非 VPC 时不要提交 VPC 名称/网段。
		var netSel = document.querySelector('select.buy-cfg[data-id="network_type"]');
		if (!netSel || netSel.value !== 'vpc') {
			delete cfg.vpc_name;
			delete cfg.vpc_ips;
		}
		// 套餐模式隐藏了数据中心，提交套餐自带的数据中心供 VPC 创建使用。
		if (cfg.recommend_config_id && !cfg.data_center_id && state.recommendDc) {
			cfg.data_center_id = String(state.recommendDc);
		}
		return {
			cycle: document.getElementById('buyCycle').value,
			qty: 1,
			config_options: cfg,
			host: document.getElementById('buyHost').value || '',
			password: document.getElementById('buyPass').value || ''
		};
	}

	function hostPattern() {
		var map = {
			number: '0-9',
			upper: 'A-Z',
			lower: 'a-z',
			special: '\\-_'
		};
		var chars = (state.hostAllow || ['number']).map(function (x) { return map[x] || ''; }).join('');
		if (!chars) { chars = '0-9'; }
		var prefix = (state.hostPrefix || '').replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
		return new RegExp('^' + prefix + '[' + chars + ']{' + (state.hostLength || 12) + '}$');
	}
	function validateHost() {
		var input = document.getElementById('buyHost');
		if (document.getElementById('buyHostWrap').hidden) { return true; }
		var ok = hostPattern().test(input.value.trim());
		input.classList.toggle('is-invalid', !ok);
		return ok;
	}

	function instantEstimate() {
		var sel = document.getElementById('buyCycle');
		if (!sel || !sel.options.length) { return; }
		var opt = sel.options[sel.selectedIndex];
		var label = opt ? opt.textContent : '';
		var m = label.match(/（(¥[0-9.]+)）/);
		if (m) {
			document.getElementById('buyAmount').textContent = m[1];
			document.getElementById('buyHint').textContent = '基础价格，正在核对配置加价…';
		}
	}

	function requestQuote() {
		if (!state.id) { return; }
		clearTimeout(state.timer);
		instantEstimate();
		state.timer = setTimeout(function () {
			var payload = collect();
			var hint = document.getElementById('buyHint');
			hint.textContent = '正在计算价格…';
			fetch(apiBase + '/products/' + state.id + '/quote', {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf, 'Accept': 'application/json' },
				body: JSON.stringify(payload)
			}).then(function (r) { return r.json(); }).then(function (res) {
				if (res && res.ok) {
					document.getElementById('buyAmount').textContent = money(res.local_total || res.local_unit_total);
					hint.textContent = res.source === 'upstream' ? '实时报价' : '按已存周期价计算';
				} else {
					document.getElementById('buyAmount').textContent = '—';
					hint.textContent = (res && res.msg) || '暂时无法获取价格';
				}
			}).catch(function () { hint.textContent = '价格获取失败'; });
		}, 260);
	}

	Array.prototype.forEach.call(document.querySelectorAll('[data-buy]'), function (btn) {
		btn.addEventListener('click', function () {
			state.id = parseInt(btn.getAttribute('data-buy'), 10) || 0;
			document.getElementById('buyName').textContent = btn.getAttribute('data-name') || '选择配置';
			document.getElementById('buyLoading').hidden = false;
			document.getElementById('buyForm').hidden = true;
			document.getElementById('buyConfirm').disabled = true;
			document.getElementById('buyCart').disabled = true;
			document.getElementById('buyAmount').textContent = '—';
			if (bsModal) { bsModal.show(); }

			fetch(apiBase + '/products/' + state.id + '/options', { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
				.then(function (r) { return r.json(); })
				.then(function (res) {
					var opts = res && res.options ? res.options : {};

					var cycleSel = document.getElementById('buyCycle');
					cycleSel.innerHTML = '';
					(opts.cycles || []).forEach(function (c) {
						var opt = document.createElement('option');
						opt.value = c.billingcycle;
						opt.textContent = c.label + '（' + money(c.local_total) + '）';
						cycleSel.appendChild(opt);
					});

					renderOptions(opts);

					var host = opts.host || {};
					var hostWrap = document.getElementById('buyHostWrap');
					var hostInput = document.getElementById('buyHost');
					var hostHint = document.getElementById('buyHostHint');
					if (String(host.show) === '1') {
						hostWrap.hidden = false;
						hostInput.value = host.host || '';
						state.hostPrefix = String(host.prefix || '');
						state.hostAllow = (host.allow || ['number']).map(function (x) { return String(x).toLowerCase(); });
						state.hostLength = parseInt(host.length, 10) || 12;
						var allowText = state.hostAllow.map(function (x) {
							return { number: '数字', upper: '大写字母', lower: '小写字母', special: '_-' }[x] || x;
						}).join('、');
						hostHint.textContent = '前缀 ' + (state.hostPrefix || '无') + '，允许 ' + allowText + '，长度 ' + state.hostLength;
						validateHost();
					} else {
						hostWrap.hidden = true;
						hostInput.value = '';
						hostHint.textContent = '';
						state.hostPrefix = '';
					}

					var pass = opts.password || {};
					var passWrap = document.getElementById('buyPassWrap');
					var passInput = document.getElementById('buyPass');
					if (String(pass.show) === '1') {
						passWrap.hidden = false;
						passInput.value = pass.password || '';
					} else {
						passWrap.hidden = true;
						passInput.value = '';
					}

					document.getElementById('buyLoading').hidden = true;
					document.getElementById('buyForm').hidden = false;
					document.getElementById('buyConfirm').disabled = false;
					document.getElementById('buyCart').disabled = false;
					requestQuote();
				})
				.catch(function () {
					document.getElementById('buyLoading').textContent = '配置加载失败，请刷新页面重试。';
				});
		});
	});

	// 数量型配置：越界自动收敛到上下游允许的范围。
	function clampQuantity(el) {
		if (!el.classList.contains('buy-cfg') || !el.hasAttribute('data-min')) { return; }
		var min = Number(el.getAttribute('data-min')) || 0;
		var max = Number(el.getAttribute('data-max')) || 0;
		var step = Number(el.getAttribute('data-step')) || 1;
		var v = Number(el.value);
		if (!isFinite(v)) { v = min; }
		if (max > 0 && v > max) { v = max; }
		if (v < min) { v = min; }
		if (step > 0) { v = min + Math.floor((v - min) / step + 0.00001) * step; }
		el.value = String(v);
	}
	document.getElementById('buyForm').addEventListener('change', function (e) {
		clampQuantity(e.target);
		requestQuote();
	});
	document.getElementById('buyForm').addEventListener('input', function (e) {
		if (e.target.type === 'number') { clampQuantity(e.target); }
		if (e.target.id === 'buyHost') {
			var ok = validateHost();
			document.getElementById('buyConfirm').disabled = !ok;
			document.getElementById('buyCart').disabled = !ok;
			return;
		}
		requestQuote();
	});

	function submitAdd(btn, mode) {
		if (!validateHost()) {
			document.getElementById('buyHint').textContent = '主机名不符合规则，请检查';
			document.getElementById('buyHost').focus();
			return;
		}
		var payload = collect();
		payload.product_id = state.id;
		var confirmBtn = document.getElementById('buyConfirm');
		var cartBtn = document.getElementById('buyCart');
		var original = btn.innerHTML;
		confirmBtn.disabled = true;
		cartBtn.disabled = true;
		btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>处理中';
		fetch(apiBase + '/cart/add', {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf, 'Accept': 'application/json' },
			body: JSON.stringify(payload)
		}).then(function (r) { return r.json().then(function (j) { return { ok: r.ok, data: j }; }); })
			.then(function (res) {
				if (!res.ok) { throw new Error((res.data && res.data.message) || '操作失败'); }
				if (mode === 'buy') {
					window.location.href = <?php echo json_encode( fubi_url( 'cart' ) ); ?>;
					return;
				}
				document.getElementById('buyHint').textContent = '已加入购物车';
				var badge = document.querySelector('.site-nav .badge.bg-primary');
				if (badge && res.data && res.data.count !== undefined) {
					badge.textContent = res.data.count;
					badge.style.display = '';
				}
				if (bsModal) { setTimeout(function () { bsModal.hide(); }, 600); }
			})
			.catch(function (e) {
				buttonReset();
				document.getElementById('buyHint').textContent = e.message;
			})
			.then(function () {
				buttonReset();
			});
		function buttonReset() {
			confirmBtn.disabled = false;
			cartBtn.disabled = false;
			btn.innerHTML = original;
		}
	}

	document.getElementById('buyConfirm').addEventListener('click', function () {
		submitAdd(this, 'buy');
	});
	document.getElementById('buyCart').addEventListener('click', function () {
		submitAdd(this, 'cart');
	});

	if (window.gsap && window.ScrollTrigger && !reduceMotion) {
		gsap.registerPlugin(ScrollTrigger);
		gsap.set('.reveal', { y: 20, opacity: 0 });
		ScrollTrigger.batch('.reveal', {
			start: 'top 90%', once: true,
			onEnter: function (batch) {
				gsap.fromTo(batch, { y: 20, opacity: 0 }, { y: 0, opacity: 1, duration: .5, stagger: .06, ease: 'power2.out' });
			}
		});
	}
});
</script>
