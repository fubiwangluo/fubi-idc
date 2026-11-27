<?php
/**
 * 批量上架商品（壳）：所有操作走 AJAX，局部刷新左右栏与分组列表。
 *
 * @var array       $suppliers
 * @var int         $supplier_id
 * @var array|null  $catalog
 * @var array       $shelved
 * @var array       $local_groups
 * @var array       $cats
 * @var bool        $can_manage
 */
?>
<?php include __DIR__ . '/partials/catalog-tabs.php'; ?>

<div class="d-flex align-items-start justify-content-between flex-wrap gap-3 mb-3">
	<div>
		<h2 class="h5 mb-1">批量上架商品</h2>
		<p class="text-muted small mb-0">先从上游拉取商品目录，勾选后设置加价与分组，批量上架到本站；右侧为已上架商品。</p>
	</div>
</div>

<form method="post" action="<?php echo fubi_url( 'admin/shelf/publish' ); ?>" id="shelfForm" data-ajax="shelf">
	<?php echo admin_csrf_field(); ?>

	<div class="admin-card">
		<div class="admin-card__head">
			<div>
				<h3 class="admin-card__title">拉取目录与加价</h3>
				<p class="admin-card__desc" id="shelfStats">
					<?php if ( $catalog ) : ?>
						上次拉取 <?php echo e( date( 'Y-m-d H:i:s', (int) $catalog['at'] ) ); ?>：<?php echo (int) $catalog['total']; ?> 个商品，<?php echo (int) ( $catalog['on_shelf'] ?? 0 ); ?> 个已上架。
					<?php else : ?>
						选择上游后拉取目录，勾选商品并设置加价即可上架。
					<?php endif; ?>
				</p>
			</div>
		</div>

		<div class="shelf-bar">
			<div class="shelf-bar__field">
				<label class="form-label small mb-1">上游供应商</label>
				<select class="form-select form-select-sm" name="supplier_id" id="supplierSelect">
					<?php if ( empty( $suppliers ) ) : ?>
						<option value="0">暂无供应商</option>
					<?php endif; ?>
					<?php foreach ( $suppliers as $s ) : ?>
						<option value="<?php echo (int) $s['id']; ?>"<?php echo (int) $s['id'] === (int) $supplier_id ? ' selected' : ''; ?>>
							<?php echo e( $s['name'] ); ?>（<?php echo e( $s['type_label'] ); ?>）
						</option>
					<?php endforeach; ?>
				</select>
			</div>

			<div class="shelf-bar__field">
				<label class="form-label small mb-1">加价方式</label>
				<select class="form-select form-select-sm" name="markup_type" id="markupType">
					<option value="percent">按百分比</option>
					<option value="fixed">按固定值（元）</option>
				</select>
			</div>

			<div class="shelf-bar__field">
				<label class="form-label small mb-1">加价数值</label>
				<input class="form-control form-control-sm" name="markup_value" id="markupValue" type="number" step="0.01" value="20">
			</div>

			<div class="shelf-bar__field shelf-bar__field--btn">
				<label class="form-label small mb-1">&nbsp;</label>
				<button class="btn btn-sm btn-outline-secondary w-100" type="button" id="previewBtn">价格预览</button>
			</div>

			<div class="shelf-bar__field shelf-bar__field--btn">
				<label class="form-label small mb-1">&nbsp;</label>
				<button class="btn btn-sm btn-light w-100" type="button" id="pullBtn">拉取 / 刷新目录</button>
			</div>

			<div class="shelf-bar__field shelf-bar__field--btn">
				<label class="form-label small mb-1">&nbsp;</label>
				<button class="btn btn-sm btn-outline-secondary w-100" type="button" id="scrapeBtn" title="财务 API 只返回「分组 1」时，从上游购物车页面读取真实分组名称">爬取页面分组</button>
			</div>

			<div class="shelf-bar__field shelf-bar__field--btn">
				<label class="form-label small mb-1">&nbsp;</label>
				<button class="btn btn-sm btn-primary w-100" type="submit" id="publishBtn">上架选中</button>
			</div>
		</div>

		<div class="shelf-bar__hint">
			<span id="markupHint">售价 = 成本 × (1 + 20%)</span>
			<span class="shelf-bar__picked">已选 <b id="pickedCount">0</b> 个</span>
		</div>

		<p class="shelf-msg" id="shelfMsg" hidden></p>

		<div class="shelf-preview" id="previewPanel" hidden>
			<div class="shelf-preview__head">
				<span>价格预览（前 12 个）</span>
				<button class="btn btn-sm btn-link text-decoration-none p-0" type="button" id="previewClose">收起</button>
			</div>
			<div class="table-wrap">
				<table class="table table-sm mb-0 shelf-preview__table">
					<thead><tr><th>商品</th><th style="width:110px">上游成本</th><th style="width:110px">上架售价</th></tr></thead>
					<tbody id="previewBody"></tbody>
				</table>
			</div>
		</div>
	</div>
</form>


<div class="shelf-split">
	<div class="shelf-col" id="shelfLeft">
		<?php echo view_render( 'admin/shelf-left', array(
			'catalog'      => $catalog,
			'local_groups' => $local_groups,
			'cats'         => $cats,
			'can_cost'     => $can_cost,
		) ); ?>
	</div>
	<div class="shelf-col" id="shelfRight">
		<?php echo view_render( 'admin/shelf-right', array(
			'shelved'    => $shelved,
			'can_manage' => $can_manage,
		) ); ?>
	</div>
</div>

<script>
(function () {
	var csrf = (document.querySelector('#shelfForm input[name="_csrf"]') || {}).value || '';
	var form = document.getElementById('shelfForm');
	var left = document.getElementById('shelfLeft');
	var right = document.getElementById('shelfRight');
	var stats = document.getElementById('shelfStats');
	var msg = document.getElementById('shelfMsg');
	var typeEl = document.getElementById('markupType');
	var valEl = document.getElementById('markupValue');
	var hint = document.getElementById('markupHint');
	var countEl = document.getElementById('pickedCount');
	var panel = document.getElementById('previewPanel');
	var body = document.getElementById('previewBody');

	function value() { return parseFloat(valEl.value) || 0; }
	function sale(cost) {
		return typeEl.value === 'fixed' ? Math.max(0, cost + value()) : Math.max(0, cost * (1 + value() / 100));
	}
	function money(n) { return '¥' + n.toFixed(2); }
	function checks() { return Array.prototype.slice.call(document.querySelectorAll('.shelf-check')); }
	function picked() { return checks().filter(function (b) { return b.checked; }); }

	function syncPrices() {
		checks().forEach(function (box) {
			var cost = parseFloat(box.getAttribute('data-cost')) || 0;
			var cell = box.closest('tr').querySelector('.shelf-price');
			if (cell) cell.textContent = money(sale(cost));
		});
		hint.textContent = typeEl.value === 'fixed'
			? '售价 = 成本 + ' + value().toFixed(2) + ' 元'
			: '售价 = 成本 × (1 + ' + value() + '%)';
	}

	function syncCount() {
		if (countEl) countEl.textContent = picked().length;
		document.querySelectorAll('[data-group-check]').forEach(function (head) {
			var gid = head.getAttribute('data-group-check');
			var all = document.querySelectorAll('.shelf-check[data-group="' + gid + '"]');
			var on = document.querySelectorAll('.shelf-check[data-group="' + gid + '"]:checked');
			head.checked = all.length > 0 && on.length === all.length;
			head.indeterminate = on.length > 0 && on.length < all.length;
			var badge = document.querySelector('[data-group-picked="' + gid + '"]');
			if (badge) badge.textContent = on.length > 0 ? '已选 ' + on.length : '';
		});
	}

	function showMessage(text, ok) {
		if (!msg) return;
		msg.hidden = false;
		msg.className = 'shelf-msg ' + (ok ? 'is-ok' : 'is-bad');
		msg.textContent = text;
	}

	var expanded = {};

	function applyCollapse() {
		document.querySelectorAll('[data-collapse]').forEach(function (box) {
			var key = box.getAttribute('data-collapse');
			box.classList.toggle('is-open', !!expanded[key]);
		});
	}

	var shelfFilter = { parent: 'all', child: 'all', vis: 'all' };

	function applyShelfFilters() {
		if (!left) { return; }

		// 二级分组按钮行：选中一级分组后才显示。
		var childRow = left.querySelector('[data-shelf-child-row]');
		if (childRow) { childRow.hidden = shelfFilter.parent === 'all'; }
		Array.prototype.forEach.call(left.querySelectorAll('[data-child-group]'), function (box) {
			box.hidden = box.getAttribute('data-child-group') !== shelfFilter.parent;
		});

		Array.prototype.forEach.call(left.querySelectorAll('[data-shelf-card]'), function (card) {
			var gid = card.getAttribute('data-shelf-card');
			var pkey = card.getAttribute('data-shelf-parent-key');
			var parentOk = shelfFilter.parent === 'all' || shelfFilter.parent === pkey;
			var childOk = shelfFilter.child === 'all' || shelfFilter.child === gid;
			var shown = 0;
			Array.prototype.forEach.call(card.querySelectorAll('tr[data-shelf-vis]'), function (tr) {
				var v = tr.getAttribute('data-shelf-vis');
				var visOk = shelfFilter.vis === 'all' || (shelfFilter.vis === '1' ? v === '1' : v === '0');
				tr.hidden = !visOk;
				if (visOk) { shown++; }
			});
			card.hidden = !(parentOk && childOk) || shown === 0;
			if (parentOk && childOk && shelfFilter.parent !== 'all') { card.classList.add('is-open'); }
		});

		Array.prototype.forEach.call(left.querySelectorAll('[data-shelf-parent]'), function (btn) {
			var on = btn.getAttribute('data-shelf-parent') === shelfFilter.parent;
			btn.classList.toggle('btn-primary', on);
			btn.classList.toggle('btn-light', !on);
		});
		Array.prototype.forEach.call(left.querySelectorAll('[data-shelf-child]'), function (btn) {
			var on = btn.getAttribute('data-shelf-child') === shelfFilter.child
				&& btn.getAttribute('data-parent-key') === shelfFilter.parent;
			btn.classList.toggle('btn-primary', on);
			btn.classList.toggle('btn-light', !on);
		});
		Array.prototype.forEach.call(left.querySelectorAll('[data-shelf-filter-vis]'), function (btn) {
			var on = btn.getAttribute('data-shelf-filter-vis') === shelfFilter.vis;
			btn.classList.toggle('btn-primary', on);
			btn.classList.toggle('btn-light', !on);
		});
	}

	function applyFragments(res) {
		if (res.left && left) left.innerHTML = res.left;
		if (res.right && right) right.innerHTML = res.right;
		if (stats && typeof res.total === 'number') {
			stats.textContent = '共 ' + res.total + ' 个上游商品，' + (res.on_shelf || 0) + ' 个已上架，本地已上架 ' + (res.shelved || 0) + ' 个。';
		}
		applyCollapse();
		syncPrices();
		syncCount();
		applyShelfFilters();
	}

	function post(url, data, btn, loadingText) {
		var doneBtn = (window.AdminUI && AdminUI.button) ? AdminUI.button(btn, loadingText || '处理中…') : function () { if (btn) btn.disabled = false; };
		var doneLoad = (window.AdminUI && AdminUI.loading) ? AdminUI.loading(loadingText || '处理中…') : function () {};
		return fetch(url, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Accept': 'application/json', 'X-CSRF-Token': csrf, 'X-Requested-With': 'XMLHttpRequest' },
			body: data
		}).then(function (r) { return r.json(); }).then(function (res) {
			applyFragments(res);
			showMessage(res.message || '', !!res.ok);
			return res;
		}).catch(function () {
			showMessage('操作失败，请重试。', false);
		}).then(function (res) {
			doneBtn();
			doneLoad();
			return res;
		});
	}

	document.getElementById('pullBtn').addEventListener('click', function () {
		var fd = new FormData();
		fd.append('_csrf', csrf);
		fd.append('supplier_id', document.getElementById('supplierSelect').value);
		post('<?php echo fubi_url( 'admin/shelf/pull' ); ?>', fd, this, '正在从上游拉取目录…');
	});

	var scrapeBtn = document.getElementById('scrapeBtn');
	if (scrapeBtn) {
		scrapeBtn.addEventListener('click', function () {
			if (!window.confirm('将访问上游购物车页面读取分组名称，可能需要十几秒，确定继续吗？')) { return; }
			var fd = new FormData();
			fd.append('_csrf', csrf);
			fd.append('supplier_id', document.getElementById('supplierSelect').value);
			post('<?php echo fubi_url( 'admin/shelf/scrape' ); ?>', fd, this, '正在读取上游购物车分组…');
		});
	}

	document.addEventListener('submit', function (e) {
		var nameForm = e.target.closest ? e.target.closest('.shelf-name-form') : null;
		if (!nameForm) { return; }
		e.preventDefault();
		post(
			'<?php echo fubi_url( 'admin/shelf/group-names' ); ?>',
			new FormData(nameForm),
			nameForm.querySelector('button[type="submit"]'),
			'正在保存分组名称…'
		);
	});

	if (form) {
		form.addEventListener('submit', function (e) {
			e.preventDefault();
			var fd = new FormData(form);
			if (!fd.getAll('ids[]').length) {
				showMessage('请先在左侧勾选要上架的商品。', false);
				return;
			}
			post('<?php echo fubi_url( 'admin/shelf/publish' ); ?>', fd, document.getElementById('publishBtn'), '正在上架选中的商品…');
		});
	}

	document.addEventListener('click', function (e) {
		var parentBtn = e.target.closest ? e.target.closest('[data-shelf-parent]') : null;
		if (parentBtn) {
			shelfFilter.parent = parentBtn.getAttribute('data-shelf-parent');
			shelfFilter.child = 'all';
			applyShelfFilters();
			return;
		}
		var childBtn = e.target.closest ? e.target.closest('[data-shelf-child]') : null;
		if (childBtn) {
			shelfFilter.child = childBtn.getAttribute('data-shelf-child');
			applyShelfFilters();
			return;
		}
		var visBtn = e.target.closest ? e.target.closest('[data-shelf-filter-vis]') : null;
		if (visBtn) {
			shelfFilter.vis = visBtn.getAttribute('data-shelf-filter-vis');
			applyShelfFilters();
			return;
		}
		var toggle = e.target.closest ? e.target.closest('[data-collapse-toggle]') : null;
		if (toggle) {
			var box = toggle.closest('[data-collapse]');
			var key = box.getAttribute('data-collapse');
			if (box.classList.contains('is-open')) {
				box.classList.remove('is-open');
				delete expanded[key];
			} else {
				box.classList.add('is-open');
				expanded[key] = true;
			}
			return;
		}
		var exp = e.target.closest ? e.target.closest('[data-expand-all]') : null;
		if (exp) {
			var scope = 'left' === exp.getAttribute('data-expand-all') ? left : right;
			scope.querySelectorAll('[data-collapse]').forEach(function (el) {
				el.classList.add('is-open');
				expanded[el.getAttribute('data-collapse')] = true;
			});
			return;
		}
		var col = e.target.closest ? e.target.closest('[data-collapse-all]') : null;
		if (col) {
			var scope2 = 'left' === col.getAttribute('data-collapse-all') ? left : right;
			scope2.querySelectorAll('[data-collapse]').forEach(function (el) {
				el.classList.remove('is-open');
				delete expanded[el.getAttribute('data-collapse')];
			});
		}
	});

	document.addEventListener('change', function (e) {
		if (e.target.classList.contains('shelf-check')) syncCount();
		if (e.target.hasAttribute('data-group-check')) {
			var gid = e.target.getAttribute('data-group-check');
			document.querySelectorAll('.shelf-check[data-group="' + gid + '"]').forEach(function (b) { b.checked = e.target.checked; });
			syncCount();
		}
		if (e.target.id === 'checkAll') {
			checks().forEach(function (b) { b.checked = e.target.checked; });
			syncCount();
		}
	});

	document.addEventListener('submit', function (e) {
		var el = e.target;
		if (el.matches && el.matches('[data-shelf-action]')) {
			e.preventDefault();
			var fd = new FormData(el);
			var doneLoad = (window.AdminUI && AdminUI.loading) ? AdminUI.loading('正在处理…') : function () {};
			fetch(el.action, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Accept': 'application/json', 'X-CSRF-Token': csrf, 'X-Requested-With': 'XMLHttpRequest' },
				body: fd
			}).then(function () {
				return fetch('<?php echo fubi_url( 'admin/shelf/state' ); ?>?supplier_id=' + document.getElementById('supplierSelect').value, {
					credentials: 'same-origin',
					headers: { 'Accept': 'application/json' }
				});
			}).then(function (r) { return r.json(); }).then(function (res) {
				applyFragments(res);
				showMessage('操作完成。', true);
			}).catch(function () {
				showMessage('操作失败，请重试。', false);
			}).then(function () {
				doneLoad();
			});
			return;
		}
		if (!el.matches || !el.matches('[data-group-form]')) return;
		e.preventDefault();
		var fd = new FormData(el);
		fd.append('supplier_id', document.getElementById('supplierSelect').value);
		post(el.getAttribute('data-group-form') === 'delete'
			? '<?php echo fubi_url( 'admin/shelf/group/delete' ); ?>'
			: '<?php echo fubi_url( 'admin/shelf/group/save' ); ?>', fd, null,
			el.getAttribute('data-group-form') === 'delete' ? '正在删除分组…' : '正在保存分组…');
	});

	typeEl.addEventListener('change', syncPrices);
	valEl.addEventListener('input', syncPrices);

	document.getElementById('previewBtn').addEventListener('click', function () {
		var rows = picked();
		if (!rows.length) rows = checks().slice(0, 12);
		body.innerHTML = '';
		rows.slice(0, 12).forEach(function (box) {
			var cost = parseFloat(box.getAttribute('data-cost')) || 0;
			var tr = document.createElement('tr');
			var n = document.createElement('td'); n.className = 'small'; n.textContent = box.getAttribute('data-name');
			var c = document.createElement('td'); c.className = 'small'; c.textContent = money(cost);
			var p = document.createElement('td'); p.className = 'small fw-semibold'; p.textContent = money(sale(cost));
			tr.appendChild(n); tr.appendChild(c); tr.appendChild(p);
			body.appendChild(tr);
		});
		panel.hidden = false;
	});
	document.getElementById('previewClose').addEventListener('click', function () { panel.hidden = true; });

	document.addEventListener('input', function (e) {
		if (e.target.id !== 'shelfSearch') return;
		var kw = e.target.value.trim().toLowerCase();
		document.querySelectorAll('[data-shelved-table] tbody tr').forEach(function (tr) {
			tr.style.display = (!kw || tr.textContent.toLowerCase().indexOf(kw) >= 0) ? '' : 'none';
		});
	});

	applyCollapse();
	syncPrices();
	syncCount();
})();
</script>
