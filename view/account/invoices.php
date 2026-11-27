<?php
/**
 * 账单列表。
 *
 * @var array  $invoices
 * @var string $balance
 */
$typeMap = array( 'new' => '新购', 'renew' => '续费', 'recharge' => '充值' );
?>
<div class="ac-alert ac-alert--info">
	当前余额 <strong>&yen;<?php echo e( $balance ); ?></strong>。账单可以直接使用余额支付;线下转账请联系客服,由后台确认收款。
</div>

<div class="ac-card">
	<?php if ( empty( $invoices ) ) : ?>
		<div class="ac-empty">
			<h3>暂无账单</h3>
			<p>购买、续费或充值后生成的账单会显示在这里。</p>
		</div>
	<?php else : ?>
		<div class="ac-table-wrap">
			<table class="ac-table">
				<thead>
					<tr><th>账单</th><th>类型</th><th>金额</th><th>状态</th><th>到期时间</th><th>创建时间</th><th>操作</th></tr>
				</thead>
				<tbody>
					<?php foreach ( $invoices as $inv ) : ?>
						<?php
						$items = json_decode( (string) $inv['items'], true );
						$first = is_array( $items ) && ! empty( $items ) ? $items[0] : array();
						?>
						<tr>
							<td>
								<div><?php echo e( $first['name'] ?? '账单 ' . $inv['number'] ); ?></div>
								<div class="is-sub"><?php echo e( $inv['number'] ); ?><?php echo ! empty( $first['cycle'] ) ? ' · ' . e( cycle_name( (string) $first['cycle'] ) ) : ''; ?><?php echo ! empty( $first['qty'] ) ? ' × ' . (int) $first['qty'] : ''; ?><?php echo (float) $inv['discount'] > 0 ? ' · 优惠 -¥' . e( money( (float) $inv['discount'] ) ) : ''; ?></div>
							</td>
							<td><?php echo e( $typeMap[ $inv['type'] ] ?? $inv['type'] ); ?></td>
							<td>&yen;<?php echo e( money( (float) $inv['total'] ) ); ?></td>
							<td><span class="ac-badge ac-badge--<?php echo e( account_badge_class( $inv['status'] ) ); ?>"><?php echo e( status_label( $inv['status'] ) ); ?></span></td>
							<td class="is-muted"><?php echo e( $inv['due_at'] ?: '—' ); ?></td>
							<td class="is-muted"><?php echo e( $inv['created_at'] ); ?></td>
							<td>
								<?php if ( 'unpaid' === $inv['status'] ) : ?>
									<div class="d-flex flex-wrap gap-2">
										<button class="ac-btn ac-btn--sm ac-btn--primary" type="button"
											data-pay-invoice="<?php echo (int) $inv['id']; ?>"
											data-pay-amount="<?php echo e( money( (float) $inv['total'] ) ); ?>"
											data-pay-number="<?php echo e( $inv['number'] ); ?>">去支付</button>
										<form method="post" action="<?php echo fubi_url( 'account/invoices/' . (int) $inv['id'] . '/cancel' ); ?>" onsubmit="return confirm('确认取消这笔未支付账单吗？');">
											<input type="hidden" name="_csrf" value="<?php echo e( csrf_token() ); ?>">
											<button class="ac-btn ac-btn--sm" type="submit">取消</button>
										</form>
									</div>
								<?php else : ?>
									<div class="is-muted"><?php echo e( $inv['paid_at'] ?: '—' ); ?></div>
									<div class="d-flex flex-wrap gap-2" style="margin-top:4px">
										<a class="ac-btn ac-btn--sm" href="<?php echo fubi_url( 'account/invoice-requests?invoice=' . (int) $inv['id'] ); ?>">申请发票</a>
										<a class="ac-btn ac-btn--sm" href="<?php echo fubi_url( 'account/refunds' ); ?>">申请退款</a>
									</div>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</div>

<?php
$pagerBase  = fubi_url( 'account/invoices' );
$pagerPage  = $pager_page ?? 1;
$pagerPages = $pager_pages ?? 1;
$pagerQuery = array();
include __DIR__ . '/../partials/pager.php';
?>

<script>
(function () {
	function openPay(id, amount, number) {
		if (!window.FubiPay) { return; }
		window.FubiPay.openInvoice(id, {
			amount: amount,
			number: number,
			title: '账单支付',
			successUrl: <?php echo json_encode( fubi_url( 'account/invoices' ) ); ?>
		});
	}
	Array.prototype.forEach.call(document.querySelectorAll('[data-pay-invoice]'), function (btn) {
		btn.addEventListener('click', function () {
			openPay(btn.getAttribute('data-pay-invoice'), btn.getAttribute('data-pay-amount'), btn.getAttribute('data-pay-number'));
		});
	});
	window.addEventListener('DOMContentLoaded', function () {
		try {
			var id = new URLSearchParams(window.location.search).get('pay_invoice');
			if (id) { openPay(id, 0, ''); }
		} catch (e) {}
	});
})();
</script>
