<?php
/**
 * 帮助中心。
 *
 * @var array  $grouped
 * @var string $contact_phone
 * @var string $contact_email
 * @var string $qq_group
 */
?>
<div class="ac-card">
	<div class="ac-card__head">
		<div>
			<h2 class="ac-card__title">帮助中心</h2>
			<p class="ac-card__desc">常见问题、操作指南和联系方式。</p>
		</div>
		<a class="ac-card__more" href="<?php echo fubi_url( 'docs?tab=tutorials' ); ?>">教程中心</a>
	</div>

	<?php if ( empty( $grouped ) ) : ?>
		<div class="ac-empty"><h3>暂无教程</h3><p>你可以提交工单联系客服。</p></div>
	<?php else : ?>
		<div class="ac-help-grid">
			<?php foreach ( $grouped as $cat => $docs ) : ?>
				<div class="ac-help-card">
					<h3><?php echo e( $cat ); ?></h3>
					<?php foreach ( $docs as $doc ) : ?>
						<a href="<?php echo fubi_url( 'tutorials/' . (int) $doc['id'] ); ?>"><?php echo e( $doc['title'] ); ?></a>
					<?php endforeach; ?>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>

<div class="ac-card">
	<div class="ac-card__head"><h2 class="ac-card__title">联系我们</h2></div>
	<div class="ac-contact">
		<?php if ( $contact_phone ) : ?><div><span>客服电话:</span><?php echo e( $contact_phone ); ?></div><?php endif; ?>
		<?php if ( $contact_email ) : ?><div><span>客服邮箱:</span><?php echo e( $contact_email ); ?></div><?php endif; ?>
		<?php if ( $qq_group ) : ?><div><span>QQ 群:</span><?php echo e( $qq_group ); ?></div><?php endif; ?>
		<?php if ( ! $contact_phone && ! $contact_email && ! $qq_group ) : ?><div class="is-muted">请联系客服获取联系方式。</div><?php endif; ?>
	</div>
	<div class="ac-actions" style="margin-top:14px">
		<a class="ac-btn ac-btn--primary" href="<?php echo fubi_url( 'account/tickets/new' ); ?>">提交工单</a>
	</div>
</div>
