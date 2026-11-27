<?php
/**
 * 角色权限配置。
 *
 * @var array $role
 * @var array $tree
 * @var array $selected
 * @var array $scopes
 */
$typeLabels = array( 'menu' => '菜单', 'action' => '动作', 'field' => '字段' );
$selected   = array_map( 'intval', (array) $selected );
$viewIds    = array();
foreach ( $tree as $node ) {
	$viewIds[] = (int) $node['item']['id'];
	foreach ( $node['children'] as $child ) {
		if ( '.view' === substr( (string) $child['code'], -5 ) ) {
			$viewIds[] = (int) $child['id'];
		}
	}
}
?>
<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
	<div>
		<a class="text-muted small" href="<?php echo fubi_url( 'admin/roles' ); ?>"><i class="bi bi-arrow-left"></i> 返回角色列表</a>
		<h2 class="h5 mt-2 mb-1"><?php echo e( $role['name'] ); ?></h2>
		<div class="text-muted small"><?php echo e( $role['code'] ); ?><?php echo $role['description'] ? ' · ' . e( $role['description'] ) : ''; ?></div>
	</div>
	<span class="badge text-bg-<?php echo (int) $role['is_super'] === 1 ? 'primary' : 'light'; ?>"><?php echo (int) $role['is_super'] === 1 ? '超级管理员' : '普通角色'; ?></span>
</div>

<?php if ( (int) $role['is_super'] === 1 ) : ?>
	<div class="alert alert-warning">
		超级管理员默认拥有全部权限，不受权限勾选限制；如需限制权限，请新建一个普通角色。
	</div>
<?php else : ?>
	<form method="post" action="<?php echo fubi_url( 'admin/roles/' . (int) $role['id'] ); ?>" id="rolePermForm">
		<?php echo admin_csrf_field(); ?>

		<div class="admin-card">
			<div class="admin-card__head">
				<div>
					<h3 class="admin-card__title">数据范围</h3>
					<p class="admin-card__desc">控制该角色能看到哪些工单、订单与客户数据</p>
				</div>
			</div>
			<select class="form-select" name="data_scope" style="max-width:320px">
				<?php foreach ( $scopes as $key => $label ) : ?>
					<option value="<?php echo e( $key ); ?>"<?php echo $role['data_scope'] === $key ? ' selected' : ''; ?>><?php echo e( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>

		<div class="admin-card">
			<div class="admin-card__head">
				<div>
					<h3 class="admin-card__title">菜单与功能权限</h3>
					<p class="admin-card__desc">
						菜单权限决定左侧导航是否可见；动作权限控制新增、编辑、删除、审核等具体操作。
						勾选动作会自动勾选所属菜单。
					</p>
				</div>
				<div class="d-flex flex-wrap gap-1">
					<button class="btn btn-sm btn-light" type="button" data-perm-bulk="all">全选</button>
					<button class="btn btn-sm btn-light" type="button" data-perm-bulk="view">仅查看</button>
					<button class="btn btn-sm btn-light" type="button" data-perm-bulk="none">清空</button>
					<button class="btn btn-sm btn-primary" type="submit">保存权限</button>
				</div>
			</div>

			<div class="row g-3" id="permGrid">
				<?php foreach ( $tree as $node ) : ?>
					<?php
					$parent   = $node['item'];
					$children = $node['children'];
					$pid      = (int) $parent['id'];
					?>
					<div class="col-lg-6 perm-module" data-module="<?php echo $pid; ?>">
						<div class="border rounded-3 p-3 h-100">
							<div class="d-flex align-items-start justify-content-between gap-2 mb-2">
								<div class="form-check m-0">
									<input class="form-check-input perm-parent" type="checkbox" name="permissions[]" value="<?php echo $pid; ?>" id="perm_<?php echo $pid; ?>"<?php echo in_array( $pid, $selected, true ) ? ' checked' : ''; ?>>
									<label class="form-check-label fw-semibold" for="perm_<?php echo $pid; ?>">
										<?php echo e( $parent['name'] ); ?>
										<span class="badge text-bg-light"><?php echo e( $typeLabels[ $parent['type'] ] ?? $parent['type'] ); ?></span>
									</label>
									<div class="text-muted small"><?php echo e( $parent['code'] ); ?></div>
								</div>
								<?php if ( $children ) : ?>
									<button class="btn btn-sm btn-outline-secondary" type="button" data-perm-module="<?php echo $pid; ?>">全选本组</button>
								<?php endif; ?>
							</div>

							<?php if ( $children ) : ?>
								<div class="d-flex flex-wrap gap-2">
									<?php foreach ( $children as $child ) : ?>
										<?php $cid = (int) $child['id']; ?>
										<div class="form-check form-check-inline border rounded px-2 py-1 m-0 perm-chip" title="<?php echo e( $child['code'] ); ?>">
											<input class="form-check-input perm-child" type="checkbox" name="permissions[]" value="<?php echo $cid; ?>" id="perm_<?php echo $cid; ?>" data-parent="<?php echo $pid; ?>"<?php echo in_array( $cid, $selected, true ) ? ' checked' : ''; ?>>
											<label class="form-check-label small" for="perm_<?php echo $cid; ?>"><?php echo e( $child['name'] ); ?></label>
										</div>
									<?php endforeach; ?>
								</div>
							<?php else : ?>
								<span class="text-muted small">该菜单没有细分动作。</span>
							<?php endif; ?>
						</div>
					</div>
				<?php endforeach; ?>
			</div>

			<div class="d-flex gap-2 mt-3">
				<button class="btn btn-primary" type="submit">保存权限</button>
				<span class="text-muted small align-self-center" id="permCount"></span>
			</div>
		</div>
	</form>

	<script>
	window.__permViewIds = <?php echo json_encode( $viewIds ); ?>;
	(function () {
		var form = document.getElementById('rolePermForm');
		if (!form) { return; }
		var boxes = Array.prototype.slice.call(form.querySelectorAll('input[name="permissions[]"]'));

		function updateCount() {
			var n = boxes.filter(function (b) { return b.checked; }).length;
			var el = document.getElementById('permCount');
			if (el) { el.textContent = '已选择 ' + n + ' 项权限'; }
		}
		function syncParent(child) {
			var pid = child.getAttribute('data-parent');
			if (!pid) { return; }
			var parent = document.getElementById('perm_' + pid);
			if (!parent) { return; }
			var siblings = form.querySelectorAll('.perm-child[data-parent="' + pid + '"]');
			var any = Array.prototype.some.call(siblings, function (c) { return c.checked; });
			if (any) { parent.checked = true; }
		}
		function toggleModule(pid, on) {
			var parent = document.getElementById('perm_' + pid);
			if (parent) { parent.checked = on; }
			Array.prototype.forEach.call(form.querySelectorAll('.perm-child[data-parent="' + pid + '"]'), function (c) { c.checked = on; });
			updateCount();
		}

		Array.prototype.forEach.call(form.querySelectorAll('.perm-parent'), function (p) {
			p.addEventListener('change', function () { toggleModule(p.value, p.checked); });
		});
		Array.prototype.forEach.call(form.querySelectorAll('.perm-child'), function (c) {
			c.addEventListener('change', function () { syncParent(c); updateCount(); });
		});
		Array.prototype.forEach.call(form.querySelectorAll('[data-perm-module]'), function (btn) {
			btn.addEventListener('click', function () {
				var pid = btn.getAttribute('data-perm-module');
				var parent = document.getElementById('perm_' + pid);
				toggleModule(pid, parent ? !parent.checked : true);
			});
		});
		Array.prototype.forEach.call(form.querySelectorAll('[data-perm-bulk]'), function (btn) {
			btn.addEventListener('click', function () {
				var mode = btn.getAttribute('data-perm-bulk');
				var viewIds = window.__permViewIds || [];
				boxes.forEach(function (b) {
					if (mode === 'all') { b.checked = true; }
					else if (mode === 'none') { b.checked = false; }
					else { b.checked = viewIds.indexOf(parseInt(b.value, 10)) !== -1; }
				});
				updateCount();
			});
		});
		updateCount();
	})();
	</script>
<?php endif; ?>
