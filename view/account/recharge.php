<?php
/**
 * 账户充值。
 *
 * @var string $balance
 * @var array  $history
 * @var string $error
 * @var string $contact_phone
 * @var string $contact_email
 * @var string $qq_group
 */
$statusMap = array( 'pending' => '待确认', 'paid' => '已到账', 'cancelled' => '已取消' );
$modalMethods = array();
foreach ( ( $methods ?? array() ) as $mKey => $mName ) {
	$modalMethods[] = array( 'key' => (string) $mKey, 'label' => (string) $mName );
}
$modalMethods[] = array( 'key' => 'offline', 'label' => '线下转账（人工确认）' );
?>
<div class="ac-recharge-grid">
	<div class="ac-card">
		<div class="ac-card__head">
			<div>
				<h2 class="ac-card__title">充值申请</h2>
				<p class="ac-card__desc">当前余额 &yen;<?php echo e( $balance ); ?></p>
			</div>
		</div>

		<?php if ( ! empty( $error ) ) : ?>
			<div class="ac-alert ac-alert--danger"><?php echo e( $error ); ?></div>
		<?php endif; ?>

		<form class="ac-form" id="rechargeForm" method="post" action="<?php echo fubi_url( 'account/recharge' ); ?>"
			data-methods="<?php echo e( json_encode( $modalMethods, JSON_UNESCAPED_UNICODE ) ); ?>">
			<input type="hidden" name="_csrf" value="<?php echo e( csrf_token() ); ?>">
			<div class="ac-field">
				<label for="recharge_amount">充值金额(元)</label>
				<input class="ac-input" id="recharge_amount" name="amount" type="number" min="1" max="100000" step="0.01" placeholder="例如 100" required>
			</div>
			<div class="ac-field">
				<label for="recharge_note">备注</label>
				<textarea class="ac-textarea" id="recharge_note" name="note" maxlength="200" placeholder="可填写转账户名、转账时间或订单号（在线支付可不填）"></textarea>
			</div>
			<button class="ac-btn ac-btn--primary" type="submit">去支付</button>
			<p class="ac-note" style="margin-top:8px">点击后选择余额之外的其他方式，支持支付宝扫码或跳转第三方支付；线下转账需联系客服确认。</p>
		</form>
	</div>

	<div class="ac-card">
		<div class="ac-card__head"><h2 class="ac-card__title">线下转账说明</h2></div>
		<div class="ac-contact">
			<?php if ( $contact_phone ) : ?><div><span>客服电话:</span><?php echo e( $contact_phone ); ?></div><?php endif; ?>
			<?php if ( $contact_email ) : ?><div><span>客服邮箱:</span><?php echo e( $contact_email ); ?></div><?php endif; ?>
			<?php if ( $qq_group ) : ?><div><span>QQ 群:</span><?php echo e( $qq_group ); ?></div><?php endif; ?>
			<?php if ( ! $contact_phone && ! $contact_email && ! $qq_group ) : ?><div class="is-muted">请联系客服获取收款账户信息。</div><?php endif; ?>
		</div>
		<p class="ac-note" style="margin-top:12px">提交申请后请完成转账,并把充值单号/转账凭证发给客服。后台确认后余额会自动到账,交易记录中可查看。</p>
	</div>
</div>

<div class="ac-card">
	<div class="ac-card__head"><h2 class="ac-card__title">充值记录</h2></div>
	<?php if ( empty( $history ) ) : ?>
		<div class="ac-empty"><h3>暂无充值记录</h3><p>提交充值申请后会显示在这里。</p></div>
	<?php else : ?>
		<div class="ac-table-wrap">
			<table class="ac-table">
				<thead><tr><th>充值单号</th><th>金额</th><th>状态</th><th>提交时间</th><th>到账时间</th></tr></thead>
				<tbody>
					<?php foreach ( $history as $r ) : ?>
						<tr>
							<td><?php echo e( $r['number'] ); ?><?php if ( $r['note'] ) : ?><div class="is-sub"><?php echo e( $r['note'] ); ?></div><?php endif; ?></td>
							<td>&yen;<?php echo e( money( (float) $r['amount'] ) ); ?></td>
							<td><span class="ac-badge ac-badge--<?php echo e( account_badge_class( $r['status'] ) ); ?>"><?php echo e( $statusMap[ $r['status'] ] ?? $r['status'] ); ?></span></td>
							<td class="is-muted"><?php echo e( $r['created_at'] ); ?></td>
							<td class="is-muted"><?php echo e( $r['paid_at'] ?: '—' ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</div>

<script>
(function () {
	var form = document.getElementById('rechargeForm');
	if (!form) { return; }
	form.addEventListener('submit', function (event) {
		event.preventDefault();
		var amountInput = document.getElementById('recharge_amount');
		var amount = parseFloat(amountInput ? amountInput.value : 0);
		if (!isFinite(amount) || amount < 1 || amount > 100000) {
			if (window.Swal) { Swal.fire({ icon: 'warning', title: '金额不正确', text: '充值金额需在 1–100000 元之间。' }); }
			else { alert('充值金额需在 1–100000 元之间。'); }
			if (amountInput) { amountInput.focus(); }
			return;
		}
		var note = document.getElementById('recharge_note');
		var methods = [];
		try { methods = JSON.parse(form.getAttribute('data-methods') || '[]'); } catch (e) { methods = []; }
		if (window.FubiPay) {
			window.FubiPay.openRecharge({
				amount: amount,
				note: note ? note.value : '',
				methods: methods,
				successUrl: window.location.href
			});
		} else {
			form.submit();
		}
	});
})();
</script>
