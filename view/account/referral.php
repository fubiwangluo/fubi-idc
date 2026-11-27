<?php
/**
 * 用户中心 · 推介计划。
 *
 * @var bool   $referral_enabled
 * @var float  $referral_rate
 * @var string $referral_note
 * @var string $referral_link
 * @var string $referral_code
 * @var array  $invitees
 * @var int    $invitee_count
 * @var array  $records
 * @var int    $record_count
 * @var float  $total_commission
 * @var float  $month_commission
 * @var float  $pending_commission
 * @var bool   $withdraw_enabled
 * @var float  $withdrawable
 * @var float  $min_withdraw
 * @var array  $withdrawals
 */
?>
<?php $recordStatus = array( 'credited' => '已结算', 'pending' => '待结算', 'cancelled' => '已取消', 'reversed' => '已冲回' ); ?>
<?php if ( empty( $referral_enabled ) ) : ?>
	<div class="ac-card">
		<div class="ac-empty">
			<h3>推介计划暂未开启</h3>
			<p>管理员尚未开放推介计划，请稍后再来看看。</p>
			<a class="ac-btn ac-btn--ghost" href="<?php echo fubi_url( 'account' ); ?>">返回用户中心</a>
		</div>
	</div>
<?php else : ?>
	<div class="ac-ref-hero">
		<div class="ac-ref-hero__copy">
			<h2>邀请好友，赚取佣金</h2>
			<p>好友通过你的链接注册并支付账单后，你可以获得账单金额 <b><?php echo e( rtrim( rtrim( number_format( (float) $referral_rate, 2 ), '0' ), '.' ) ); ?>%</b> 的余额奖励，佣金自动到账。</p>
			<div class="ac-ref-hero__meta">
				<span>邀请码 <b><?php echo e( $referral_code ); ?></b></span>
				<span>已邀请 <?php echo (int) $invitee_count; ?> 人</span>
			</div>
		</div>
		<div class="ac-ref-hero__link">
			<label for="ref-link">你的专属邀请链接</label>
			<div class="ac-ref-link">
				<input class="ac-input" id="ref-link" type="text" readonly value="<?php echo e( $referral_link ); ?>">
				<button class="ac-btn ac-btn--primary" type="button" data-ref-copy>复制</button>
			</div>
			<p class="ac-ref-tip" data-ref-copy-tip>复制后发送给好友，对方注册时自动绑定邀请关系。</p>
		</div>
	</div>

	<div class="ac-stats">
		<div class="ac-stat ac-stat--blue">
			<span class="ac-stat__icon"><i class="bi bi-people"></i></span>
			<div class="ac-stat__body">
				<div class="ac-stat__label">邀请人数</div>
				<div class="ac-stat__value"><?php echo (int) $invitee_count; ?></div>
				<div class="ac-stat__hint">已绑定邀请关系的好友</div>
			</div>
		</div>
		<div class="ac-stat ac-stat--green">
			<span class="ac-stat__icon"><i class="bi bi-cash-coin"></i></span>
			<div class="ac-stat__body">
				<div class="ac-stat__label">累计佣金</div>
				<div class="ac-stat__value">&yen;<?php echo e( number_format( (float) $total_commission, 2 ) ); ?></div>
				<div class="ac-stat__hint">已计入账户余额</div>
			</div>
		</div>
		<div class="ac-stat ac-stat--orange">
			<span class="ac-stat__icon"><i class="bi bi-graph-up-arrow"></i></span>
			<div class="ac-stat__body">
				<div class="ac-stat__label">本月佣金</div>
				<div class="ac-stat__value">&yen;<?php echo e( number_format( (float) $month_commission, 2 ) ); ?></div>
				<div class="ac-stat__hint">按账单支付时间统计</div>
			</div>
		</div>
		<div class="ac-stat ac-stat--red">
			<span class="ac-stat__icon"><i class="bi bi-hourglass-split"></i></span>
			<div class="ac-stat__body">
				<div class="ac-stat__label">待结算佣金</div>
				<div class="ac-stat__value">&yen;<?php echo e( number_format( (float) ( $pending_commission ?? 0 ), 2 ) ); ?></div>
				<div class="ac-stat__hint">冻结期结束后自动入账</div>
			</div>
		</div>
	</div>

	<div class="ac-grid-2">
		<div class="ac-card">
			<div class="ac-card__head">
				<h2 class="ac-card__title">邀请记录</h2>
				<span class="ac-card__more">共 <?php echo (int) $invitee_count; ?> 人</span>
			</div>
			<?php if ( empty( $invitees ) ) : ?>
				<div class="ac-empty">
					<h3>还没有邀请好友</h3>
					<p>复制上方邀请链接发给好友，对方注册后会自动出现在这里。</p>
				</div>
			<?php else : ?>
				<div class="ac-table-wrap">
					<table class="ac-table">
						<thead><tr><th>好友</th><th>联系方式</th><th>注册时间</th></tr></thead>
						<tbody>
							<?php foreach ( $invitees as $row ) : ?>
								<tr>
									<td><?php echo e( $row['display_name'] ?: ( '#' . (int) $row['id'] ) ); ?></td>
									<td class="is-muted"><?php echo e( $row['contact'] ); ?></td>
									<td class="is-muted"><?php echo e( $row['created_at'] ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
		</div>

		<div class="ac-card">
			<div class="ac-card__head">
				<h2 class="ac-card__title">佣金明细</h2>
				<span class="ac-card__more">累计 &yen;<?php echo e( number_format( (float) $total_commission, 2 ) ); ?></span>
			</div>
			<?php if ( empty( $records ) ) : ?>
				<div class="ac-empty">
					<h3>暂无佣金</h3>
					<p>好友支付账单后，佣金会自动计入你的账户余额。</p>
				</div>
			<?php else : ?>
				<div class="ac-table-wrap">
					<table class="ac-table">
						<thead><tr><th>账单</th><th>订单金额</th><th>佣金</th><th>状态</th><th>时间</th></tr></thead>
						<tbody>
							<?php foreach ( $records as $row ) : ?>
								<tr>
									<td>
										<div><?php echo e( $row['description'] ); ?></div>
										<div class="is-sub"><?php echo e( rtrim( rtrim( number_format( (float) $row['rate'], 2 ), '0' ), '.' ) ); ?>%</div>
									</td>
									<td>&yen;<?php echo e( number_format( (float) $row['amount'], 2 ) ); ?></td>
									<td><span class="ac-badge ac-badge--success">+&yen;<?php echo e( number_format( (float) $row['commission'], 2 ) ); ?></span></td>
									<td><span class="ac-badge ac-badge--<?php echo 'credited' === $row['status'] ? 'success' : ( 'pending' === $row['status'] ? 'warning' : 'secondary' ); ?>"><?php echo e( $recordStatus[ $row['status'] ] ?? $row['status'] ); ?></span></td>
									<td class="is-muted"><?php echo e( $row['created_at'] ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
				<?php
				$pagerBase  = fubi_url( 'account/referral' );
				$pagerPage  = $record_page ?? 1;
				$pagerPages = $record_pages ?? 1;
				$pagerQuery = array();
				include __DIR__ . '/../partials/pager.php';
				?>
			<?php endif; ?>
		</div>
	</div>

	<?php if ( ! empty( $withdraw_enabled ) ) : ?>
		<div class="ac-card">
			<div class="ac-card__head">
				<div>
					<h2 class="ac-card__title">佣金提现</h2>
					<p class="ac-card__desc">可提现 &yen;<?php echo e( number_format( (float) $withdrawable, 2 ) ); ?>，单次最低 &yen;<?php echo e( number_format( (float) $min_withdraw, 2 ) ); ?>。</p>
				</div>
			</div>
			<form class="ac-form" method="post" action="<?php echo fubi_url( 'account/referral/withdraw' ); ?>" style="max-width:520px">
				<input type="hidden" name="_csrf" value="<?php echo e( csrf_token() ); ?>">
				<div class="row g-2">
					<div class="col-md-4">
						<label class="form-label" for="wd_amount">提现金额</label>
						<input class="ac-input" id="wd_amount" name="amount" type="number" min="<?php echo e( (string) $min_withdraw ); ?>" step="0.01" value="<?php echo e( number_format( (float) $withdrawable, 2, '.', '' ) ); ?>" required>
					</div>
					<div class="col-md-3">
						<label class="form-label" for="wd_method">提现方式</label>
						<select class="ac-select" id="wd_method" name="method">
							<option value="alipay">支付宝</option>
							<option value="wechat">微信</option>
							<option value="bank">银行卡</option>
						</select>
					</div>
					<div class="col-md-5">
						<label class="form-label" for="wd_account">收款账号</label>
						<input class="ac-input" id="wd_account" name="account" type="text" maxlength="190" placeholder="支付宝账号 / 微信号 / 银行卡号" required>
					</div>
				</div>
				<button class="ac-btn ac-btn--primary" type="submit" style="margin-top:12px">申请提现</button>
			</form>
			<?php if ( ! empty( $withdrawals ) ) : ?>
				<div class="ac-table-wrap" style="margin-top:16px">
					<table class="ac-table">
						<thead><tr><th>金额</th><th>方式</th><th>状态</th><th>申请时间</th><th>备注</th></tr></thead>
						<tbody>
							<?php foreach ( $withdrawals as $w ) : ?>
								<?php $wm = array( 'pending' => '待审核', 'approved' => '已通过', 'rejected' => '已驳回' ); ?>
								<tr>
									<td>&yen;<?php echo e( number_format( (float) $w['amount'], 2 ) ); ?></td>
									<td><?php echo e( array( 'alipay' => '支付宝', 'wechat' => '微信', 'bank' => '银行卡' )[ $w['method'] ] ?? $w['method'] ); ?></td>
									<td><span class="ac-badge ac-badge--<?php echo 'approved' === $w['status'] ? 'success' : ( 'rejected' === $w['status'] ? 'danger' : 'warning' ); ?>"><?php echo e( $wm[ $w['status'] ] ?? $w['status'] ); ?></span></td>
									<td class="is-muted"><?php echo e( $w['created_at'] ); ?></td>
									<td class="is-muted"><?php echo e( $w['note'] ?: '—' ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<div class="ac-card">
		<div class="ac-ref-note">
			<i class="bi bi-info-circle"></i>
			<div>
				<b>推介说明</b>
				<p><?php echo e( $referral_note ); ?></p>
				<p class="is-muted">佣金在好友账单支付成功后进入冻结期，冻结期结束后自动计入账户余额，可直接用于新购、续费。退款账单会撤销或扣回对应佣金。</p>
			</div>
		</div>
	</div>

	<script>
	(function () {
		var btn = document.querySelector('[data-ref-copy]');
		var input = document.getElementById('ref-link');
		var tip = document.querySelector('[data-ref-copy-tip]');
		if (!btn || !input) { return; }
		btn.addEventListener('click', function () {
			var value = input.value;
			var done = function () {
				if (tip) { tip.textContent = '邀请链接已复制，快去分享吧。'; }
				btn.textContent = '已复制';
				setTimeout(function () { btn.textContent = '复制'; }, 1800);
			};
			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(value).then(done).catch(function () {
					input.select();
					document.execCommand('copy');
					done();
				});
			} else {
				input.select();
				document.execCommand('copy');
				done();
			}
		});
	})();
	</script>
<?php endif; ?>
