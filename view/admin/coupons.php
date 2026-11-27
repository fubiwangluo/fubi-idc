<?php
/**
 * 后台 · 优惠码列表。
 *
 * @var array $rows
 * @var string $q
 */
?>
<?php include __DIR__ . '/partials/marketing-tabs.php'; ?>

<div class="admin-card">
	<div class="admin-card__head">
		<div>
			<h2 class="admin-card__title">优惠码</h2>
			<p class="admin-card__desc">支持固定金额或百分比折扣，可限制有效期、使用次数和适用商品。</p>
		</div>
		<?php if ( admin_can( 'coupon.manage' ) ) : ?>
			<a class="btn btn-primary" href="<?php echo fubi_url( 'admin/coupons/create' ); ?>"><i class="bi bi-plus-lg"></i> 新建优惠码</a>
		<?php endif; ?>
	</div>

	<form class="admin-filter mb-3" method="get" action="<?php echo fubi_url( 'admin/coupons' ); ?>">
		<input class="form-control" type="search" name="q" value="<?php echo e( $q ); ?>" placeholder="搜索优惠码 / 名称">
		<button class="btn btn-primary" type="submit">搜索</button>
		<a class="btn btn-light" href="<?php echo fubi_url( 'admin/coupons' ); ?>">重置</a>
	</form>

	<?php if ( empty( $rows ) ) : ?>
		<p class="text-muted small mb-0">暂无优惠码。</p>
	<?php else : ?>
		<div class="table-wrap">
			<table class="table table-hover align-middle">
				<thead><tr><th>优惠码</th><th>名称</th><th>优惠</th><th>续费价</th><th>门槛</th><th>适用范围</th><th>已用/上限</th><th>有效期</th><th>状态</th><th>操作</th></tr></thead>
				<tbody>
					<?php foreach ( $rows as $row ) : ?>
						<?php
						$value = 'percent' === $row['type']
							? rtrim( rtrim( number_format( (float) $row['value'], 2 ), '0' ), '.' ) . '%'
							: '¥' . number_format( (float) $row['value'], 2 );
						$limit = (int) $row['total_limit'] > 0 ? (int) $row['total_limit'] : '不限';
						?>
						<tr>
							<td><b><?php echo e( $row['code'] ); ?></b></td>
							<td><?php echo e( $row['name'] ?: '—' ); ?></td>
							<td><?php echo e( $value ); ?><?php if ( 'percent' === $row['type'] && (float) $row['max_discount'] > 0 ) : ?><div class="small text-muted">最多减 ¥<?php echo e( number_format( (float) $row['max_discount'], 2 ) ); ?></div><?php endif; ?></td>
							<td class="small"><?php echo 'same' === ( $row['renew_mode'] ?? 'original' ) ? '续费同价' : '续费原价'; ?></td>
							<td><?php echo (float) $row['min_amount'] > 0 ? '满 ¥' . e( number_format( (float) $row['min_amount'], 2 ) ) : '无门槛'; ?></td>
							<td class="small text-muted">
								<?php
								$pids = json_decode( (string) ( $row['product_ids'] ?? '' ), true );
								$pids = is_array( $pids ) ? array_filter( array_map( 'intval', $pids ) ) : array();
								$cys  = json_decode( (string) ( $row['cycles'] ?? '' ), true );
								$cys  = is_array( $cys ) ? array_map( 'strval', $cys ) : array();
								$cyLabels = array();
								foreach ( $cys as $cy ) {
									$cyLabels[] = cycles()[ $cy ][0] ?? $cy;
								}
								?>
								<?php echo $pids ? count( $pids ) . ' 个商品' : '全部商品'; ?><br>
								<?php echo $cyLabels ? e( implode( '、', $cyLabels ) ) : '全部周期'; ?>
							</td>
							<td><?php echo (int) $row['used_count']; ?> / <?php echo e( (string) $limit ); ?></td>
							<td class="text-muted small">
								<?php echo e( $row['starts_at'] ?: '不限' ); ?><br>
								<?php echo e( $row['ends_at'] ?: '不限' ); ?>
							</td>
							<td><span class="badge text-bg-<?php echo (int) $row['status'] === 1 ? 'success' : 'secondary'; ?>"><?php echo (int) $row['status'] === 1 ? '启用' : '停用'; ?></span></td>
							<td>
								<?php if ( admin_can( 'coupon.manage' ) ) : ?>
									<div class="d-flex flex-wrap gap-1">
										<a class="btn btn-sm btn-light" href="<?php echo fubi_url( 'admin/coupons/' . (int) $row['id'] . '/edit' ); ?>">编辑</a>
										<form method="post" action="<?php echo fubi_url( 'admin/coupons/' . (int) $row['id'] . '/toggle' ); ?>">
											<?php echo admin_csrf_field(); ?>
											<button class="btn btn-sm btn-light" type="submit"><?php echo (int) $row['status'] === 1 ? '停用' : '启用'; ?></button>
										</form>
										<form method="post" action="<?php echo fubi_url( 'admin/coupons/' . (int) $row['id'] . '/delete' ); ?>" onsubmit="return confirm('确认删除该优惠码吗？已有使用记录时不能删除。');">
											<?php echo admin_csrf_field(); ?>
											<button class="btn btn-sm btn-light text-danger" type="submit">删除</button>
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
	<?php endif; ?>
</div>
