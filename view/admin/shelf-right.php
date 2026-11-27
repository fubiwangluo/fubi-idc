<?php
/**
 * 批量上架商品 · 右栏：已上架（按分组折叠）。
 *
 * @var array $shelved
 * @var bool  $can_manage
 */
$buckets = array();
foreach ( (array) $shelved as $p ) {
	$gid  = (int) $p['group_id'];
	$name = (string) ( $p['group_name'] ?: '未分组' );
	if ( ! isset( $buckets[ $gid ] ) ) {
		$buckets[ $gid ] = array( 'id' => $gid, 'name' => $name, 'products' => array() );
	}
	$buckets[ $gid ]['products'][] = $p;
}
$total = count( (array) $shelved );
?>
<div class="shelf-col__head">
	<h3 class="shelf-col__title">已上架 <span class="text-muted small"><?php echo $total; ?> 个商品</span></h3>
	<div class="shelf-col__tools">
		<?php if ( $total > 0 ) : ?>
			<button class="btn btn-sm btn-link text-decoration-none p-0" type="button" data-expand-all="right">全部展开</button>
			<button class="btn btn-sm btn-link text-decoration-none p-0" type="button" data-collapse-all="right">全部收起</button>
		<?php endif; ?>
	</div>
</div>

<?php if ( 0 === $total ) : ?>
	<div class="admin-card text-center py-5">
		<p class="text-muted mb-0">还没有上架商品。</p>
	</div>
<?php else : ?>
	<?php if ( $total > 3 ) : ?>
		<input class="form-control form-control-sm shelf-search mb-2" type="search" placeholder="筛选商品" id="shelfSearch">
	<?php endif; ?>

	<?php foreach ( $buckets as $b ) : ?>
		<div class="admin-card shelf-group" data-collapse="local:<?php echo (int) $b['id']; ?>">
			<div class="shelf-group__bar">
				<button class="shelf-group__toggle" type="button" data-collapse-toggle>
					<i class="bi bi-chevron-right shelf-group__caret"></i>
					<span class="shelf-group__name"><?php echo e( $b['name'] ); ?></span>
					<span class="shelf-group__count"><?php echo count( $b['products'] ); ?> 个商品</span>
				</button>
			</div>
			<div class="shelf-group__body table-wrap">
				<table class="table table-sm align-middle mb-0 shelf-table" data-shelved-table>
					<thead>
						<tr>
							<th>商品</th>
							<th style="width:92px">售价</th>
							<th style="width:66px">状态</th>
							<?php if ( $can_manage ) : ?><th style="width:150px" class="text-end">操作</th><?php endif; ?>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $b['products'] as $p ) : ?>
							<tr>
								<td>
									<div class="fw-semibold"><?php echo e( $p['name'] ); ?></div>
									<div class="text-muted small">上游 #<?php echo e( $p['upstream_id'] ); ?></div>
								</td>
								<td class="small">¥<?php echo e( number_format( (float) $p['price'], 2 ) ); ?></td>
								<td>
									<span class="badge text-bg-<?php echo (int) $p['enabled'] === 1 ? 'success' : 'secondary'; ?>">
										<?php echo (int) $p['enabled'] === 1 ? '上架' : '下架'; ?>
									</span>
								</td>
								<?php if ( $can_manage ) : ?>
									<td class="text-end">
										<div class="pm-actions">
											<a class="btn btn-sm btn-outline-primary" href="<?php echo fubi_url( 'admin/products/' . (int) $p['id'] . '/edit' ); ?>">编辑</a>
											<form method="post" action="<?php echo fubi_url( 'admin/products/' . (int) $p['id'] ); ?>" class="form-check form-switch d-inline-block align-middle m-0" data-shelf-action title="点击切换上架状态">
												<?php echo admin_csrf_field(); ?>
												<input type="hidden" name="back" value="admin/shelf">
												<input type="hidden" name="enabled" value="0">
												<input class="form-check-input" type="checkbox" role="switch" name="enabled" value="1" aria-label="上架状态" onchange="this.form.submit()"<?php echo (int) $p['enabled'] === 1 ? ' checked' : ''; ?>>
											</form>
											<form method="post" action="<?php echo fubi_url( 'admin/products/' . (int) $p['id'] . '/delete' ); ?>" class="d-inline" data-shelf-action>
												<?php echo admin_csrf_field(); ?>
												<input type="hidden" name="back" value="admin/shelf">
												<button class="btn btn-sm btn-outline-danger" type="submit" data-confirm="删除后不可恢复，确定删除「<?php echo e( $p['name'] ); ?>」？">删除</button>
											</form>
										</div>
									</td>
								<?php endif; ?>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
	<?php endforeach; ?>
<?php endif; ?>
