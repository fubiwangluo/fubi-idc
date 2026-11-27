<?php
/**
 * 交易记录。
 *
 * @var array  $rows
 * @var string $balance
 */
?>
<div class="ac-alert ac-alert--info">当前余额 <strong>&yen;<?php echo e( $balance ); ?></strong>。以下为最近 300 条余额流水。</div>

<div class="ac-card">
	<?php if ( empty( $rows ) ) : ?>
		<div class="ac-empty"><h3>暂无交易记录</h3><p>充值、支付或余额调整后会显示在这里。</p></div>
	<?php else : ?>
		<div class="ac-table-wrap">
			<table class="ac-table">
				<thead><tr><th>时间</th><th>类型</th><th>说明</th><th>金额</th></tr></thead>
				<tbody>
					<?php foreach ( $rows as $r ) : ?>
						<?php $in = 'in' === $r['direction']; ?>
						<tr>
							<td class="is-muted"><?php echo e( $r['created_at'] ); ?></td>
							<td><?php echo e( account_credit_type_label( $r['type'] ) ); ?></td>
							<td><?php echo e( $r['description'] ); ?></td>
							<td style="color:<?php echo $in ? '#00862A' : '#F53F3F'; ?>;font-weight:600"><?php echo $in ? '+' : '-'; ?>&yen;<?php echo e( money( (float) $r['amount'] ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</div>
<?php
$pagerBase  = fubi_url( 'account/transactions' );
$pagerPage  = $pager_page ?? 1;
$pagerPages = $pager_pages ?? 1;
$pagerQuery = array();
include __DIR__ . '/../partials/pager.php';
?>
