<?php
/**
 * 工单详情。
 *
 * @var array $ticket
 * @var array $messages
 * @var array $types
 * @var array $statuses
 * @var array $attachments
 */
?>
<div class="ac-card">
	<div class="ac-card__head">
		<div>
			<a class="ac-card__more" href="<?php echo fubi_url( 'account/tickets' ); ?>">← 返回工单列表</a>
			<h2 class="ac-card__title" style="margin-top:6px"><?php echo e( $ticket['subject'] ); ?></h2>
			<p class="ac-card__desc"><?php echo e( $ticket['number'] ); ?></p>
		</div>
		<span class="ac-badge ac-badge--<?php echo e( account_badge_class( $ticket['status'] ) ); ?>"><?php echo e( account_ticket_status_label( $ticket['status'] ) ); ?></span>
	</div>

	<div class="ac-ticket-meta">
		<span>类型:<b><?php echo e( account_ticket_type_label( $ticket['type'] ) ); ?></b></span>
		<span>优先级:<b><?php echo e( account_priority_label( $ticket['priority'] ) ); ?></b></span>
		<span>创建:<b><?php echo e( $ticket['created_at'] ); ?></b></span>
		<?php if ( $ticket['updated_at'] ) : ?><span>更新:<b><?php echo e( $ticket['updated_at'] ); ?></b></span><?php endif; ?>
		<?php if ( ! empty( $service ) ) : ?>
			<span>关联产品:<b><a href="<?php echo fubi_url( 'account/services/' . (int) $service['id'] ); ?>">#<?php echo (int) $service['id']; ?> · <?php echo e( $service['name'] ); ?></a></b>
				<span class="ac-badge ac-badge--<?php echo e( account_badge_class( $service['status'] ) ); ?>"><?php echo e( $service['status_label'] ); ?></span>
			</span>
		<?php endif; ?>
	</div>

	<?php if ( empty( $messages ) ) : ?>
		<div class="ac-empty"><h3>暂无消息</h3><p>请等待客服回复。</p></div>
	<?php else : ?>
		<div class="ac-ticket-messages">
			<?php foreach ( $messages as $m ) : ?>
				<?php $mine = 'customer' === $m['sender_type']; ?>
				<div class="ac-ticket-msg<?php echo $mine ? ' ac-ticket-msg--customer' : ''; ?>">
					<div class="ac-ticket-msg__meta"><?php echo $mine ? '我' : '客服'; ?> · <?php echo e( $m['created_at'] ); ?></div>
					<?php echo e( $m['content'] ); ?>
					<?php if ( ! empty( $attachments[ (int) $m['id'] ] ) ) : ?>
						<div class="ac-attachments">
							<?php foreach ( $attachments[ (int) $m['id'] ] as $att ) : ?>
								<a class="ac-attachment" href="<?php echo ticket_attachment_url( 'account', (int) $ticket['id'], (int) $att['id'] ); ?>" target="_blank" rel="noopener">
									<?php echo e( $att['name'] ); ?>
									<span><?php echo e( ticket_attachment_size( (int) $att['size'] ) ); ?></span>
								</a>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<div class="ac-card__head" style="margin-top:16px;margin-bottom:8px">
		<h3 class="ac-card__title" style="font-size:14px">回复工单</h3>
	</div>
	<form class="ac-form" method="post" action="<?php echo fubi_url( 'account/tickets/' . (int) $ticket['id'] . '/reply' ); ?>" enctype="multipart/form-data">
		<input type="hidden" name="_csrf" value="<?php echo e( csrf_token() ); ?>">
		<div class="ac-field">
			<textarea class="ac-textarea" name="content" maxlength="10000" placeholder="输入回复内容…" required></textarea>
		</div>
		<div class="ac-field">
			<label for="reply_files">附件(可选,最多 5 个)</label>
			<input class="ac-file" id="reply_files" name="attachments[]" type="file" multiple accept="image/*,.pdf,.txt,.zip,.doc,.docx,.xls,.xlsx">
		</div>
		<div class="ac-actions">
			<button class="ac-btn ac-btn--primary" type="submit">发送回复</button>
			<?php if ( 'closed' !== $ticket['status'] ) : ?>
				<button class="ac-btn ac-btn--danger" type="submit" formaction="<?php echo fubi_url( 'account/tickets/' . (int) $ticket['id'] . '/close' ); ?>" formnovalidate data-confirm="确定关闭这个工单吗?">关闭工单</button>
			<?php endif; ?>
		</div>
		<?php if ( in_array( $ticket['status'], array( 'resolved', 'closed' ), true ) ) : ?>
			<div class="ac-help">回复后工单会重新打开。</div>
		<?php endif; ?>
	</form>
</div>
