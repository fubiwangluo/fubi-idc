<?php
/**
 * 工单列表。
 *
 * @var array $tickets
 * @var array $types
 */
?>
<div class="ac-card">
	<div class="ac-card__head">
		<div>
			<h2 class="ac-card__title">工单列表</h2>
			<p class="ac-card__desc">售前、技术、财务和风控问题都可以在这里提交。</p>
		</div>
		<a class="ac-btn ac-btn--primary ac-btn--sm" href="<?php echo fubi_url( 'account/tickets/new' ); ?>">新建工单</a>
	</div>

	<?php if ( empty( $tickets ) ) : ?>
		<div class="ac-empty">
			<h3>暂无工单</h3>
			<p>遇到问题时提交工单,客服会在后台处理并回复。</p>
			<a class="ac-btn ac-btn--ghost" href="<?php echo fubi_url( 'account/tickets/new' ); ?>">提交工单</a>
		</div>
	<?php else : ?>
		<div class="ac-table-wrap">
			<table class="ac-table">
				<thead><tr><th>工单</th><th>类型</th><th>优先级</th><th>状态</th><th>更新时间</th><th></th></tr></thead>
				<tbody>
					<?php foreach ( $tickets as $t ) : ?>
						<tr>
							<td>
								<a href="<?php echo fubi_url( 'account/tickets/' . (int) $t['id'] ); ?>"><?php echo e( $t['subject'] ); ?></a>
								<div class="is-sub"><?php echo e( $t['number'] ); ?> · <?php echo e( $t['created_at'] ); ?></div>
							</td>
							<td><?php echo e( account_ticket_type_label( $t['type'] ) ); ?></td>
							<td><span class="ac-badge ac-badge--<?php echo e( account_badge_class( $t['priority'] ) ); ?>"><?php echo e( account_priority_label( $t['priority'] ) ); ?></span></td>
							<td><span class="ac-badge ac-badge--<?php echo e( account_badge_class( $t['status'] ) ); ?>"><?php echo e( account_ticket_status_label( $t['status'] ) ); ?></span></td>
							<td class="is-muted"><?php echo e( $t['updated_at'] ?: $t['created_at'] ); ?></td>
							<td><a class="ac-btn ac-btn--sm" href="<?php echo fubi_url( 'account/tickets/' . (int) $t['id'] ); ?>">查看</a></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</div>
