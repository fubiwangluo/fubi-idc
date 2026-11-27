<?php
/**
 * 消息中心。
 *
 * @var array $rows
 * @var int   $unread
 */
?>
<div class="ac-card">
	<div class="ac-card__head">
		<div>
			<h2 class="ac-card__title">消息中心</h2>
			<p class="ac-card__desc">工单回复、实名审核、充值到账、退款结果等系统消息。</p>
		</div>
		<?php if ( $unread > 0 ) : ?>
			<form method="post" action="<?php echo fubi_url( 'account/notifications/read-all' ); ?>">
				<input type="hidden" name="_csrf" value="<?php echo e( csrf_token() ); ?>">
				<button class="ac-btn ac-btn--sm" type="submit">全部标记已读</button>
			</form>
		<?php endif; ?>
	</div>

	<?php if ( empty( $rows ) ) : ?>
		<div class="ac-empty">
			<h3>暂无消息</h3>
			<p>工单、实名、充值和退款相关的通知会显示在这里。</p>
		</div>
	<?php else : ?>
		<div class="ac-msg-list">
			<?php foreach ( $rows as $n ) : ?>
				<?php $isUnread = (int) $n['is_read'] === 0; ?>
				<div class="ac-msg<?php echo $isUnread ? ' is-unread' : ''; ?>">
					<span class="ac-msg__dot" aria-hidden="true"></span>
					<div class="ac-msg__body">
						<div class="ac-msg__head">
							<span class="ac-msg__tag"><?php echo e( notify_type_label( (string) $n['type'] ) ); ?></span>
							<span class="ac-msg__title"><?php echo e( $n['title'] ); ?></span>
							<span class="ac-msg__time"><?php echo e( $n['created_at'] ); ?></span>
						</div>
						<?php if ( ! empty( $n['content'] ) ) : ?>
							<p class="ac-msg__text"><?php echo e( $n['content'] ); ?></p>
						<?php endif; ?>
						<div class="ac-msg__actions">
							<?php if ( ! empty( $n['link'] ) ) : ?>
								<a class="ac-btn ac-btn--sm ac-btn--ghost" href="<?php echo e( link_url( $n['link'] ) ); ?>">查看详情</a>
							<?php endif; ?>
							<?php if ( $isUnread ) : ?>
								<form method="post" action="<?php echo fubi_url( 'account/notifications/' . (int) $n['id'] . '/read' ); ?>">
									<input type="hidden" name="_csrf" value="<?php echo e( csrf_token() ); ?>">
									<button class="ac-btn ac-btn--sm" type="submit">标记已读</button>
								</form>
							<?php endif; ?>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>
