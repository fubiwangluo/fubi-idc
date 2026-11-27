<?php
/**
 * 后台 · 商品分组管理（独立页面）。
 *
 * @var array $top
 * @var array $children
 * @var array $groups
 * @var array $cats
 * @var bool  $can_group
 */
$cats      = $cats ?? array();
$top       = $top ?? array();
$children  = $children ?? array();
$can_group = ! empty( $can_group );
$topNames  = array();
foreach ( $top as $g ) {
	$topNames[ (int) $g['id'] ] = trim( (string) ( $g['local_name'] ?? '' ) ) ?: (string) $g['name'];
}
?>
<?php include __DIR__ . '/partials/catalog-tabs.php'; ?>

<div class="d-flex align-items-start justify-content-between flex-wrap gap-3 mb-3">
	<div>
		<h2 class="h5 mb-1">商品分组</h2>
		<p class="text-muted small mb-0">
			支持两级分组：一级分组作为前台分类按钮，二级分组作为其下的子分类；分组介绍会显示在产品列表顶部。
		</p>
	</div>
	<?php if ( $can_group ) : ?>
		<button class="btn btn-primary" type="button" data-group-new="0"><i class="bi bi-plus-lg me-1"></i>新增一级分组</button>
	<?php endif; ?>
</div>

<?php if ( empty( $top ) ) : ?>
	<div class="admin-card text-center py-5">
		<div class="text-muted mb-3">还没有分组。先创建一级分组，再在下面添加二级分组。</div>
		<?php if ( $can_group ) : ?>
			<button class="btn btn-primary" type="button" data-group-new="0">新增一级分组</button>
		<?php endif; ?>
	</div>
<?php else : ?>
	<div class="d-grid gap-3">
		<?php foreach ( $top as $g ) : ?>
			<?php
			$gid       = (int) $g['id'];
			$gName     = trim( (string) $g['local_name'] ) ?: (string) $g['name'];
			$gChildren = $children[ $gid ] ?? array();
			$total     = (int) $g['product_count'];
			foreach ( $gChildren as $c ) {
				$total += (int) $c['product_count'];
			}
			?>
			<div class="admin-card mb-0">
				<div class="admin-card__head">
					<div class="d-flex align-items-start gap-2">
						<div>
							<h3 class="admin-card__title mb-1">
								<i class="bi bi-folder2-open text-primary me-1"></i><?php echo e( $gName ); ?>
								<span class="badge text-bg-light ms-1"><?php echo e( $cats[ $g['cat'] ] ?? $g['cat'] ); ?></span>
								<span class="badge text-bg-<?php echo (int) $g['enabled'] === 1 ? 'success' : 'secondary'; ?>"><?php echo (int) $g['enabled'] === 1 ? '启用' : '停用'; ?></span>
							</h3>
							<div class="text-muted small">
								商品 <?php echo (int) $g['product_count']; ?> 个
								<?php if ( $gChildren ) : ?> · 子分组 <?php echo count( $gChildren ); ?> 个<?php endif; ?>
								· 排序 <?php echo (int) $g['sort']; ?>
								· #<?php echo $gid; ?>
								<?php if ( 0 === $total ) : ?><span class="badge text-bg-warning ms-1">暂无商品</span><?php endif; ?>
							</div>
						</div>
					</div>
					<?php if ( $can_group ) : ?>
						<div class="d-flex flex-wrap gap-1">
							<a class="btn btn-sm btn-light" href="<?php echo fubi_url( 'admin/products?group=' . $gid ); ?>">查看商品</a>
							<button class="btn btn-sm btn-light" type="button" data-group-new="<?php echo $gid; ?>"><i class="bi bi-plus-lg"></i> 子分组</button>
							<button class="btn btn-sm btn-outline-primary" type="button" data-group-edit="<?php echo e( json_encode( $g, JSON_UNESCAPED_UNICODE ) ); ?>">编辑</button>
							<form method="post" action="<?php echo fubi_url( 'admin/groups/' . $gid . '/delete' ); ?>" onsubmit="return confirm('删除分组「<?php echo e( $gName ); ?>」？分组下商品会变成未分组，二级分组会一并提升为一级。');">
								<?php echo admin_csrf_field(); ?>
								<input type="hidden" name="back" value="admin/product-groups">
								<input type="hidden" name="force" value="1">
								<button class="btn btn-sm btn-outline-danger" type="submit">删除</button>
							</form>
						</div>
					<?php endif; ?>
				</div>

				<?php if ( trim( (string) ( $g['description'] ?? '' ) ) !== '' ) : ?>
					<div class="small text-muted mb-3" style="white-space:pre-line"><?php echo e( $g['description'] ); ?></div>
				<?php else : ?>
					<div class="small text-muted mb-3">未填写分组介绍。</div>
				<?php endif; ?>

				<?php if ( $gChildren ) : ?>
					<div class="table-wrap">
						<table class="table table-sm align-middle mb-0">
							<thead>
								<tr>
									<th>二级分组</th>
									<th style="width:100px">分类</th>
									<th style="width:90px">商品数</th>
									<th style="width:80px">排序</th>
									<th style="width:80px">状态</th>
									<th style="width:160px" class="text-end">操作</th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $gChildren as $c ) : ?>
									<?php $cid = (int) $c['id']; ?>
									<tr>
										<td>
											<div class="fw-semibold"><span class="text-muted">└ </span><?php echo e( trim( (string) $c['local_name'] ) ?: $c['name'] ); ?></div>
											<?php if ( trim( (string) ( $c['description'] ?? '' ) ) !== '' ) : ?>
												<div class="text-muted small text-truncate" style="max-width:420px"><?php echo e( $c['description'] ); ?></div>
											<?php endif; ?>
										</td>
										<td class="small"><?php echo e( $cats[ $c['cat'] ] ?? $c['cat'] ); ?></td>
										<td class="small">
											<?php echo (int) $c['product_count']; ?>
											<?php if ( 0 === (int) $c['product_count'] ) : ?><span class="badge text-bg-warning ms-1">空</span><?php endif; ?>
										</td>
										<td class="small"><?php echo (int) $c['sort']; ?></td>
										<td><span class="badge text-bg-<?php echo (int) $c['enabled'] === 1 ? 'success' : 'secondary'; ?>"><?php echo (int) $c['enabled'] === 1 ? '启用' : '停用'; ?></span></td>
										<td class="text-end">
											<?php if ( $can_group ) : ?>
												<button class="btn btn-sm btn-outline-primary" type="button" data-group-edit="<?php echo e( json_encode( $c, JSON_UNESCAPED_UNICODE ) ); ?>">编辑</button>
												<form class="d-inline" method="post" action="<?php echo fubi_url( 'admin/groups/' . $cid . '/delete' ); ?>" onsubmit="return confirm('删除子分组「<?php echo e( trim( (string) $c['local_name'] ) ?: $c['name'] ); ?>」？分组下商品会变成未分组。');">
													<?php echo admin_csrf_field(); ?>
													<input type="hidden" name="back" value="admin/product-groups">
													<input type="hidden" name="force" value="1">
													<button class="btn btn-sm btn-outline-danger" type="submit">删除</button>
												</form>
											<?php endif; ?>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				<?php else : ?>
					<div class="small text-muted">暂无二级分组，可点右上角「子分组」添加。</div>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>
	</div>
<?php endif; ?>

<?php if ( $can_group ) : ?>
	<div class="modal fade" id="groupModal" tabindex="-1" aria-hidden="true">
		<div class="modal-dialog modal-dialog-centered modal-lg">
			<div class="modal-content">
				<form method="post" action="<?php echo fubi_url( 'admin/groups/create' ); ?>" id="groupForm">
					<?php echo admin_csrf_field(); ?>
					<input type="hidden" name="back" value="admin/product-groups">
					<div class="modal-header">
						<h5 class="modal-title" id="groupModalTitle">新增分组</h5>
						<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="关闭"></button>
					</div>
					<div class="modal-body">
						<div class="row g-3">
							<div class="col-md-6">
								<label class="form-label" for="g_name">分组名称</label>
								<input class="form-control" id="g_name" name="local_name" maxlength="60" required>
							</div>
							<div class="col-md-6">
								<label class="form-label" for="g_parent">上级分组</label>
								<select class="form-select" id="g_parent" name="parent_id">
									<option value="0">无（一级分组）</option>
									<?php foreach ( $top as $t ) : ?>
										<option value="<?php echo (int) $t['id']; ?>"><?php echo e( $topNames[ (int) $t['id'] ] ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="col-md-4">
								<label class="form-label" for="g_cat">分类图标</label>
								<select class="form-select" id="g_cat" name="cat">
									<?php foreach ( $cats as $key => $label ) : ?>
										<option value="<?php echo e( $key ); ?>"><?php echo e( $label ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="col-md-4">
								<label class="form-label" for="g_sort">排序</label>
								<input class="form-control" id="g_sort" name="sort" type="number" value="0">
								<div class="form-text">数字越小越靠前。</div>
							</div>
							<div class="col-md-4">
								<label class="form-label" for="g_enabled">状态</label>
								<select class="form-select" id="g_enabled" name="enabled">
									<option value="1">启用</option>
									<option value="0">停用</option>
								</select>
							</div>
							<div class="col-12">
								<label class="form-label" for="g_desc">分组介绍</label>
								<textarea class="form-control" id="g_desc" name="description" rows="3" maxlength="1000" placeholder="显示在前台该分组产品列表顶部，例如：香港 CN2 线路，低延迟，适合建站与外贸业务。"></textarea>
							</div>
						</div>
					</div>
					<div class="modal-footer">
						<button type="button" class="btn btn-light" data-bs-dismiss="modal">取消</button>
						<button type="submit" class="btn btn-primary">保存分组</button>
					</div>
				</form>
			</div>
		</div>
	</div>

	<script>
	// 后台布局把 bootstrap 放在页面底部，这里等 DOMContentLoaded 后再绑定。
	window.addEventListener('DOMContentLoaded', function () {
		var modalEl = document.getElementById('groupModal');
		if (!modalEl || !window.bootstrap) { return; }
		var modal   = new bootstrap.Modal(modalEl);
		var form    = document.getElementById('groupForm');
		var title   = document.getElementById('groupModalTitle');
		var nameEl  = document.getElementById('g_name');
		var parent  = document.getElementById('g_parent');
		var cat     = document.getElementById('g_cat');
		var sort    = document.getElementById('g_sort');
		var enabled = document.getElementById('g_enabled');
		var desc    = document.getElementById('g_desc');
		var createUrl = form.getAttribute('action');

		Array.prototype.forEach.call(document.querySelectorAll('[data-group-new]'), function (btn) {
			btn.addEventListener('click', function () {
				title.textContent = '新增分组';
				form.setAttribute('action', createUrl);
				nameEl.value = '';
				parent.value = btn.getAttribute('data-group-new') || '0';
				parent.disabled = false;
				cat.value = 'ecs';
				sort.value = '0';
				enabled.value = '1';
				desc.value = '';
				modal.show();
			});
		});

		Array.prototype.forEach.call(document.querySelectorAll('[data-group-edit]'), function (btn) {
			btn.addEventListener('click', function () {
				var g;
				try { g = JSON.parse(btn.getAttribute('data-group-edit')); } catch (e) { return; }
				title.textContent = '编辑分组';
				form.setAttribute('action', createUrl.replace(/\/create$/, '/' + parseInt(g.id, 10)));
				nameEl.value = g.local_name || g.name || '';
				Array.prototype.forEach.call(parent.options, function (opt) {
					opt.disabled = opt.value === String(parseInt(g.id, 10));
				});
				parent.value = String(parseInt(g.parent_id, 10) || 0);
				cat.value = g.cat || 'ecs';
				sort.value = String(parseInt(g.sort, 10) || 0);
				enabled.value = String(parseInt(g.enabled, 10) === 1 ? '1' : '0');
				desc.value = g.description || '';
				modal.show();
			});
		});
	});
	</script>
<?php endif; ?>
