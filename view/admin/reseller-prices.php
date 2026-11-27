<?php
/**
 * 后台 · 代理价格。
 *
 * @var array  $products
 * @var int    $product_id
 * @var array  $levels
 * @var array  $cycles
 * @var array  $prices
 * @var array  $base_prices
 * @var array  $tiers
 */
?>
<?php include __DIR__ . '/partials/catalog-tabs.php'; ?>

<div class="admin-card">
	<div class="admin-card__head">
		<div>
			<h2 class="admin-card__title">代理价格</h2>
			<p class="admin-card__desc">按商品设置各代理等级的固定周期价，或添加数量阶梯价。留空表示按等级折扣比例计算。</p>
		</div>
	</div>

	<?php if ( empty( $products ) ) : ?>
		<p class="text-muted small mb-0">暂无商品，请先添加商品。</p>
	<?php else : ?>
		<form class="row g-2 align-items-end mb-3" method="get" action="<?php echo fubi_url( 'admin/reseller-prices' ); ?>">
			<div class="col-md-5">
				<label class="form-label mb-1">商品</label>
				<select class="form-select form-select-sm" name="product_id" onchange="this.form.submit()">
					<?php foreach ( $products as $p ) : ?>
						<option value="<?php echo (int) $p['id']; ?>"<?php echo (int) $product_id === (int) $p['id'] ? ' selected' : ''; ?>><?php echo e( $p['name'] ); ?>（#<?php echo (int) $p['id']; ?>）</option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="col-md-2"><button class="btn btn-sm btn-light" type="submit">切换</button></div>
		</form>

		<?php if ( empty( $levels ) ) : ?>
			<div class="alert alert-warning py-2 small">请先在「代理等级」中创建等级。</div>
		<?php else : ?>
			<form method="post" action="<?php echo fubi_url( 'admin/reseller-prices/save' ); ?>">
				<?php echo admin_csrf_field(); ?>
				<input type="hidden" name="product_id" value="<?php echo (int) $product_id; ?>">
				<div class="table-wrap">
					<table class="table table-sm align-middle">
						<thead>
							<tr>
								<th>周期</th>
								<th>基础价</th>
								<?php foreach ( $levels as $level ) : ?>
									<th><?php echo e( $level['name'] ); ?><div class="text-muted small">折扣 <?php echo e( number_format( (float) $level['discount'], 2 ) ); ?>%</div></th>
								<?php endforeach; ?>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $cycles as $cycle => $meta ) : ?>
								<tr>
									<td><?php echo e( $meta[0] ); ?><div class="text-muted small"><?php echo e( $cycle ); ?></div></td>
									<td class="text-muted">¥<?php echo e( number_format( (float) ( $base_prices[ $cycle ] ?? 0 ), 2 ) ); ?></td>
									<?php foreach ( $levels as $level ) : ?>
										<td>
											<input class="form-control form-control-sm" type="number" step="0.01" min="0"
												name="prices[<?php echo (int) $level['id']; ?>][<?php echo e( $cycle ); ?>]"
												value="<?php echo isset( $prices[ (int) $level['id'] ][ $cycle ] ) ? e( number_format( (float) $prices[ (int) $level['id'] ][ $cycle ], 2, '.', '' ) ) : ''; ?>"
												placeholder="<?php echo e( number_format( (float) ( $base_prices[ $cycle ] ?? 0 ), 2, '.', '' ) ); ?>">
										</td>
									<?php endforeach; ?>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
				<div class="text-muted small mb-2">固定价是该周期每台的总价；留空或 0 表示按等级折扣比例计算。</div>
				<button class="btn btn-primary btn-sm" type="submit">保存等级价</button>
			</form>
		<?php endif; ?>

		<div class="admin-card mt-3 mb-0">
			<div class="admin-card__head">
				<div>
					<h3 class="admin-card__title">数量阶梯价</h3>
					<p class="admin-card__desc">数量达到 min_qty 时，每台按阶梯单价计算；等级专属阶梯优先于通用阶梯。</p>
				</div>
			</div>
			<?php if ( empty( $tiers ) ) : ?>
				<p class="text-muted small">暂无阶梯价。</p>
			<?php else : ?>
				<div class="table-wrap">
					<table class="table table-sm align-middle">
						<thead><tr><th>等级</th><th>周期</th><th>起始数量</th><th>每台单价</th><th>操作</th></tr></thead>
						<tbody>
							<?php foreach ( $tiers as $tier ) : ?>
								<tr>
									<td><?php echo (int) $tier['level_id'] > 0 ? e( $tier['level_name'] ) : '通用'; ?></td>
									<td><?php echo e( $cycles[ $tier['cycle'] ][0] ?? $tier['cycle'] ); ?></td>
									<td><?php echo (int) $tier['min_qty']; ?> 台起</td>
									<td>¥<?php echo e( number_format( (float) $tier['price'], 2 ) ); ?></td>
									<td>
										<form method="post" action="<?php echo fubi_url( 'admin/reseller-prices/tier/' . (int) $tier['id'] . '/delete' ); ?>" onsubmit="return confirm('确认删除该阶梯价吗？');">
											<?php echo admin_csrf_field(); ?>
											<button class="btn btn-sm btn-light text-danger" type="submit">删除</button>
										</form>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>

			<form class="row g-2 align-items-end mt-2" method="post" action="<?php echo fubi_url( 'admin/reseller-prices/tier' ); ?>">
				<?php echo admin_csrf_field(); ?>
				<input type="hidden" name="product_id" value="<?php echo (int) $product_id; ?>">
				<div class="col-md-2">
					<label class="form-label mb-1">等级</label>
					<select class="form-select form-select-sm" name="level_id">
						<option value="0">通用</option>
						<?php foreach ( $levels as $level ) : ?><option value="<?php echo (int) $level['id']; ?>"><?php echo e( $level['name'] ); ?></option><?php endforeach; ?>
					</select>
				</div>
				<div class="col-md-2">
					<label class="form-label mb-1">周期</label>
					<select class="form-select form-select-sm" name="cycle">
						<?php foreach ( $cycles as $cycle => $meta ) : ?><option value="<?php echo e( $cycle ); ?>"><?php echo e( $meta[0] ); ?></option><?php endforeach; ?>
					</select>
				</div>
				<div class="col-md-2"><label class="form-label mb-1">起始数量</label><input class="form-control form-control-sm" name="min_qty" type="number" min="2" value="2" required></div>
				<div class="col-md-2"><label class="form-label mb-1">每台单价</label><input class="form-control form-control-sm" name="price" type="number" step="0.01" min="0.01" required></div>
				<div class="col-md-2"><button class="btn btn-sm btn-primary" type="submit">添加阶梯价</button></div>
			</form>
		</div>
	<?php endif; ?>
</div>
