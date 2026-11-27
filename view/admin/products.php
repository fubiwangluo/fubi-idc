<?php
/**
 * 产品管理（含新增 / 编辑 / 上架 / 删除）。
 *
 * @var array  $products
 * @var array  $cats
 * @var array  $stats
 * @var bool   $can_cost
 * @var bool   $can_manage
 * @var string $q
 * @var string $state
 * @var int    $total
 * @var string $pagination
 * @var array  $groups
 * @var array  $groups_all
 */
$statItems = array(
	array( 'label' => '全部商品', 'value' => (int) ( $stats['total'] ?? 0 ), 'tone' => '' ),
	array( 'label' => '已上架', 'value' => (int) ( $stats['online'] ?? 0 ), 'tone' => 'ok' ),
	array( 'label' => '已下架', 'value' => (int) ( $stats['offline'] ?? 0 ), 'tone' => '' ),
	array( 'label' => '上游缺失', 'value' => (int) ( $stats['missing'] ?? 0 ), 'tone' => 'warn' ),
	array( 'label' => '自营商品', 'value' => (int) ( $stats['local'] ?? 0 ), 'tone' => '' ),
);
?>
<?php include __DIR__ . '/partials/catalog-tabs.php'; ?>

<div class="d-flex align-items-start justify-content-between flex-wrap gap-3 mb-3">
	<div>
		<h2 class="h5 mb-1">产品管理</h2>
		<p class="text-muted small mb-0">上游同步的商品可在详情里调整价格、描述与展示样式。</p>
	</div>
	<div class="d-flex gap-2">
		<?php if ( $can_manage ) : ?>
			<a class="btn btn-sm btn-primary" href="<?php echo fubi_url( 'admin/products/create' ); ?>"><i class="bi bi-plus-lg"></i> 新增商品</a>
		<?php endif; ?>
	</div>
</div>

<div class="pm-stats mb-3">
	<?php foreach ( $statItems as $item ) : ?>
		<?php
		$stateMap = array( '已上架' => 'online', '已下架' => 'offline', '上游缺失' => 'missing', '自营商品' => 'local' );
		$statState = $stateMap[ $item['label'] ] ?? '';
		?>
		<a class="pm-stat<?php echo '' !== $item['tone'] ? ' pm-stat--' . $item['tone'] : ''; ?>"
			href="<?php echo fubi_url( 'admin/products' . ( '' !== $statState ? '?state=' . $statState : '' ) ); ?>">
			<span class="pm-stat__label"><?php echo e( $item['label'] ); ?></span>
			<span class="pm-stat__value"><?php echo $item['value']; ?></span>
		</a>
	<?php endforeach; ?>
</div>



<div class="admin-card">
	<div class="admin-card__head">
		<div>
			<h3 class="admin-card__title">商品列表</h3>
			<p class="admin-card__desc">共 <?php echo (int) $total; ?> 条匹配结果<?php echo '' !== $q ? '（关键词：' . e( $q ) . '）' : ''; ?>。</p>
		</div>
	</div>

	<form class="row g-2 mb-3" method="get" action="<?php echo fubi_url( 'admin/products' ); ?>">
		<div class="col-sm-5 col-lg-4">
			<input class="form-control form-control-sm" name="q" value="<?php echo e( $q ); ?>" placeholder="搜索商品名称">
		</div>
		<div class="col-sm-4 col-lg-3">
			<select class="form-select form-select-sm" name="state">
				<option value="">全部状态</option>
				<option value="online"<?php echo 'online' === $state ? ' selected' : ''; ?>>已上架</option>
				<option value="offline"<?php echo 'offline' === $state ? ' selected' : ''; ?>>已下架</option>
				<option value="local"<?php echo 'local' === $state ? ' selected' : ''; ?>>自营商品</option>
			</select>
		</div>
		<div class="col-sm-4 col-lg-3">
			<select class="form-select form-select-sm" name="group">
				<option value="0">全部分组</option>
				<?php
				$groupNameMap = array();
				foreach ( $groups_all ?? array() as $gg ) {
					$groupNameMap[ (int) $gg['id'] ] = trim( (string) $gg['local_name'] ) ?: (string) $gg['name'];
				}
				foreach ( $groups_all ?? array() as $gg ) :
					$gid = (int) $gg['id'];
					$isChild = (int) $gg['parent_id'] > 0;
					?>
					<option value="<?php echo $gid; ?>"<?php echo (int) ( $group_filter ?? 0 ) === $gid ? ' selected' : ''; ?>>
						<?php echo $isChild ? '　└ ' : ''; ?><?php echo e( $groupNameMap[ $gid ] ); ?><?php echo (int) $gg['enabled'] === 1 ? '' : '（停用）'; ?>
					</option>
				<?php endforeach; ?>
			</select>
		</div>
		<div class="col-sm-3 col-lg-2">
			<button class="btn btn-sm btn-outline-secondary w-100" type="submit">筛选</button>
		</div>
		<?php if ( '' !== $q || '' !== $state || (int) ( $group_filter ?? 0 ) > 0 ) : ?>
			<div class="col-sm-12 col-lg-3">
				<a class="btn btn-sm btn-link text-decoration-none px-0" href="<?php echo fubi_url( 'admin/products' ); ?>">清除筛选</a>
			</div>
		<?php endif; ?>
	</form>

	<?php if ( $can_manage ) : ?>
		<form method="post" action="<?php echo fubi_url( 'admin/products/batch' ); ?>" id="batchForm" class="pm-batch">
			<?php echo admin_csrf_field(); ?>
			<input type="hidden" name="back" value="admin/products">

			<div class="pm-batch__row">
				<div class="pm-batch__field">
					<label class="form-label small mb-1">批量操作</label>
					<select class="form-select form-select-sm" name="action" id="batchAction">
						<option value="online">批量上架</option>
						<option value="offline">批量下架</option>
						<option value="group">批量归组</option>
						<option value="markup">批量加价</option>
						<option value="style">批量修改展示样式</option>
						<option value="desc">批量替换描述</option>
						<option value="prefix">批量加名称前缀</option>
						<option value="delete">批量删除</option>
					</select>
				</div>
				<?php
				// 批量归组同样按树形展示：有二级分组的一级分组不可直接选。
				$batchChildren = array();
				$batchTops     = array();
				foreach ( $groups as $g ) {
					if ( (int) $g['parent_id'] > 0 ) {
						$batchChildren[ (int) $g['parent_id'] ][] = $g;
					} else {
						$batchTops[] = $g;
					}
				}
				?>
				<div class="pm-batch__field" data-batch-for="group">
					<label class="form-label small mb-1">目标分组</label>
					<select class="form-select form-select-sm" name="group_id">
						<option value="0">不分组</option>
						<?php foreach ( $batchTops as $g ) : ?>
							<?php $bgid = (int) $g['id']; ?>
							<?php if ( ! empty( $batchChildren[ $bgid ] ) ) : ?>
								<optgroup label="<?php echo e( $g['local_name'] ?: $g['name'] ); ?>（请选择二级分组）">
									<?php foreach ( $batchChildren[ $bgid ] as $child ) : ?>
										<option value="<?php echo (int) $child['id']; ?>">　└ <?php echo e( $child['local_name'] ?: $child['name'] ); ?></option>
									<?php endforeach; ?>
								</optgroup>
							<?php else : ?>
								<option value="<?php echo $bgid; ?>"><?php echo e( $g['local_name'] ?: $g['name'] ); ?></option>
							<?php endif; ?>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="pm-batch__field" data-batch-for="markup">
					<label class="form-label small mb-1">加价方式</label>
					<div class="input-group input-group-sm">
						<select class="form-select" name="markup_type">
							<option value="percent">百分比</option>
							<option value="fixed">固定值</option>
						</select>
						<input class="form-control" name="markup_value" type="number" step="0.01" value="0">
					</div>
				</div>
				<div class="pm-batch__field" data-batch-for="style">
					<label class="form-label small mb-1">展示行数 / 规格</label>
					<div class="input-group input-group-sm">
						<input class="form-control" name="desc_lines" type="number" min="1" max="12" value="4">
						<select class="form-select" name="show_specs">
							<option value="1">显示规格</option>
							<option value="0">隐藏规格</option>
						</select>
					</div>
				</div>
				<div class="pm-batch__field" data-batch-for="prefix">
					<label class="form-label small mb-1">名称前缀</label>
					<input class="form-control form-control-sm" name="name_prefix" placeholder="如 [特惠]">
				</div>
				<div class="pm-batch__field pm-batch__submit">
					<button class="btn btn-sm btn-primary w-100" type="submit" data-confirm="确定对选中的商品执行该批量操作？">应用到选中商品</button>
				</div>
			</div>

			<div class="pm-batch__desc" data-batch-for="desc">
				<label class="form-label small mb-1">批量替换描述</label>
				<textarea class="form-control form-control-sm" name="description" rows="2" placeholder="每行一条，会覆盖所选商品的描述"></textarea>
			</div>
		</form>
	<?php endif; ?>

	<div class="table-wrap">
		<table class="table table-hover align-middle pm-table">
			<thead>
				<tr>
					<th style="width:32px"><input class="form-check-input" type="checkbox" onclick="document.querySelectorAll('.p-check').forEach(function(c){c.checked=this.checked}.bind(this))"></th>
					<th style="width:64px">ID</th>
					<th>商品</th>
					<th style="width:150px">分组</th>
					<th style="width:110px">售价</th>
					<?php if ( $can_cost ) : ?><th style="width:100px">成本</th><?php endif; ?>
					<th>描述</th>
					<th style="width:90px">状态</th>
					<th style="width:190px" class="text-end">操作</th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $products ) ) : ?>
					<tr><td colspan="<?php echo $can_cost ? 9 : 8; ?>" class="text-center text-muted py-5">没有匹配的商品。</td></tr>
				<?php endif; ?>
				<?php foreach ( $products as $p ) : ?>
					<?php
					$desc     = trim( (string) ( $p['description'] ?? '' ) );
					$descFlat = preg_replace( '/\s+/u', ' ', $desc );
					$enabled  = (int) $p['enabled'] === 1;
					?>
					<tr>
						<td><input class="form-check-input p-check" form="batchForm" type="checkbox" name="ids[]" value="<?php echo (int) $p['id']; ?>" data-batch-check="<?php echo (int) $p['id']; ?>"></td>
						<td class="text-muted small"><?php echo (int) $p['id']; ?></td>
						<td>
							<div class="fw-semibold"><?php echo e( $p['name'] ); ?></div>
							<div class="text-muted small">
								<?php echo (int) $p['supplier_id'] > 0 ? '上游 #' . e( $p['upstream_id'] ) . ' · ' . e( $p['supplier_name'] ) : '自营商品'; ?>
							</div>
						</td>
						<td class="small">
							<?php if ( (int) $p['group_id'] > 0 ) : ?>
								<a class="text-decoration-none" href="<?php echo fubi_url( 'admin/products?group=' . (int) $p['group_id'] ); ?>"><?php echo e( $p['group_name'] ?: '未分组' ); ?></a>
							<?php else : ?>
								<span class="text-muted">未分组</span>
							<?php endif; ?>
						</td>
						<td>
							<div class="pm-price">¥<?php echo e( number_format( (float) $p['price'], 2 ) ); ?></div>
							<div class="text-muted small"><?php echo e( $p['unit'] ); ?></div>
						</td>
						<?php if ( $can_cost ) : ?>
							<td class="text-muted small">¥<?php echo e( number_format( (float) $p['cost'], 2 ) ); ?></td>
						<?php endif; ?>
						<td class="small">
							<?php if ( '' === $desc ) : ?>
								<span class="text-danger">未填写</span>
							<?php else : ?>
								<span class="text-muted"><?php echo e( mb_substr( $descFlat, 0, 36 ) ); ?><?php echo mb_strlen( $descFlat ) > 36 ? '…' : ''; ?></span>
							<?php endif; ?>
						</td>
						<td>
							<span class="badge text-bg-<?php echo $enabled ? 'success' : 'secondary'; ?>"><?php echo $enabled ? '上架' : '下架'; ?></span>
							<?php if ( 'missing' === ( $p['sync_status'] ?? '' ) ) : ?><span class="badge text-bg-warning">上游缺失</span><?php endif; ?>
						</td>
						<td class="text-end">
							<?php if ( $can_manage ) : ?>
								<div class="pm-actions">
									<a class="btn btn-sm btn-outline-primary" href="<?php echo fubi_url( 'admin/products/' . (int) $p['id'] . '/edit' ); ?>">编辑</a>
									<form method="post" action="<?php echo fubi_url( 'admin/products/' . (int) $p['id'] ); ?>" class="form-check form-switch d-inline-block align-middle m-0" title="点击切换上架状态">
										<?php echo admin_csrf_field(); ?>
										<input type="hidden" name="back" value="admin/products">
										<input type="hidden" name="enabled" value="0">
										<input class="form-check-input" type="checkbox" role="switch" name="enabled" value="1" aria-label="上架状态" onchange="this.form.submit()"<?php echo $enabled ? ' checked' : ''; ?>>
									</form>
									<form method="post" action="<?php echo fubi_url( 'admin/products/' . (int) $p['id'] . '/delete' ); ?>" class="d-inline">
										<?php echo admin_csrf_field(); ?>
										<input type="hidden" name="back" value="admin/products">
										<button class="btn btn-sm btn-outline-danger" type="submit" data-confirm="删除后不可恢复，确定删除「<?php echo e( $p['name'] ); ?>」？">删除</button>
									</form>
								</div>
							<?php else : ?>
								<span class="text-muted">—</span>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php echo $pagination; ?>
</div>

<script>
(function () {
	var action = document.getElementById('batchAction');
	if (!action) { return; }
	var fields = document.querySelectorAll('[data-batch-for]');
	function sync() {
		var current = action.value;
		Array.prototype.forEach.call(fields, function (el) {
			var list = String(el.getAttribute('data-batch-for')).split(',');
			el.hidden = list.indexOf(current) === -1;
		});
	}
	action.addEventListener('change', sync);
	sync();
})();
</script>
