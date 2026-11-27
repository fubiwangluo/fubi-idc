<?php
/**
 * 商品新增 / 编辑。
 *
 * @var array|null $product
 * @var array      $groups
 * @var array      $cats
 * @var string     $error
 */
$p = $product ?: [];
$v = static function ( string $key, $default = '' ) use ( $p ) {
	return array_key_exists( $key, $p ) && null !== $p[ $key ] ? $p[ $key ] : $default;
};
$editing  = ! empty( $p['id'] );
$upstream = (int) $v( 'supplier_id', 0 ) > 0;
?>
<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
	<div>
		<h2 class="h5 mb-1"><?php echo $editing ? '编辑商品' : '新增商品'; ?></h2>
		<p class="text-muted small mb-0">
			<?php if ( $upstream ) : ?>
				该商品来自上游 #<?php echo e( $v( 'upstream_id' ) ); ?>，描述可直接使用上游原文。
			<?php else : ?>
				自营商品，描述与规格由后台填写。
			<?php endif; ?>
		</p>
	</div>
	<a class="btn btn-sm btn-light" href="<?php echo fubi_url( 'admin/products' ); ?>">返回列表</a>
</div>

<?php if ( '' !== $error ) : ?>
	<div class="alert alert-danger py-2 small"><?php echo e( $error ); ?></div>
<?php endif; ?>

<form method="post" action="<?php echo fubi_url( $editing ? 'admin/products/' . (int) $p['id'] . '/edit' : 'admin/products/create' ); ?>">
	<?php echo admin_csrf_field(); ?>

	<div class="row g-3">
		<div class="col-lg-8">
			<div class="admin-card">
				<div class="admin-card__head">
					<div>
						<h3 class="admin-card__title">基本信息</h3>
						<p class="admin-card__desc">名称、分组与售价</p>
					</div>
				</div>
				<div class="row g-3">
					<div class="col-md-7">
						<label class="form-label" for="name">商品名称</label>
						<input class="form-control" id="name" name="name" value="<?php echo e( $v( 'name' ) ); ?>" required>
					</div>
					<div class="col-md-5">
						<label class="form-label" for="group_id">商品分组</label>
						<select class="form-select" id="group_id" name="group_id">
							<option value="0">不分组</option>
							<?php foreach ( $groups as $g ) : ?>
								<option value="<?php echo (int) $g['id']; ?>"<?php echo (int) $v( 'group_id', 0 ) === (int) $g['id'] ? ' selected' : ''; ?>><?php echo e( $g['local_name'] ?: $g['name'] ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="col-md-4">
						<label class="form-label" for="cat">前台分类</label>
						<select class="form-select" id="cat" name="cat">
							<?php foreach ( $cats as $ck => $cn ) : ?>
								<option value="<?php echo e( $ck ); ?>"<?php echo $v( 'cat', 'featured' ) === $ck ? ' selected' : ''; ?>><?php echo e( $cn ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="col-md-4">
						<label class="form-label" for="price">售价（元/月）</label>
						<input class="form-control" id="price" name="price" type="number" step="0.01" value="<?php echo e( $v( 'price', '0.00' ) ); ?>">
					</div>
					<div class="col-md-4">
						<label class="form-label" for="unit">价格单位</label>
						<input class="form-control" id="unit" name="unit" value="<?php echo e( $v( 'unit', '元/月起' ) ); ?>">
					</div>
					<div class="col-md-4">
						<label class="form-label" for="sort">排序</label>
						<input class="form-control" id="sort" name="sort" type="number" value="<?php echo (int) $v( 'sort', 0 ); ?>">
					</div>
					<div class="col-md-8 d-flex align-items-end">
						<?php echo admin_switch( 'enabled', 'enabled', '上架到前台', (int) $v( 'enabled', 0 ) === 1, '1', 'mb-2' ); ?>
					</div>
				</div>
			</div>

			<div class="admin-card">
				<div class="admin-card__head">
					<div>
						<h3 class="admin-card__title">商品描述</h3>
						<p class="admin-card__desc">
							<?php echo $upstream ? '内容来自上游商品描述，可手动修改；保存后前台按此处内容展示。' : '显示在前台商品卡与购买弹窗的产品说明中。'; ?>
						</p>
					</div>
					<?php if ( $upstream ) : ?>
						<button class="btn btn-sm btn-outline-primary" type="submit" form="refreshForm">从上游重新获取</button>
					<?php endif; ?>
				</div>
				<textarea class="form-control" id="description" name="description" rows="10" placeholder="每行一条，例如：&#10;线路：CN2&#10;CPU：4核心&#10;内存：4G"><?php echo e( $v( 'description' ) ); ?></textarea>
				<div class="form-text">按行填写，保留换行；前台会原样展示。</div>
			</div>

			<div class="admin-card">
				<div class="admin-card__head">
					<div>
						<h3 class="admin-card__title">列表展示样式</h3>
						<p class="admin-card__desc">控制前台商品卡上描述与规格的显示方式</p>
					</div>
				</div>
				<div class="row g-3">
					<div class="col-md-4">
						<label class="form-label" for="desc_lines">描述显示行数</label>
						<input class="form-control" id="desc_lines" name="desc_lines" type="number" min="1" max="12" value="<?php echo (int) $v( 'desc_lines', 4 ); ?>">
					</div>
					<div class="col-md-4">
						<label class="form-label" for="show_specs">规格标签</label>
						<select class="form-select" id="show_specs" name="show_specs">
							<option value="1"<?php echo (int) $v( 'show_specs', 1 ) === 1 ? ' selected' : ''; ?>>显示</option>
							<option value="0"<?php echo (int) $v( 'show_specs', 1 ) !== 1 ? ' selected' : ''; ?>>隐藏</option>
						</select>
					</div>
				</div>
			</div>

			<div class="admin-card">
				<div class="admin-card__head">
					<div>
						<h3 class="admin-card__title">规格标签内容</h3>
						<p class="admin-card__desc">用英文逗号分隔，展示在商品卡片上</p>
					</div>
				</div>
				<textarea class="form-control" id="specs" name="specs" rows="4"><?php echo e( $v( 'specs' ) ); ?></textarea>
			</div>

			<div class="d-flex gap-2">
				<button class="btn btn-primary" type="submit">保存商品</button>
				<a class="btn btn-light" href="<?php echo fubi_url( 'admin/products' ); ?>">取消</a>
			</div>
		</div>

		<div class="col-lg-4">
			<div class="admin-card">
				<div class="admin-card__head">
					<div>
						<h3 class="admin-card__title">来源信息</h3>
						<p class="admin-card__desc">只读</p>
					</div>
				</div>
				<dl class="row small mb-0">
					<dt class="col-5 text-muted fw-normal">商品 ID</dt>
					<dd class="col-7"><?php echo $editing ? (int) $p['id'] : '新建'; ?></dd>
					<dt class="col-5 text-muted fw-normal">上游商品</dt>
					<dd class="col-7"><?php echo $upstream ? '#' . e( $v( 'upstream_id' ) ) : '自营'; ?></dd>
					<dt class="col-5 text-muted fw-normal">上游周期</dt>
					<dd class="col-7"><?php echo e( $v( 'upstream_cycle', '—' ) ); ?></dd>
					<dt class="col-5 text-muted fw-normal">上游价</dt>
					<dd class="col-7"><?php echo $upstream ? '¥' . e( number_format( (float) $v( 'upstream_price' ), 2 ) ) : '—'; ?></dd>
					<dt class="col-5 text-muted fw-normal">同步状态</dt>
					<dd class="col-7"><?php echo e( $v( 'sync_status', '—' ) ); ?></dd>
				</dl>
			</div>

			<?php if ( $editing ) : ?>
				<div class="admin-card">
					<div class="admin-card__head">
						<div>
							<h3 class="admin-card__title">前台链接</h3>
							<p class="admin-card__desc">购买页所在分组</p>
						</div>
					</div>
					<a class="btn btn-sm btn-light w-100" href="<?php echo fubi_url( 'product' ); ?>" target="_blank" rel="noopener">查看前台商品</a>
				</div>
			<?php endif; ?>
		</div>
	</div>
</form>

<?php if ( $upstream && $editing ) : ?>
	<form method="post" action="<?php echo fubi_url( 'admin/products/' . (int) $p['id'] . '/refresh' ); ?>" id="refreshForm" class="d-none">
		<?php echo admin_csrf_field(); ?>
	</form>
<?php endif; ?>
