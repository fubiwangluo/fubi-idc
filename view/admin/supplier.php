<?php
/**
 * 供应商详情：分组与商品同步、定价、上下架。
 *
 * @var array  $supplier
 * @var array  $groups
 * @var array  $products
 * @var int    $total
 * @var int    $page
 * @var int    $limit
 * @var array  $filters
 * @var array  $cats
 * @var bool   $can_manage
 * @var bool   $can_sync
 * @var bool   $can_price
 * @var string $pagination
 */
$back = 'admin/suppliers/' . (int) $supplier['id'];
$mkOptions = static function ( string $current ) : string {
	$opts = ['' => '继承', 'percent' => '百分比', 'fixed' => '固定值'];
	$html = '';
	foreach ( $opts as $key => $label ) {
		$html .= '<option value="' . e( $key ) . '"' . ( $current === $key ? ' selected' : '' ) . '>' . e( $label ) . '</option>';
	}
	return $html;
};
?>
<div class="d-flex align-items-start justify-content-between flex-wrap gap-2 mb-3">
	<div>
		<h2 class="h5 mb-1">
			<?php echo e( $supplier['name'] ); ?>
			<span class="badge text-bg-<?php echo 'v10' === $supplier['type'] ? 'primary' : ( 'cloud' === $supplier['type'] ? 'success' : 'info' ); ?>"><?php echo e( $supplier['type_label'] ); ?></span>
			<span class="badge text-bg-<?php echo (int) $supplier['enabled'] === 1 ? 'success' : 'secondary'; ?>"><?php echo (int) $supplier['enabled'] === 1 ? '启用' : '停用'; ?></span>
		</h2>
		<p class="text-muted small mb-0">
			<?php echo e( $supplier['api'] ); ?> · <?php echo e( $supplier['api_user'] ); ?> ·
			新购 <?php echo 'fixed' === $supplier['markup_type'] ? '固定 +¥' . e( number_format( (float) $supplier['markup_value'], 2 ) ) : e( $supplier['markup_value'] ) . '%'; ?> ·
			最近同步 <?php echo e( $supplier['last_sync_at'] ?: '从未同步' ); ?>
		</p>
	</div>
	<div class="d-flex flex-wrap gap-2">
		<a class="btn btn-sm btn-light" href="<?php echo fubi_url( 'admin/suppliers' ); ?>">返回列表</a>
		<?php if ( $can_manage ) : ?>
			<a class="btn btn-sm btn-light" href="<?php echo fubi_url( $back . '/edit' ); ?>">编辑配置</a>
			<form method="post" action="<?php echo fubi_url( $back . '/test' ); ?>" class="d-inline">
				<?php echo admin_csrf_field(); ?>
				<button class="btn btn-sm btn-outline-primary" type="submit">测试连接</button>
			</form>
		<?php endif; ?>
		<?php if ( $can_sync ) : ?>
			<form method="post" action="<?php echo fubi_url( $back . '/sync' ); ?>" class="d-flex gap-1">
				<?php echo admin_csrf_field(); ?>
				<select class="form-select form-select-sm" name="mode" style="width:auto">
					<option value="all">同步分组+商品</option>
					<option value="groups">仅同步分组</option>
					<option value="products">仅同步商品</option>
				</select>
				<input class="form-control form-control-sm" name="limit" type="number" min="0" placeholder="限制条数" style="width:110px">
				<label class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-1 mb-0">
					<input type="checkbox" name="disable_missing" value="1"> 下架缺失
				</label>
				<button class="btn btn-sm btn-primary" type="submit">立即同步</button>
			</form>
		<?php endif; ?>
		<?php if ( $can_price ) : ?>
			<form method="post" action="<?php echo fubi_url( $back . '/recalc' ); ?>">
				<?php echo admin_csrf_field(); ?>
				<button class="btn btn-sm btn-outline-primary" type="submit" onclick="return confirm('按当前加价规则重算全部商品售价？未锁价商品会被覆盖。')">重算价格</button>
			</form>
		<?php endif; ?>
	</div>
</div>

<?php if ( ! empty( $supplier['remark'] ) ) : ?>
	<div class="alert alert-light border py-2 small"><?php echo e( $supplier['remark'] ); ?></div>
<?php endif; ?>

<div class="admin-card">
	<div class="admin-card__head">
		<div>
			<h3 class="admin-card__title">商品分组</h3>
			<p class="admin-card__desc">同步分组可改名、映射前台分类；也可以创建本地自定义分组，把商品自由归组。</p>
		</div>
		<span class="badge text-bg-light"><?php echo count( $groups ); ?> 个分组</span>
	</div>

	<div class="table-wrap">
		<table class="table table-sm align-middle">
			<thead>
				<tr><th>分组</th><th>上游ID</th><th>前台分类</th><th>商品数</th><th>排序</th><th>分组加价</th><th>状态</th><th class="text-end">操作</th></tr>
			</thead>
			<tbody>
				<?php if ( empty( $groups ) ) : ?>
					<tr><td colspan="8" class="text-muted text-center py-3">暂无分组，先点「立即同步」。</td></tr>
				<?php endif; ?>
				<?php foreach ( $groups as $g ) : ?>
					<?php $fid = 'gf' . (int) $g['id']; ?>
					<tr>
						<td>
							<input class="form-control form-control-sm" form="<?php echo $fid; ?>" name="local_name" value="<?php echo e( $g['local_name'] ?: $g['name'] ); ?>" required>
							<div class="text-muted small"><?php echo e( $g['name'] ); ?><?php echo (int) $g['is_custom'] === 1 ? ' · 本地自定义' : ''; ?></div>
						</td>
						<td class="text-muted small"><?php echo e( $g['upstream_group_id'] ?: '—' ); ?></td>
						<td>
							<select class="form-select form-select-sm" form="<?php echo $fid; ?>" name="cat">
								<?php foreach ( $cats as $ck => $cn ) : ?>
									<option value="<?php echo e( $ck ); ?>"<?php echo $ck === $g['cat'] ? ' selected' : ''; ?>><?php echo e( $cn ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
						<td><?php echo (int) $g['product_count']; ?></td>
						<td><input class="form-control form-control-sm" form="<?php echo $fid; ?>" name="sort" type="number" value="<?php echo (int) $g['sort']; ?>" style="width:80px"></td>
						<td>
							<div class="d-flex gap-1">
								<select class="form-select form-select-sm" form="<?php echo $fid; ?>" name="markup_type" style="width:90px"><?php echo $mkOptions( (string) $g['markup_type'] ); ?></select>
								<input class="form-control form-control-sm" form="<?php echo $fid; ?>" name="markup_value" type="number" step="0.01" value="<?php echo e( $g['markup_value'] ); ?>" style="width:90px">
							</div>
							<div class="text-muted small">续费：<input class="form-control form-control-sm d-inline-block mt-1" form="<?php echo $fid; ?>" name="renew_markup_value" type="number" step="0.01" value="<?php echo e( $g['renew_markup_value'] ); ?>" style="width:80px">
								<select class="form-select form-select-sm d-inline-block" form="<?php echo $fid; ?>" name="renew_markup_type" style="width:80px"><?php echo $mkOptions( (string) $g['renew_markup_type'] ); ?></select>
							</div>
						</td>
						<td>
							<div class="form-check form-switch m-0">
								<input type="hidden" form="<?php echo $fid; ?>" name="enabled" value="0">
								<input class="form-check-input" type="checkbox" role="switch" form="<?php echo $fid; ?>" name="enabled" value="1"<?php echo (int) $g['enabled'] === 1 ? ' checked' : ''; ?>>
							</div>
						</td>
						<td class="text-end">
							<form method="post" action="<?php echo fubi_url( 'admin/groups/' . (int) $g['id'] ); ?>" id="<?php echo $fid; ?>" class="d-inline">
								<?php echo admin_csrf_field(); ?>
								<input type="hidden" name="back" value="<?php echo e( $back ); ?>">
								<label class="form-check-label small me-1"><input type="checkbox" name="apply_products" value="1" checked> 重算商品</label>
								<button class="btn btn-sm btn-light" type="submit">保存</button>
							</form>
							<?php if ( (int) $g['is_custom'] === 1 ) : ?>
								<form method="post" action="<?php echo fubi_url( 'admin/groups/' . (int) $g['id'] . '/delete' ); ?>" class="d-inline" onsubmit="return confirm('删除该自定义分组？商品会移出分组。')">
									<?php echo admin_csrf_field(); ?>
									<input type="hidden" name="back" value="<?php echo e( $back ); ?>">
									<button class="btn btn-sm btn-outline-danger" type="submit">删除</button>
								</form>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>

	<?php if ( $can_manage ) : ?>
		<form method="post" action="<?php echo fubi_url( 'admin/groups/create' ); ?>" class="row g-2 align-items-end mt-2">
			<?php echo admin_csrf_field(); ?>
			<input type="hidden" name="back" value="<?php echo e( $back ); ?>">
			<div class="col-md-4">
				<label class="form-label small">新建本地自定义分组</label>
				<input class="form-control form-control-sm" name="local_name" placeholder="分组名称" required>
			</div>
			<div class="col-md-3">
				<select class="form-select form-select-sm" name="cat">
					<?php foreach ( $cats as $ck => $cn ) : ?>
						<option value="<?php echo e( $ck ); ?>"><?php echo e( $cn ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="col-md-2">
				<input class="form-control form-control-sm" name="sort" type="number" value="0" placeholder="排序">
			</div>
			<div class="col-md-3">
				<button class="btn btn-sm btn-outline-primary" type="submit">创建分组</button>
			</div>
		</form>
	<?php endif; ?>
</div>

<div class="admin-card">
	<div class="admin-card__head">
		<div>
			<h3 class="admin-card__title">商品与定价</h3>
			<p class="admin-card__desc">共 <?php echo (int) $total; ?> 个商品。同步进来的商品默认下架，确认价格后再上架。</p>
		</div>
	</div>

	<form class="row g-2 mb-3" method="get" action="<?php echo fubi_url( $back ); ?>">
		<div class="col-md-4"><input class="form-control form-control-sm" name="q" value="<?php echo e( $filters['q'] ?? '' ); ?>" placeholder="搜索商品名称"></div>
		<div class="col-md-3">
			<select class="form-select form-select-sm" name="group_id">
				<option value="0">全部分组</option>
				<?php foreach ( $groups as $g ) : ?>
					<option value="<?php echo (int) $g['id']; ?>"<?php echo (int) ( $filters['group_id'] ?? 0 ) === (int) $g['id'] ? ' selected' : ''; ?>><?php echo e( $g['local_name'] ?: $g['name'] ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div class="col-md-3">
			<select class="form-select form-select-sm" name="state">
				<option value="">全部状态</option>
				<option value="online"<?php echo 'online' === ( $filters['state'] ?? '' ) ? ' selected' : ''; ?>>已上架</option>
				<option value="offline"<?php echo 'offline' === ( $filters['state'] ?? '' ) ? ' selected' : ''; ?>>已下架</option>
			</select>
		</div>
		<div class="col-md-2"><button class="btn btn-sm btn-light w-100" type="submit">筛选</button></div>
	</form>

	<?php if ( $can_price ) : ?>
		<form method="post" action="<?php echo fubi_url( 'admin/products/batch' ); ?>" id="batchForm" class="row g-2 align-items-end mb-3 p-2 bg-light rounded">
			<?php echo admin_csrf_field(); ?>
			<input type="hidden" name="back" value="<?php echo e( $back ); ?>">
			<div class="col-md-3">
				<label class="form-label small mb-1">批量操作</label>
				<select class="form-select form-select-sm" name="action">
					<option value="online">批量上架</option>
					<option value="offline">批量下架</option>
					<option value="group">批量归组</option>
					<option value="markup">批量设置加价</option>
					<option value="style">批量修改展示样式</option>
					<option value="desc">批量替换描述</option>
					<option value="prefix">批量加名称前缀</option>
				</select>
			</div>
			<div class="col-md-2">
				<label class="form-label small mb-1">描述行数 / 规格</label>
				<div class="d-flex gap-1">
					<input class="form-control form-control-sm" name="desc_lines" type="number" min="1" max="12" value="4" style="width:60px">
					<select class="form-select form-select-sm" name="show_specs">
						<option value="1">显示规格</option>
						<option value="0">隐藏规格</option>
					</select>
				</div>
			</div>
			<div class="col-md-2">
				<label class="form-label small mb-1">名称前缀</label>
				<input class="form-control form-control-sm" name="name_prefix" placeholder="如 [特惠]">
			</div>
			<div class="col-md-2"><button class="btn btn-sm btn-primary w-100" type="submit">应用到选中商品</button></div>
			<div class="col-12">
				<label class="form-label small mb-1">批量替换描述（「批量替换描述」时生效）</label>
				<textarea class="form-control form-control-sm" name="description" rows="2" placeholder="每行一条，会覆盖所选商品的描述"></textarea>
			</div>
		</form>
			<div class="col-md-3">
				<label class="form-label small mb-1">目标分组</label>
				<select class="form-select form-select-sm" name="group_id">
					<option value="0">不分组</option>
					<?php foreach ( $groups as $g ) : ?>
						<option value="<?php echo (int) $g['id']; ?>"><?php echo e( $g['local_name'] ?: $g['name'] ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="col-md-2">
				<label class="form-label small mb-1">加价方式</label>
				<select class="form-select form-select-sm" name="markup_type">
					<option value="percent">百分比</option>
					<option value="fixed">固定值</option>
				</select>
			</div>
			<div class="col-md-2">
				<label class="form-label small mb-1">加价数值</label>
				<input class="form-control form-control-sm" name="markup_value" type="number" step="0.01" value="0">
			</div>
			<div class="col-md-2"><button class="btn btn-sm btn-primary w-100" type="submit">应用到选中商品</button></div>
		</form>
	<?php endif; ?>

	<div class="table-wrap">
		<table class="table table-sm align-middle">
			<thead>
				<tr>
					<th style="width:34px"><input type="checkbox" onclick="document.querySelectorAll('.p-check').forEach(function(c){c.checked=this.checked}.bind(this))"></th>
					<th>商品</th>
					<th>分组</th>
					<th>上游价</th>
					<th>月成本</th>
					<th>售价</th>
					<th>加价</th>
					<th>状态</th>
					<th class="text-end">保存</th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $products ) ) : ?>
					<tr><td colspan="9" class="text-center text-muted py-4">暂无商品，点击上方「立即同步」拉取上游商品。</td></tr>
				<?php endif; ?>
				<?php foreach ( $products as $p ) : ?>
					<?php $pid = 'pf' . (int) $p['id']; ?>
					<tr>
						<td><input class="form-check-input p-check" form="batchForm" type="checkbox" name="ids[]" value="<?php echo (int) $p['id']; ?>"></td>
						<td style="min-width:300px">
							<input class="form-control form-control-sm" form="<?php echo $pid; ?>" name="name" value="<?php echo e( $p['name'] ); ?>">
							<div class="text-muted small mt-1">
								上游 #<?php echo e( $p['upstream_id'] ); ?> · <?php echo e( $p['upstream_cycle'] ); ?>
								<?php if ( 'missing' === $p['sync_status'] ) : ?><span class="badge text-bg-warning">上游已下架</span><?php endif; ?>
								<?php if ( (int) $p['price_locked'] === 1 ) : ?><span class="badge text-bg-dark">手动锁价</span><?php endif; ?>
							</div>
							<textarea class="form-control form-control-sm mt-1" form="<?php echo $pid; ?>" name="description" rows="3" placeholder="商品描述，按行填写"><?php echo e( (string) ( $p['description'] ?? '' ) ); ?></textarea>
							<div class="d-flex align-items-center gap-2 mt-1 text-muted small">
								<span>描述行数</span>
								<input class="form-control form-control-sm" form="<?php echo $pid; ?>" name="desc_lines" type="number" min="1" max="12" value="<?php echo (int) ( $p['desc_lines'] ?? 4 ); ?>" style="width:60px">
								<select class="form-select form-select-sm" form="<?php echo $pid; ?>" name="show_specs" style="width:96px">
									<option value="1"<?php echo (int) ( $p['show_specs'] ?? 1 ) === 1 ? ' selected' : ''; ?>>显示规格</option>
									<option value="0"<?php echo (int) ( $p['show_specs'] ?? 1 ) !== 1 ? ' selected' : ''; ?>>隐藏规格</option>
								</select>
							</div>
						</td>
						<td>
							<select class="form-select form-select-sm" form="<?php echo $pid; ?>" name="group_id" style="min-width:140px">
								<option value="0">不分组</option>
								<?php foreach ( $groups as $g ) : ?>
									<option value="<?php echo (int) $g['id']; ?>"<?php echo (int) $p['group_id'] === (int) $g['id'] ? ' selected' : ''; ?>><?php echo e( $g['local_name'] ?: $g['name'] ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
						<td class="small">¥<?php echo e( number_format( (float) $p['upstream_price'], 2 ) ); ?><div class="text-muted">/<?php echo e( $p['upstream_cycle'] ); ?></div></td>
						<td class="small">¥<?php echo e( number_format( (float) $p['cost'], 2 ) ); ?></td>
						<td>
							<div class="fw-semibold">¥<?php echo e( number_format( (float) $p['price'], 2 ) ); ?><small class="text-muted"><?php echo e( $p['unit'] ); ?></small></div>
							<input class="form-control form-control-sm mt-1" form="<?php echo $pid; ?>" name="price" type="number" step="0.01" placeholder="留空不改价" style="width:120px">
						</td>
						<td>
							<div class="d-flex gap-1">
								<select class="form-select form-select-sm" form="<?php echo $pid; ?>" name="markup_type" style="width:88px"><?php echo $mkOptions( (string) $p['markup_type'] ); ?></select>
								<input class="form-control form-control-sm" form="<?php echo $pid; ?>" name="markup_value" type="number" step="0.01" value="<?php echo e( $p['markup_value'] ); ?>" style="width:80px">
							</div>
							<div class="text-muted small">续费加价 <input class="form-control form-control-sm d-inline-block" form="<?php echo $pid; ?>" name="renew_markup_value" type="number" step="0.01" value="<?php echo e( $p['renew_markup_value'] ); ?>" style="width:72px">
								<select class="form-select form-select-sm d-inline-block" form="<?php echo $pid; ?>" name="renew_markup_type" style="width:72px"><?php echo $mkOptions( (string) $p['renew_markup_type'] ); ?></select>
							</div>
						</td>
						<td>
							<select class="form-select form-select-sm" form="<?php echo $pid; ?>" name="enabled" style="width:88px">
								<option value="1"<?php echo (int) $p['enabled'] === 1 ? ' selected' : ''; ?>>上架</option>
								<option value="0"<?php echo (int) $p['enabled'] !== 1 ? ' selected' : ''; ?>>下架</option>
							</select>
							<input class="form-control form-control-sm mt-1" form="<?php echo $pid; ?>" name="sort" type="number" value="<?php echo (int) $p['sort']; ?>" style="width:88px" title="排序">
						</td>
						<td class="text-end">
							<form method="post" action="<?php echo fubi_url( 'admin/products/' . (int) $p['id'] ); ?>" id="<?php echo $pid; ?>">
								<?php echo admin_csrf_field(); ?>
								<input type="hidden" name="back" value="<?php echo e( $back ); ?>">
								<button class="btn btn-sm btn-light" type="submit">保存</button>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php echo $pagination; ?>
</div>
