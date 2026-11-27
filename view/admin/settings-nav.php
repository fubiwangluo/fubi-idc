<?php
/**
 * 后台 · 前台导航菜单设置。
 *
 * @var array $items
 */
?>
<?php include __DIR__ . '/partials/site-settings-tabs.php'; ?>

<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
	<div>
		<h2 class="h5 mb-1">导航设置</h2>
		<p class="text-muted small mb-0">左侧 Logo 后面的导航菜单可增删和排序；文档中心、购物车、登录/注册固定在右侧。</p>
	</div>
</div>

<form method="post" action="<?php echo fubi_url( 'admin/settings/nav' ); ?>">
	<?php echo admin_csrf_field(); ?>

	<div class="admin-card">
		<div class="admin-card__head">
			<div>
				<h3 class="admin-card__title">导航菜单</h3>
				<p class="admin-card__desc">按列表顺序显示；URL 支持站内路径（如 product、activity）或完整外链。</p>
			</div>
			<button class="btn btn-sm btn-outline-primary" type="button" id="navAdd"><i class="bi bi-plus-lg"></i> 新增菜单</button>
		</div>

		<div class="table-wrap">
			<table class="table align-middle mb-0">
				<thead>
					<tr><th style="width:60px">排序</th><th>名称</th><th>链接</th><th style="width:120px">角标</th><th style="width:120px" class="text-end">操作</th></tr>
				</thead>
				<tbody id="navRows">
					<?php foreach ( $items as $i => $item ) : ?>
						<tr>
							<td class="text-muted small nav-order"><?php echo $i + 1; ?></td>
							<td><input class="form-control form-control-sm" data-field="label" name="items[<?php echo $i; ?>][label]" value="<?php echo e( $item['label'] ?? '' ); ?>" maxlength="30" placeholder="如 解决方案"></td>
							<td><input class="form-control form-control-sm" data-field="url" name="items[<?php echo $i; ?>][url]" value="<?php echo e( $item['url'] ?? '' ); ?>" maxlength="255" placeholder="product / activity / https://..."></td>
							<td><input class="form-control form-control-sm" data-field="badge" name="items[<?php echo $i; ?>][badge]" value="<?php echo e( $item['badge'] ?? '' ); ?>" maxlength="20" placeholder="HOT"></td>
							<td class="text-end">
								<div class="d-flex gap-1 justify-content-end">
									<button class="btn btn-sm btn-light nav-up" type="button" title="上移"><i class="bi bi-arrow-up"></i></button>
									<button class="btn btn-sm btn-light nav-down" type="button" title="下移"><i class="bi bi-arrow-down"></i></button>
									<button class="btn btn-sm btn-light text-danger nav-del" type="button" title="删除"><i class="bi bi-trash"></i></button>
								</div>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</div>

	<div class="admin-savebar">
		<div class="text-muted small">保存后新版首页、文档中心、最新活动等页面会立即使用新的导航。</div>
		<button class="btn btn-primary" type="submit">保存导航</button>
	</div>
</form>

<template id="navRowTpl">
	<tr>
		<td class="text-muted small nav-order"></td>
		<td><input class="form-control form-control-sm" data-field="label" maxlength="30" placeholder="如 解决方案"></td>
		<td><input class="form-control form-control-sm" data-field="url" maxlength="255" placeholder="product / activity / https://..."></td>
		<td><input class="form-control form-control-sm" data-field="badge" maxlength="20" placeholder="HOT"></td>
		<td class="text-end">
			<div class="d-flex gap-1 justify-content-end">
				<button class="btn btn-sm btn-light nav-up" type="button" title="上移"><i class="bi bi-arrow-up"></i></button>
				<button class="btn btn-sm btn-light nav-down" type="button" title="下移"><i class="bi bi-arrow-down"></i></button>
				<button class="btn btn-sm btn-light text-danger nav-del" type="button" title="删除"><i class="bi bi-trash"></i></button>
			</div>
		</td>
	</tr>
</template>

<script>
(function () {
	var rows = document.getElementById('navRows');
	var tpl = document.getElementById('navRowTpl');
	function renumber() {
		Array.prototype.forEach.call(rows.querySelectorAll('tr'), function (tr, i) {
			tr.querySelector('.nav-order').textContent = i + 1;
			Array.prototype.forEach.call(tr.querySelectorAll('[data-field]'), function (input) {
				input.name = 'items[' + i + '][' + input.getAttribute('data-field') + ']';
			});
		});
	}
	document.getElementById('navAdd').addEventListener('click', function () {
		var node = tpl.content.firstElementChild.cloneNode(true);
		rows.appendChild(node);
		renumber();
	});
	rows.addEventListener('click', function (e) {
		var btn = e.target.closest('button');
		if (!btn) { return; }
		var tr = btn.closest('tr');
		if (btn.classList.contains('nav-del')) {
			tr.remove();
		} else if (btn.classList.contains('nav-up') && tr.previousElementSibling) {
			rows.insertBefore(tr, tr.previousElementSibling);
		} else if (btn.classList.contains('nav-down') && tr.nextElementSibling) {
			rows.insertBefore(tr.nextElementSibling, tr);
		}
		renumber();
	});
	renumber();
})();
</script>
