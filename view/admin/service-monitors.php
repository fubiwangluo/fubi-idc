<?php
/**
 * 后台 · 服务监控概览。
 *
 * @var array $rows
 */
?>
<div class="admin-card">
	<div class="admin-card__head">
		<div>
			<h2 class="admin-card__title">服务监控</h2>
			<p class="admin-card__desc">客户开启监控后，系统每 5 分钟检查 CPU、内存、网络和在线状态；异常时按客户配置发送站内信、邮件或短信。</p>
		</div>
		<span class="badge text-bg-light">共 <?php echo count( $rows ); ?> 条</span>
	</div>

	<?php if ( empty( $rows ) ) : ?>
		<p class="text-muted small mb-0">还没有客户开启服务监控。</p>
	<?php else : ?>
		<div class="table-wrap">
			<table class="table table-hover align-middle">
				<thead>
					<tr>
						<th>服务</th>
						<th>客户</th>
						<th>状态</th>
						<th>CPU</th>
						<th>内存</th>
						<th>网络</th>
						<th>最近检查</th>
						<th>最近告警</th>
						<th>通知</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $rows as $r ) : ?>
						<tr>
							<td>
								<div><?php echo e( $r['service_name'] ?: '#' . (int) $r['service_id'] ); ?></div>
								<div class="text-muted small">#<?php echo (int) $r['service_id']; ?></div>
							</td>
							<td>
								<a href="<?php echo fubi_url( 'admin/customers/' . (int) $r['user_id'] ); ?>"><?php echo e( $r['customer_name'] ?: '#' . (int) $r['user_id'] ); ?></a>
								<div class="text-muted small"><?php echo e( $r['customer_email'] ); ?></div>
							</td>
							<td>
								<?php if ( (int) $r['enabled'] === 1 ) : ?>
									<span class="badge text-bg-success">已开启</span>
								<?php else : ?>
									<span class="badge text-bg-secondary">未开启</span>
								<?php endif; ?>
								<?php if ( '' !== (string) $r['last_status'] ) : ?>
									<div class="text-muted small"><?php echo 'on' === $r['last_status'] ? '在线' : ( 'off' === $r['last_status'] ? '离线' : '未知' ); ?></div>
								<?php endif; ?>
							</td>
							<td><?php echo null === $r['last_cpu'] ? '—' : e( number_format( (float) $r['last_cpu'], 2 ) . '%' ); ?></td>
							<td><?php echo null === $r['last_mem'] ? '—' : e( number_format( (float) $r['last_mem'], 2 ) . '%' ); ?></td>
							<td><?php echo null === $r['last_flow'] ? '—' : e( number_format( (float) $r['last_flow'], 2 ) . ' Kbps' ); ?></td>
							<td class="text-muted"><?php echo e( $r['last_check_at'] ?: '—' ); ?></td>
							<td class="text-muted"><?php echo e( $r['last_alert_at'] ?: '—' ); ?></td>
							<td class="small text-muted">
								<?php echo (int) $r['notify_email'] === 1 ? '邮件' : ''; ?>
								<?php echo (int) $r['notify_sms'] === 1 ? ' 短信' : ''; ?>
								<div>站内信</div>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</div>
