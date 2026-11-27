<?php
/**
 * 工单列表。
 *
 * @var array  $rows
 * @var int    $total
 * @var array  $types
 * @var array  $statuses
 * @var string $status
 * @var string $type
 * @var string $q
 * @var string $pagination
 */
?>
<div class="admin-card">
	<div class="admin-card__head">
		<div>
			<h2 class="admin-card__title">工单管理</h2>
			<p class="admin-card__desc">共 <?php echo (int) $total; ?> 条工单;可查看、回复、内部备注、转让与关闭</p>
		</div>
	</div>

	<form class="admin-filter mb-3" method="get" action="<?php echo fubi_url( 'admin/tickets' ); ?>">
		<input class="form-control" type="search" name="q" value="<?php echo e( $q ); ?>" placeholder="搜索工单号 / 主题">
		<select class="form-select" name="type">
			<option value="">全部类型</option>
			<?php foreach ( $types as $key => $label ) : ?>
				<option value="<?php echo e( $key ); ?>"<?php echo $type === $key ? ' selected' : ''; ?>><?php echo e( $label ); ?></option>
			<?php endforeach; ?>
		</select>
		<select class="form-select" name="status">
			<option value="">全部状态</option>
			<?php foreach ( $statuses as $key => $label ) : ?>
				<option value="<?php echo e( $key ); ?>"<?php echo $status === $key ? ' selected' : ''; ?>><?php echo e( $label ); ?></option>
			<?php endforeach; ?>
		</select>
		<button class="btn btn-primary" type="submit">筛选</button>
		<a class="btn btn-light" href="<?php echo fubi_url( 'admin/tickets' ); ?>">重置</a>
	</form>

	<?php if ( empty( $rows ) ) : ?>
		<p class="text-muted mb-0 small">暂无工单。客户提交工单后会出现在这里。</p>
	<?php else : ?>
		<div class="table-wrap">
			<table class="table table-hover align-middle">
				<thead>
					<tr>
						<th>工单号</th>
						<th>主题</th>
						<th>客户</th>
						<th>类型</th>
						<th>优先级</th>
						<th>状态</th>
						<th>处理人</th>
						<th>创建时间</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $rows as $t ) : ?>
						<tr>
							<td class="text-muted"><?php echo e( $t['number'] ); ?></td>
							<td>
								<a href="<?php echo fubi_url( 'admin/tickets/' . (int) $t['id'] ); ?>"><?php echo e( $t['subject'] ); ?></a>
							</td>
							<td><?php echo e( $t['customer_name'] ?: '#' . (int) $t['user_id'] ); ?></td>
							<td><?php echo e( admin_ticket_type_label( $t['type'] ) ); ?></td>
							<td><span class="badge text-bg-<?php echo e( admin_status_class( $t['priority'] ) ); ?>"><?php echo e( admin_priority_label( $t['priority'] ) ); ?></span></td>
							<td><span class="badge text-bg-<?php echo e( admin_status_class( $t['status'] ) ); ?>"><?php echo e( admin_ticket_status_label( $t['status'] ) ); ?></span></td>
							<td><?php echo e( $t['assignee_name'] ?: '未指派' ); ?></td>
							<td class="text-muted"><?php echo e( $t['created_at'] ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php echo $pagination; ?>
	<?php endif; ?>
</div>
