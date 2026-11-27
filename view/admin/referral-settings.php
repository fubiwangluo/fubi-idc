<?php
/**
 * 后台 · 推介设置。
 *
 * @var array $settings
 */
$enabled = '1' === (string) ( $settings['referral_enabled'] ?? '0' );
$rate    = (string) ( $settings['referral_rate'] ?? '5.00' );
$note    = (string) ( $settings['referral_note'] ?? '' );
$hold    = (string) ( $settings['referral_hold_days'] ?? '7' );
$wdEnabled = '1' === (string) ( $settings['referral_withdraw_enabled'] ?? '0' );
$wdMin   = (string) ( $settings['referral_min_withdraw'] ?? '10' );
?>
<?php include __DIR__ . '/partials/marketing-tabs.php'; ?>

<form method="post" action="<?php echo fubi_url( 'admin/settings/referral' ); ?>">
	<?php echo admin_csrf_field(); ?>
	<input type="hidden" name="action" value="save">

	<div class="admin-card">
		<div class="admin-card__head">
			<div>
				<h3 class="admin-card__title">推介计划</h3>
				<p class="admin-card__desc">客户邀请好友注册并支付账单后，系统按比例把佣金计入邀请人余额。</p>
			</div>
			<span class="badge text-bg-<?php echo $enabled ? 'success' : 'secondary'; ?>"><?php echo $enabled ? '已开启' : '未开启'; ?></span>
		</div>

		<div class="auth-toggle-grid" style="grid-template-columns:1fr">
			<label class="auth-toggle">
				<input type="checkbox" name="referral_enabled" value="1" id="referral_enabled" <?php echo $enabled ? 'checked' : ''; ?>>
				<span class="auth-toggle__body">
					<span class="auth-toggle__title">开启推介计划</span>
					<span class="auth-toggle__desc">开启后用户中心显示「推介计划」，邀请链接和佣金结算同时生效。</span>
				</span>
				<span class="auth-toggle__switch" aria-hidden="true"><span></span></span>
			</label>
		</div>

		<div class="row g-3" style="margin-top:4px">
			<div class="col-md-4">
				<label class="form-label" for="referral_rate">佣金比例（%）</label>
				<input class="form-control" id="referral_rate" name="referral_rate" type="number" step="0.01" min="0" max="100" value="<?php echo e( $rate ); ?>">
				<div class="form-text">按被邀请人已支付账单金额计算，例如 5% 表示 100 元账单返 5 元余额。</div>
			</div>
			<div class="col-md-4">
				<label class="form-label" for="referral_hold_days">佣金冻结期（天）</label>
				<input class="form-control" id="referral_hold_days" name="referral_hold_days" type="number" min="0" max="365" value="<?php echo e( $hold ); ?>">
				<div class="form-text">账单支付后先记为待结算，满 N 天再计入余额；退款会撤销未结算佣金。</div>
			</div>
			<div class="col-md-8">
				<label class="form-label" for="referral_note">推介说明</label>
				<textarea class="form-control" id="referral_note" name="referral_note" rows="3" maxlength="500"><?php echo e( $note ); ?></textarea>
				<div class="form-text">显示在用户中心推介计划页面底部。</div>
			</div>
		</div>

		<hr class="my-3">
		<div class="row g-3 align-items-center">
			<div class="col-md-8">
				<label class="auth-toggle" style="margin:0">
					<input type="checkbox" name="referral_withdraw_enabled" value="1" id="referral_withdraw_enabled" <?php echo $wdEnabled ? 'checked' : ''; ?>>
					<span class="auth-toggle__body">
						<span class="auth-toggle__title">开启佣金提现</span>
						<span class="auth-toggle__desc">客户可对已结算佣金发起提现，后台审核后线下打款；驳回自动退回余额。</span>
					</span>
					<span class="auth-toggle__switch" aria-hidden="true"><span></span></span>
				</label>
			</div>
			<div class="col-md-4">
				<label class="form-label" for="referral_min_withdraw">最低提现金额（元）</label>
				<input class="form-control" id="referral_min_withdraw" name="referral_min_withdraw" type="number" min="1" step="0.01" value="<?php echo e( $wdMin ); ?>">
			</div>
		</div>

		<div class="admin-card__foot d-flex justify-content-end">
			<button class="btn btn-primary" type="submit">保存设置</button>
		</div>
	</div>
</form>

<div class="admin-card">
	<div class="admin-card__head">
		<div>
			<h3 class="admin-card__title">结算规则</h3>
			<p class="admin-card__desc">系统按以下规则自动处理，无需人工审核。</p>
		</div>
	</div>
	<ul class="small text-muted mb-0" style="line-height:2">
		<li>客户通过邀请链接注册时自动绑定邀请关系，一个账号只能绑定一次。</li>
		<li>被邀请人每笔账单支付成功后，按账单金额 × 佣金比例计算佣金。</li>
		<li>佣金直接计入邀请人账户余额，并写入「交易记录」，类型为「推介佣金」。</li>
		<li>同一账单只结算一次；退款不会自动扣回佣金，如需处理可在余额调整中人工处理。</li>
		<li>自己邀请自己、同一账号重复绑定不会产生佣金。</li>
	</ul>
</div>
