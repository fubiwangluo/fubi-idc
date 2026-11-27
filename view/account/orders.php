<?php
/**
 * 我的订单。
 *
 * @var array $rows
 */
$typeMap   = array( 'new' => '新购', 'renew' => '续费' );
$statusMap = array( 'unpaid' => '待支付', 'paid' => '已支付', 'cancelled' => '已取消', 'refunded' => '已退款' );
?>
<div class="ac-card">
	<div class="ac-card__head">
		<div>
			<h2 class="ac-card__title">我的订单</h2>
			<p class="ac-card__desc">订单与账单一一对应,支付请到账单列表完成。</p>
		</div>
		<a class="ac-card__more" href="<?php echo fubi_url( 'account/invoices' ); ?>">去账单列表</a>
	</div>

	<?php if ( empty( $rows ) ) : ?>
		<div class="ac-empty">
			<h3>暂无订单</h3>
			<p>选购产品或续费后,订单会显示在这里。</p>
			<a class="ac-btn ac-btn--primary" href="<?php echo fubi_url( 'account/products' ); ?>">去订购</a>
		</div>
	<?php else : ?>
		<div class="ac-table-wrap">
			<table class="ac-table">
				<thead><tr><th>订单号</th><th>内容</th><th>类型</th><th>金额</th><th>状态</th><th>创建时间</th><th>支付时间</th></tr></thead>
				<tbody>
					<?php foreach ( $rows as $o ) : ?>
						<tr>
							<td class="is-muted"><?php echo e( $o['number'] ); ?></td>
							<td>
								<?php if ( empty( $o['items_decoded'] ) ) : ?>
									<span class="is-muted">—</span>
								<?php else : ?>
									<?php foreach ( $o['items_decoded'] as $it ) : ?>
										<div>
											<?php echo e( $it['name'] ?? '商品' ); ?>
											<?php if ( ! empty( $it['cycle'] ) ) : ?><span class="is-sub"><?php echo e( cycle_name( (string) $it['cycle'] ) ); ?><?php echo ! empty( $it['qty'] ) ? ' × ' . (int) $it['qty'] : ''; ?></span><?php endif; ?>
										</div>
									<?php endforeach; ?>
								<?php endif; ?>
							</td>
							<td><?php echo e( $typeMap[ $o['type'] ] ?? $o['type'] ); ?></td>
							<td>&yen;<?php echo e( money( (float) $o['amount'] ) ); ?></td>
							<td><span class="ac-badge ac-badge--<?php echo e( account_badge_class( $o['status'] ) ); ?>"><?php echo e( $statusMap[ $o['status'] ] ?? $o['status'] ); ?></span></td>
							<td class="is-muted"><?php echo e( $o['created_at'] ); ?></td>
							<td class="is-muted"><?php echo e( $o['paid_at'] ?: '—' ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</div>
