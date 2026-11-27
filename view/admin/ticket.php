<?php
/**
 * 工单详情。
 *
 * @var array $ticket
 * @var array $messages
 * @var array $transfers
 * @var array $staffList
 * @var array $types
 * @var array $statuses
 * @var array $priorities
 * @var array $attachments
 */
$canContact = admin_can( 'customer.contact.view' );
$customerEmail = $canContact ? (string) $ticket['customer_email'] : admin_mask_email( (string) $ticket['customer_email'] );
?>
<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
	<div>
		<a class="text-muted small" href="<?php echo fubi_url( 'admin/tickets' ); ?>"><i class="bi bi-arrow-left"></i> 返回工单列表</a>
		<h2 class="h5 mt-2 mb-1"><?php echo e( $ticket['subject'] ); ?></h2>
		<div class="text-muted small">
			<?php echo e( $ticket['number'] ); ?>
			<span class="mx-1">·</span>
			<?php echo e( admin_ticket_type_label( $ticket['type'] ) ); ?>
			<span class="mx-1">·</span>
			创建于 <?php echo e( $ticket['created_at'] ); ?>
		</div>
	</div>
	<div class="d-flex gap-2">
		<span class="badge text-bg-<?php echo e( admin_status_class( $ticket['priority'] ) ); ?>"><?php echo e( admin_priority_label( $ticket['priority'] ) ); ?></span>
		<span class="badge text-bg-<?php echo e( admin_status_class( $ticket['status'] ) ); ?>"><?php echo e( admin_ticket_status_label( $ticket['status'] ) ); ?></span>
	</div>
</div>

<div class="row g-3">
	<div class="col-lg-8">
		<div class="admin-card">
			<div class="admin-card__head">
				<div>
					<h3 class="admin-card__title">会话记录</h3>
					<p class="admin-card__desc">客户与员工的往来消息,内部备注仅员工可见</p>
				</div>
			</div>

			<?php if ( empty( $messages ) ) : ?>
				<p class="text-muted small mb-3">暂无消息,请先回复客户。</p>
			<?php else : ?>
				<div class="ticket-messages mb-3">
					<?php foreach ( $messages as $m ) : ?>
						<?php
						$isStaff    = 'staff' === $m['sender_type'];
						$isInternal = (int) $m['is_internal'] === 1;
						$class      = $isInternal ? 'ticket-message--internal' : ( $isStaff ? 'ticket-message--staff' : '' );
						?>
						<div class="ticket-message <?php echo e( $class ); ?>">
							<div class="ticket-message__meta">
								<span>
									<strong><?php echo e( $m['sender_name'] ?: ( $isStaff ? '员工' : '客户' ) ); ?></strong>
									<span class="ticket-message__badge"><?php echo $isInternal ? '内部备注' : ( $isStaff ? '员工回复' : '客户' ); ?></span>
								</span>
								<span><?php echo e( $m['created_at'] ); ?></span>
							</div>
							<div class="ticket-message__body"><?php echo e( $m['content'] ); ?></div>
							<?php if ( ! empty( $attachments[ (int) $m['id'] ] ) ) : ?>
								<div class="ticket-attachments">
									<?php foreach ( $attachments[ (int) $m['id'] ] as $att ) : ?>
										<a class="ticket-attachment" href="<?php echo ticket_attachment_url( 'admin', (int) $ticket['id'], (int) $att['id'] ); ?>" target="_blank" rel="noopener">
											<?php echo e( $att['name'] ); ?> <span><?php echo e( ticket_attachment_size( (int) $att['size'] ) ); ?></span>
										</a>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<?php if ( admin_can( 'ticket.reply' ) ) : ?>
				<form method="post" action="<?php echo fubi_url( 'admin/tickets/' . (int) $ticket['id'] . '/reply' ); ?>" enctype="multipart/form-data">
					<?php echo admin_csrf_field(); ?>
					<div class="mb-2">
						<label class="form-label" for="content">回复内容</label>
						<textarea class="form-control" id="content" name="content" rows="4" placeholder="输入回复内容…" required></textarea>
					</div>
					<div class="mb-3">
						<label class="form-label" for="admin_files">附件(可选,最多 5 个)</label>
						<input class="form-control" id="admin_files" name="attachments[]" type="file" multiple accept="image/*,.pdf,.txt,.zip,.doc,.docx,.xls,.xlsx">
					</div>
					<?php if ( admin_can( 'ticket.internal_note' ) ) : ?>
						<div class="form-check mb-3">
							<input class="form-check-input" type="checkbox" value="1" id="is_internal" name="is_internal">
							<label class="form-check-label" for="is_internal">作为内部备注,不发送给客户</label>
						</div>
					<?php endif; ?>
					<button class="btn btn-primary" type="submit">发送回复</button>
				</form>
			<?php else : ?>
				<p class="text-muted small mb-0">你没有回复工单的权限。</p>
			<?php endif; ?>
		</div>
	</div>

	<div class="col-lg-4">
		<div class="admin-card">
			<div class="admin-card__head"><h3 class="admin-card__title">工单信息</h3></div>
			<div class="admin-kv">
				<div class="admin-kv__row"><span>客户</span><span><?php echo e( $ticket['customer_name'] ?: '#' . (int) $ticket['user_id'] ); ?></span></div>
				<div class="admin-kv__row"><span>邮箱</span><span><?php echo e( $customerEmail ); ?></span></div>
				<div class="admin-kv__row"><span>类型</span><span><?php echo e( admin_ticket_type_label( $ticket['type'] ) ); ?></span></div>
				<div class="admin-kv__row"><span>状态</span><span><?php echo e( admin_ticket_status_label( $ticket['status'] ) ); ?></span></div>
				<div class="admin-kv__row"><span>队列 / 部门</span><span><?php echo e( $ticket['department_name'] ?: '未分配' ); ?></span></div>
				<div class="admin-kv__row"><span>当前处理人</span><span><?php echo e( $ticket['assignee_name'] ?: '未指派' ); ?></span></div>
				<div class="admin-kv__row"><span>关联订单</span><span><?php echo $ticket['order_id'] ? '#' . (int) $ticket['order_id'] : '—'; ?></span></div>
				<div class="admin-kv__row"><span>关联产品</span><span>
					<?php if ( ! empty( $service ) ) : ?>
						#<?php echo (int) $service['id']; ?> · <?php echo e( $service['name'] ); ?>
						<span class="badge text-bg-light"><?php echo e( $service['status_label'] ); ?></span>
					<?php elseif ( $ticket['service_id'] ) : ?>
						#<?php echo (int) $ticket['service_id']; ?>（已删除或不可见）
					<?php else : ?>
						—
					<?php endif; ?>
				</span></div>
				<div class="admin-kv__row"><span>SLA</span><span><?php echo e( $ticket['sla_due_at'] ?: '未设置' ); ?></span></div>
			</div>
		</div>

		<?php if ( ! empty( $service_detail ) ) : ?>
			<div class="admin-card">
				<div class="admin-card__head">
					<div>
						<h3 class="admin-card__title">关联产品信息</h3>
						<p class="admin-card__desc">客户购买该产品的实例配置，便于排查问题</p>
					</div>
					<span class="badge text-bg-light">#<?php echo (int) $service_detail['id']; ?></span>
				</div>
				<div class="admin-kv">
					<div class="admin-kv__row"><span>产品</span><span><?php echo e( $service_detail['name'] ); ?></span></div>
					<div class="admin-kv__row"><span>状态</span><span><?php echo e( $service_detail['status_label'] ); ?></span></div>
					<?php if ( '' !== $service_detail['ip'] ) : ?>
						<div class="admin-kv__row"><span>IP 地址</span><span><code><?php echo e( $service_detail['ip'] ); ?></code></span></div>
					<?php endif; ?>
					<?php if ( '' !== $service_detail['username'] ) : ?>
						<div class="admin-kv__row"><span>主机账号</span><span><code><?php echo e( $service_detail['username'] ); ?></code></span></div>
					<?php endif; ?>
					<?php if ( $service_detail['has_password'] ) : ?>
						<div class="admin-kv__row"><span>主机密码</span><span>
							<?php if ( '' !== $service_detail['password'] ) : ?>
								<code class="ticket-pwd" data-pwd="<?php echo e( $service_detail['password'] ); ?>"><?php echo e( $service_detail['password_masked'] ); ?></code>
								<button class="btn btn-sm btn-link p-0 ms-1" type="button" data-pwd-toggle>显示</button>
							<?php else : ?>
								<span class="text-muted small"><?php echo e( $service_detail['password_masked'] ); ?>（无查看密码权限）</span>
							<?php endif; ?>
						</span></div>
					<?php endif; ?>
					<div class="admin-kv__row"><span>到期时间</span><span><?php echo e( $service_detail['due_at'] ?: '—' ); ?></span></div>
				</div>

				<?php if ( ! empty( $service_detail['config_rows'] ) ) : ?>
					<div class="admin-card__head" style="margin-top:12px"><h4 class="admin-card__title" style="font-size:14px">实例配置</h4></div>
					<div class="admin-kv">
						<?php foreach ( $service_detail['config_rows'] as $cfg ) : ?>
							<div class="admin-kv__row"><span><?php echo e( $cfg['label'] ); ?></span><span><?php echo e( $cfg['value'] ); ?></span></div>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>

				<?php if ( ! empty( $service_detail['custom_fields'] ) ) : ?>
					<div class="admin-card__head" style="margin-top:12px"><h4 class="admin-card__title" style="font-size:14px">自定义字段</h4></div>
					<div class="admin-kv">
						<?php foreach ( $service_detail['custom_fields'] as $cfg ) : ?>
							<div class="admin-kv__row"><span><?php echo e( $cfg['label'] ); ?></span><span><?php echo e( $cfg['value'] ); ?></span></div>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>

				<?php if ( '' !== $service_detail['notes'] ) : ?>
					<p class="text-muted small mb-0 mt-2">备注：<?php echo e( $service_detail['notes'] ); ?></p>
				<?php endif; ?>
			</div>
			<script>
			(function () {
				Array.prototype.forEach.call(document.querySelectorAll('[data-pwd-toggle]'), function (btn) {
					btn.addEventListener('click', function () {
						var code = btn.parentNode.querySelector('.ticket-pwd');
						if (!code) { return; }
						var shown = code.getAttribute('data-shown') === '1';
						if (!code.getAttribute('data-mask')) {
							code.setAttribute('data-mask', code.textContent);
						}
						code.textContent = shown ? code.getAttribute('data-mask') : code.getAttribute('data-pwd');
						code.setAttribute('data-shown', shown ? '0' : '1');
						btn.textContent = shown ? '显示' : '隐藏';
					});
				});
			})();
			</script>
		<?php endif; ?>

		<?php if ( admin_can( 'ticket.transfer' ) ) : ?>
			<div class="admin-card">
				<div class="admin-card__head">
					<div>
						<h3 class="admin-card__title">转让工单</h3>
						<p class="admin-card__desc">转让会记录转出人、接收人、部门与原因</p>
					</div>
				</div>
				<form method="post" action="<?php echo fubi_url( 'admin/tickets/' . (int) $ticket['id'] . '/transfer' ); ?>">
					<?php echo admin_csrf_field(); ?>
					<div class="mb-2">
						<label class="form-label" for="to_staff_id">接收人</label>
						<select class="form-select" id="to_staff_id" name="to_staff_id" required>
							<option value="">请选择员工</option>
							<?php foreach ( $staffList as $s ) : ?>
								<option value="<?php echo (int) $s['id']; ?>"><?php echo e( $s['display_name'] ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="mb-3">
						<label class="form-label" for="reason">转让原因</label>
						<input class="form-control" id="reason" name="reason" type="text" maxlength="255" placeholder="例如:需要网络工程师处理">
					</div>
					<button class="btn btn-outline-primary w-100" type="submit">确认转让</button>
				</form>
			</div>
		<?php endif; ?>

		<?php if ( admin_can( 'ticket.close' ) ) : ?>
			<div class="admin-card">
				<div class="admin-card__head"><h3 class="admin-card__title">更新状态</h3></div>
				<form method="post" action="<?php echo fubi_url( 'admin/tickets/' . (int) $ticket['id'] . '/status' ); ?>">
					<?php echo admin_csrf_field(); ?>
					<div class="mb-3">
						<select class="form-select" name="status" required>
							<?php foreach ( $statuses as $key => $label ) : ?>
								<option value="<?php echo e( $key ); ?>"<?php echo $ticket['status'] === $key ? ' selected' : ''; ?>><?php echo e( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<button class="btn btn-light w-100" type="submit">保存状态</button>
				</form>
			</div>
		<?php endif; ?>

		<?php if ( ! empty( $transfers ) ) : ?>
			<div class="admin-card mb-0">
				<div class="admin-card__head"><h3 class="admin-card__title">转让记录</h3></div>
				<div class="admin-timeline">
					<?php foreach ( $transfers as $tr ) : ?>
						<div class="admin-timeline__item">
							<div><strong><?php echo e( $tr['from_name'] ?: '未指派' ); ?></strong> → <strong><?php echo e( $tr['to_name'] ?: '未指派' ); ?></strong></div>
							<div class="text-muted"><?php echo e( $tr['from_dept'] ?: '—' ); ?> → <?php echo e( $tr['to_dept'] ?: '—' ); ?></div>
							<?php if ( ! empty( $tr['reason'] ) ) : ?><div>原因:<?php echo e( $tr['reason'] ); ?></div><?php endif; ?>
							<div class="text-muted"><?php echo e( $tr['created_at'] ); ?></div>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		<?php endif; ?>
	</div>
</div>
