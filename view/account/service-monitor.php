<?php
/**
 * 用户中心 · 服务监控设置。
 *
 * @var array  $service
 * @var array  $monitor
 * @var string $error
 */
$enabled  = ! empty( $monitor['enabled'] );
$email    = ! empty( $monitor['notify_email'] );
$sms      = ! empty( $monitor['notify_sms'] );
$offline  = ! empty( $monitor['offline_alert'] );
?>
<?php if ( ! empty( $error ) ) : ?>
	<div class="ac-alert ac-alert--danger"><?php echo e( $error ); ?></div>
<?php endif; ?>

<div class="ac-card">
	<div class="ac-card__head">
		<div>
			<h2 class="ac-card__title">监控设置</h2>
			<p class="ac-card__desc">
				服务：<?php echo e( $service['name'] ); ?>（#<?php echo (int) $service['id']; ?>）。
				开启后系统会定期检查 CPU、内存、网络和在线状态，超过阈值时通过站内信、邮件或短信提醒你。
			</p>
		</div>
		<a class="ac-card__more" href="<?php echo fubi_url( 'account/services/' . (int) $service['id'] ); ?>">返回服务详情</a>
	</div>

	<?php if ( ! empty( $monitor['last_check_at'] ) ) : ?>
		<div class="ac-kv mb-3">
			<div class="ac-kv__row"><span>最近检查</span><span><?php echo e( $monitor['last_check_at'] ); ?></span></div>
			<div class="ac-kv__row"><span>CPU</span><span><?php echo null === $monitor['last_cpu'] ? '—' : e( number_format( (float) $monitor['last_cpu'], 2 ) . '%' ); ?></span></div>
			<div class="ac-kv__row"><span>内存</span><span><?php echo null === $monitor['last_mem'] ? '—' : e( number_format( (float) $monitor['last_mem'], 2 ) . '%' ); ?></span></div>
			<div class="ac-kv__row"><span>网络</span><span><?php echo null === $monitor['last_flow'] ? '—' : e( number_format( (float) $monitor['last_flow'], 2 ) . ' Kbps' ); ?></span></div>
			<div class="ac-kv__row"><span>在线状态</span><span><?php echo e( $monitor['last_status'] ?: '—' ); ?></span></div>
			<?php if ( ! empty( $monitor['last_alert_at'] ) ) : ?>
				<div class="ac-kv__row"><span>最近告警</span><span><?php echo e( $monitor['last_alert_at'] ); ?></span></div>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<form class="ac-form" method="post" action="<?php echo fubi_url( 'account/services/' . (int) $service['id'] . '/monitor-settings' ); ?>">
		<input type="hidden" name="_csrf" value="<?php echo e( csrf_token() ); ?>">

		<div class="ac-field">
			<label>监控开关</label>
			<div class="form-check form-switch">
				<input class="form-check-input" type="checkbox" role="switch" name="enabled" value="1" id="mon_enabled" <?php echo $enabled ? 'checked' : ''; ?>>
				<label class="form-check-label" for="mon_enabled">开启该服务的监控告警</label>
			</div>
		</div>

		<div class="row g-3">
			<div class="col-md-4">
				<div class="ac-field">
					<label for="mon_cpu">CPU 告警阈值（%）</label>
					<input class="ac-input" id="mon_cpu" name="cpu_threshold" type="number" min="50" max="100" step="0.01" value="<?php echo e( number_format( (float) $monitor['cpu_threshold'], 2, '.', '' ) ); ?>">
				</div>
			</div>
			<div class="col-md-4">
				<div class="ac-field">
					<label for="mon_mem">内存告警阈值（%）</label>
					<input class="ac-input" id="mon_mem" name="mem_threshold" type="number" min="50" max="100" step="0.01" value="<?php echo e( number_format( (float) $monitor['mem_threshold'], 2, '.', '' ) ); ?>">
				</div>
			</div>
			<div class="col-md-4">
				<div class="ac-field">
					<label for="mon_flow">网络速率阈值（Kbps）</label>
					<input class="ac-input" id="mon_flow" name="flow_threshold" type="number" min="0" step="1" value="<?php echo (int) $monitor['flow_threshold']; ?>">
					<div class="ac-help">0 表示不监控网络速率。</div>
				</div>
			</div>
		</div>

		<div class="row g-3">
			<div class="col-md-4">
				<div class="ac-field">
					<label for="mon_interval">检查间隔（分钟）</label>
					<input class="ac-input" id="mon_interval" name="interval_minutes" type="number" min="5" max="60" step="1" value="<?php echo (int) $monitor['interval_minutes']; ?>">
				</div>
			</div>
			<div class="col-md-8">
				<div class="ac-field">
					<label>通知方式</label>
					<div class="d-flex flex-wrap gap-3">
						<div class="form-check">
							<input class="form-check-input" type="checkbox" name="notify_email" value="1" id="mon_email" <?php echo $email ? 'checked' : ''; ?>>
							<label class="form-check-label" for="mon_email">邮件</label>
						</div>
						<div class="form-check">
							<input class="form-check-input" type="checkbox" name="notify_sms" value="1" id="mon_sms" <?php echo $sms ? 'checked' : ''; ?>>
							<label class="form-check-label" for="mon_sms">短信</label>
						</div>
					</div>
					<div class="ac-help">站内信始终发送；短信需要在后台启用短信通道，且账号已绑定手机号。</div>
				</div>
			</div>
		</div>

		<div class="ac-field">
			<div class="form-check form-switch">
				<input class="form-check-input" type="checkbox" role="switch" name="offline_alert" value="1" id="mon_offline" <?php echo $offline ? 'checked' : ''; ?>>
				<label class="form-check-label" for="mon_offline">关机 / 离线时提醒</label>
			</div>
		</div>

		<div class="ac-alert ac-alert--info">
			监控数据来自上游主机接口，检查频率过高可能触发上游限流；建议保持 5-10 分钟。
			同一指标在冷却时间内不会重复提醒。
		</div>

		<button class="btn btn-primary" type="submit">保存监控设置</button>
	</form>
</div>
