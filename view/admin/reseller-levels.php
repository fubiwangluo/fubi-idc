<?php
/**
 * 后台 · 代理等级。
 *
 * @var array $levels
 */
?>
<?php include __DIR__ . '/partials/catalog-tabs.php'; ?>

<div class="admin-card">
	<div class="admin-card__head">
		<div>
			<h2 class="admin-card__title">代理等级</h2>
			<p class="admin-card__desc">折扣比例按商品原价的百分比计算，100 表示原价。商品可再设置等级固定价或阶梯价。</p>
		</div>
	</div>

	<?php if ( empty( $levels ) ) : ?>
		<p class="text-muted small mb-0">暂无代理等级，请先添加。</p>
	<?php else : ?>
		<div class="table-wrap">
			<table class="table align-middle">
				<thead><tr><th>名称</th><th>标识</th><th>折扣比例</th><th>说明</th><th>排序</th><th>状态</th><th>操作</th></tr></thead>
				<tbody>
					<?php foreach ( $levels as $level ) : ?>
						<tr>
							<td colspan="7">
								<form class="row g-2 align-items-end" method="post" action="<?php echo fubi_url( 'admin/reseller-levels/save' ); ?>">
									<?php echo admin_csrf_field(); ?>
									<input type="hidden" name="id" value="<?php echo (int) $level['id']; ?>">
									<div class="col-md-2"><label class="form-label mb-1">名称</label><input class="form-control form-control-sm" name="name" value="<?php echo e( $level['name'] ); ?>" required maxlength="60"></div>
									<div class="col-md-2"><label class="form-label mb-1">标识</label><input class="form-control form-control-sm" name="code" value="<?php echo e( $level['code'] ); ?>" required maxlength="40"></div>
									<div class="col-md-1"><label class="form-label mb-1">折扣%</label><input class="form-control form-control-sm" name="discount" type="number" step="0.01" min="0.01" max="100" value="<?php echo e( number_format( (float) $level['discount'], 2, '.', '' ) ); ?>"></div>
									<div class="col-md-3"><label class="form-label mb-1">说明</label><input class="form-control form-control-sm" name="description" value="<?php echo e( $level['description'] ); ?>" maxlength="255"></div>
									<div class="col-md-1"><label class="form-label mb-1">排序</label><input class="form-control form-control-sm" name="sort" type="number" value="<?php echo (int) $level['sort']; ?>"></div>
									<div class="col-md-1"><label class="form-label mb-1 d-block">状态</label><input class="form-check-input" type="checkbox" name="status" value="1" <?php echo (int) $level['status'] === 1 ? 'checked' : ''; ?>></div>
									<div class="col-md-2 d-flex gap-1"><button class="btn btn-sm btn-primary" type="submit">保存</button></div>
								</form>
								<form method="post" action="<?php echo fubi_url( 'admin/reseller-levels/' . (int) $level['id'] . '/delete' ); ?>" onsubmit="return confirm('确认删除该代理等级吗？已绑定客户会恢复为普通客户，相关等级价和阶梯价会一并删除。');" class="mt-1">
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
</div>

<div class="admin-card">
	<div class="admin-card__head"><h2 class="admin-card__title">新增代理等级</h2></div>
	<form class="row g-2 align-items-end" method="post" action="<?php echo fubi_url( 'admin/reseller-levels/save' ); ?>">
		<?php echo admin_csrf_field(); ?>
		<div class="col-md-2"><label class="form-label mb-1">名称</label><input class="form-control form-control-sm" name="name" required maxlength="60" placeholder="例如：金牌代理"></div>
		<div class="col-md-2"><label class="form-label mb-1">标识</label><input class="form-control form-control-sm" name="code" required maxlength="40" placeholder="gold"></div>
		<div class="col-md-2"><label class="form-label mb-1">折扣比例(%)</label><input class="form-control form-control-sm" name="discount" type="number" step="0.01" min="0.01" max="100" value="100"></div>
		<div class="col-md-3"><label class="form-label mb-1">说明</label><input class="form-control form-control-sm" name="description" maxlength="255"></div>
		<div class="col-md-1"><label class="form-label mb-1">排序</label><input class="form-control form-control-sm" name="sort" type="number" value="0"></div>
		<div class="col-md-1"><label class="form-label mb-1 d-block">启用</label><input class="form-check-input" type="checkbox" name="status" value="1" checked></div>
		<div class="col-md-1"><button class="btn btn-sm btn-primary w-100" type="submit">添加</button></div>
	</form>
</div>
