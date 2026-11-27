<?php
/**
 * 后台 · 服务到期策略。
 *
 * @var array $settings
 * @var array $stats
 */
$enabled   = '1' === (string) ( $settings['service_lifecycle_enabled'] ?? '0' );
$autoSus   = '1' === (string) ( $settings['service_auto_suspend'] ?? '1' );
$autoTer   = '1' === (string) ( $settings['service_auto_terminate'] ?? '1' );
$remindMail= '1' === (string) ( $settings['service_remind_mail'] ?? '1' );
$remindSms = '1' === (string) ( $settings['service_remind_sms'] ?? '0' );
$remind    = (string) ( $settings['service_remind_days'] ?? '7,3,1' );
$suspend   = (string) ( $settings['service_suspend_days'] ?? '3' );
$terminate = (string) ( $settings['service_terminate_days'] ?? '7' );
$invExpire = '1' === (string) ( $settings['invoice_expire_enabled'] ?? '0' );
$invHours  = (string) ( $settings['invoice_expire_hours'] ?? '72' );
?>
<div class="admin-stats">
	<div class="admin-stat admin-stat--orange">
		<span class="admin-stat__icon"><i class="bi bi-alarm"></i></span>
		<div>
			<div class="admin-stat__label">即将到期</div>
			<div class="admin-stat__value"><?php echo (int) $stats['expiring']; ?></div>
		</div>
	</div>
	<div class="admin-stat admin-stat--red">
		<span class="admin-stat__icon"><i class="bi bi-exclamation-triangle"></i></span>
		<div>
			<div class="admin-stat__label">已逾期未暂停</div>
			<div class="admin-stat__value"><?php echo (int) $stats['overdue']; ?></div>
		</div>
	</div>
	<div class="admin-stat">
		<span class="admin-stat__icon"><i class="bi bi-pause-circle"></i></span>
		<div>
			<div class="admin-stat__label">已暂停服务</div>
			<div class="admin-stat__value"><?php echo (int) $stats['suspended']; ?></div>
		</div>
	</div>
	<div class="admin-stat admin-stat--green">
		<span class="admin-stat__icon"><i class="bi bi-archive"></i></span>
		<div>
			<div class="admin-stat__label">已终止服务</div>
			<div class="admin-stat__value"><?php echo (int) $stats['terminated']; ?></div>
		</div>
	</div>
</div>

<form method="post" action="<?php echo fubi_url( 'admin/settings/lifecycle' ); ?>">
	<?php echo admin_csrf_field(); ?>
	<input type="hidden" name="action" value="save">

	<div class="admin-card">
		<div class="admin-card__head">
			<div>
				<h3 class="admin-card__title">服务到期策略</h3>
				<p class="admin-card__desc">到期前提醒，到期后按宽限期暂停，暂停超期后终止；本地状态先变更，上游失败自动重试。</p>
			</div>
			<span class="badge text-bg-<?php echo $enabled ? 'success' : 'secondary'; ?>"><?php echo $enabled ? '已启用' : '未启用'; ?></span>
		</div>

		<div class="auth-toggle-grid" style="grid-template-columns:1fr">
			<label class="auth-toggle">
				<input type="checkbox" name="service_lifecycle_enabled" value="1" id="service_lifecycle_enabled" <?php echo $enabled ? 'checked' : ''; ?>>
				<span class="auth-toggle__body">
					<span class="auth-toggle__title">启用服务到期处理</span>
					<span class="auth-toggle__desc">关闭后不会发送到期提醒，也不会自动暂停或终止服务。</span>
				</span>
				<span class="auth-toggle__switch" aria-hidden="true"><span></span></span>
			</label>
			<label class="auth-toggle">
				<input type="checkbox" name="service_auto_suspend" value="1" id="service_auto_suspend" <?php echo $autoSus ? 'checked' : ''; ?>>
				<span class="auth-toggle__body">
					<span class="auth-toggle__title">到期未续费自动暂停</span>
					<span class="auth-toggle__desc">超过宽限期仍未续费时，把服务状态改为已暂停，并调用上游暂停。</span>
				</span>
				<span class="auth-toggle__switch" aria-hidden="true"><span></span></span>
			</label>
			<label class="auth-toggle">
				<input type="checkbox" name="service_auto_terminate" value="1" id="service_auto_terminate" <?php echo $autoTer ? 'checked' : ''; ?>>
				<span class="auth-toggle__body">
					<span class="auth-toggle__title">暂停超期自动终止</span>
					<span class="auth-toggle__desc">暂停超过终止宽限期后，把服务状态改为已终止，并调用上游删除。</span>
				</span>
				<span class="auth-toggle__switch" aria-hidden="true"><span></span></span>
			</label>
			<label class="auth-toggle">
				<input type="checkbox" name="service_remind_mail" value="1" id="service_remind_mail" <?php echo $remindMail ? 'checked' : ''; ?>>
				<span class="auth-toggle__body">
					<span class="auth-toggle__title">同时发送到期邮件</span>
					<span class="auth-toggle__desc">除站内信外，向客户邮箱发送到期提醒；邮件服务未配置时只发站内信。</span>
				</span>
				<span class="auth-toggle__switch" aria-hidden="true"><span></span></span>
			</label>
			<label class="auth-toggle">
				<input type="checkbox" name="service_remind_sms" value="1" id="service_remind_sms" <?php echo $remindSms ? 'checked' : ''; ?>>
				<span class="auth-toggle__body">
					<span class="auth-toggle__title">同时发送到期短信</span>
					<span class="auth-toggle__desc">向客户绑定手机号发送到期/暂停/终止通知；需在短信设置中启用通道，同一号码每天最多 10 条。</span>
				</span>
				<span class="auth-toggle__switch" aria-hidden="true"><span></span></span>
			</label>
		</div>

		<div class="row g-3" style="margin-top:4px">
			<div class="col-md-4">
				<label class="form-label" for="service_remind_days">到期提醒天数</label>
				<input class="form-control" id="service_remind_days" name="service_remind_days" value="<?php echo e( $remind ); ?>" placeholder="7,3,1">
				<div class="form-text">逗号分隔，例如 7,3,1 表示到期前 7 天、3 天、1 天各提醒一次。</div>
			</div>
			<div class="col-md-4">
				<label class="form-label" for="service_suspend_days">到期后暂停宽限（天）</label>
				<input class="form-control" id="service_suspend_days" name="service_suspend_days" type="number" min="0" max="365" value="<?php echo e( $suspend ); ?>">
				<div class="form-text">到期后超过 N 天仍未续费则暂停；0 表示到期立即暂停。</div>
			</div>
			<div class="col-md-4">
				<label class="form-label" for="service_terminate_days">暂停后终止宽限（天）</label>
				<input class="form-control" id="service_terminate_days" name="service_terminate_days" type="number" min="0" max="365" value="<?php echo e( $terminate ); ?>">
				<div class="form-text">暂停后超过 N 天仍未续费则终止；0 表示暂停后立即终止。</div>
			</div>
		</div>

		<hr class="my-3">
		<div class="row g-3 align-items-center">
			<div class="col-md-8">
				<label class="auth-toggle" style="margin:0">
					<input type="checkbox" name="invoice_expire_enabled" value="1" id="invoice_expire_enabled" <?php echo $invExpire ? 'checked' : ''; ?>>
					<span class="auth-toggle__body">
						<span class="auth-toggle__title">自动取消超时未支付账单</span>
						<span class="auth-toggle__desc">超过有效期的未支付账单自动取消，并回补已占用库存。</span>
					</span>
					<span class="auth-toggle__switch" aria-hidden="true"><span></span></span>
				</label>
			</div>
			<div class="col-md-4">
				<label class="form-label" for="invoice_expire_hours">账单有效期（小时）</label>
				<input class="form-control" id="invoice_expire_hours" name="invoice_expire_hours" type="number" min="1" max="720" value="<?php echo e( $invHours ); ?>">
			</div>
		</div>

		<div class="admin-card__foot d-flex justify-content-end">
			<button class="btn btn-primary" type="submit">保存策略</button>
		</div>
	</div>
</form>

<div class="admin-card">
	<div class="admin-card__head">
		<div>
			<h3 class="admin-card__title">处理顺序</h3>
			<p class="admin-card__desc">定时任务每 5 分钟执行一次，按以下顺序处理。</p>
		</div>
	</div>
	<ol class="small text-muted mb-0" style="line-height:2">
		<li>到期前按提醒天数发送站内信和邮件，每个阶段只提醒一次。</li>
		<li>到期后超过暂停宽限期：本地改为「已暂停」，记录暂停原因和时间，再调用上游暂停。</li>
		<li>暂停后超过终止宽限期：本地改为「已终止」，记录终止时间，再调用上游删除。</li>
		<li>客户续费成功后：恢复「已开通」，清空暂停/终止标记，并自动补发上游解除暂停。</li>
		<li>上游暂停/解除/删除失败：本地状态不回滚，写入同步错误，由定时任务每 5 分钟重试。</li>
	</ol>
</div>
