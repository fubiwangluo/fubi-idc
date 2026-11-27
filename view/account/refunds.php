<?php
/**
 * 退款历史。
 *
 * @var array $rows
 * @var array $refundable
 */
$statusMap = array( 'pending' => '待审批', 'approved' => '已退款', 'rejected' => '已驳回' );
?>
<div class="ac-card">
	<div class="ac-card__head">
		<div>
			<h2 class="ac-card__title">申请退款</h2>
			<p class="ac-card__desc">可对已支付且未申请过退款的账单提交申请,后台审批通过后金额退回余额。</p>
		</div>
	</div>

	<?php if ( empty( $refundable ) ) : ?>
		<p class="ac-note">暂无可申请退款的账单。如果账单尚未支付,请先在账单列表支付或取消。</p>
	<?php else : ?>
		<form class="ac-form" method="post" action="<?php echo fubi_url( 'account/refunds/request' ); ?>">
			<input type="hidden" name="_csrf" value="<?php echo e( csrf_token() ); ?>">
			<div class="ac-field">
				<label for="refund_invoice">选择账单</label>
				<select class="ac-select" id="refund_invoice" name="invoice_id" required>
					<?php foreach ( $refundable as $inv ) : ?>
						<option value="<?php echo (int) $inv['id']; ?>">
							<?php echo e( $inv['number'] ); ?> · ¥<?php echo e( money( (float) $inv['total'] ) ); ?> · <?php echo e( $inv['paid_at'] ?: $inv['created_at'] ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="ac-field">
				<label for="refund_reason">退款原因</label>
				<textarea class="ac-textarea" id="refund_reason" name="reason" maxlength="255" placeholder="请说明退款原因,便于客服审核" required></textarea>
			</div>
			<button class="ac-btn ac-btn--primary" type="submit">提交退款申请</button>
		</form>
	<?php endif; ?>
</div>

<div class="ac-card">
	<div class="ac-card__head"><h2 class="ac-card__title">退款记录</h2></div>
	<?php if ( empty( $rows ) ) : ?>
		<div class="ac-empty"><h3>暂无退款记录</h3><p>提交退款申请后会显示在这里。</p></div>
	<?php else : ?>
		<div class="ac-table-wrap">
			<table class="ac-table">
				<thead><tr><th>退款单号</th><th>关联账单</th><th>金额</th><th>原因</th><th>状态</th><th>申请时间</th><th>审批时间</th></tr></thead>
				<tbody>
					<?php foreach ( $rows as $r ) : ?>
						<tr>
							<td><?php echo e( $r['number'] ); ?></td>
							<td class="is-muted"><?php echo $r['invoice_id'] ? '#' . (int) $r['invoice_id'] : '—'; ?></td>
							<td>&yen;<?php echo e( money( (float) $r['amount'] ) ); ?></td>
							<td><?php echo e( $r['reason'] ); ?></td>
							<td>
								<span class="ac-badge ac-badge--<?php echo e( account_badge_class( $r['status'] ) ); ?>"><?php echo e( $statusMap[ $r['status'] ] ?? $r['status'] ); ?></span>
								<?php if ( $r['admin_note'] ) : ?><div class="is-sub"><?php echo e( $r['admin_note'] ); ?></div><?php endif; ?>
							</td>
							<td class="is-muted"><?php echo e( $r['created_at'] ); ?></td>
							<td class="is-muted"><?php echo e( $r['reviewed_at'] ?: '—' ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</div>
