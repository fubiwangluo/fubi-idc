<?php
/**
 * 审计日志。
 *
 * @var array  $rows
 * @var int    $total
 * @var int    $page
 * @var int    $pages
 * @var string $q
 * @var string $action
 * @var string $date_from
 * @var string $date_to
 */
?>
<div class="admin-card">
	<div class="admin-card__head">
		<div>
			<h2 class="admin-card__title">审计日志</h2>
			<p class="admin-card__desc">登录、工单转让、权限变更、员工启停等敏感操作，共 <?php echo (int) ( $total ?? 0 ); ?> 条。</p>
		</div>
	</div>

	<form class="row g-2 align-items-end mb-3" method="get" action="<?php echo fubi_url( 'admin/audit' ); ?>">
		<div class="col-md-4">
			<label class="form-label mb-1" for="audit_q">关键词</label>
			<input class="form-control form-control-sm" id="audit_q" name="q" value="<?php echo e( $q ?? '' ); ?>" placeholder="员工、动作、对象、IP、详情">
		</div>
		<div class="col-md-3">
			<label class="form-label mb-1" for="audit_action">动作</label>
			<input class="form-control form-control-sm" id="audit_action" name="action" value="<?php echo e( $action ?? '' ); ?>" placeholder="例如 login / role.edit">
		</div>
		<div class="col-md-2">
			<label class="form-label mb-1" for="audit_from">开始日期</label>
			<input class="form-control form-control-sm" id="audit_from" name="date_from" type="date" value="<?php echo e( $date_from ?? '' ); ?>">
		</div>
		<div class="col-md-2">
			<label class="form-label mb-1" for="audit_to">结束日期</label>
			<input class="form-control form-control-sm" id="audit_to" name="date_to" type="date" value="<?php echo e( $date_to ?? '' ); ?>">
		</div>
		<div class="col-md-1 d-flex gap-1">
			<button class="btn btn-sm btn-primary" type="submit">筛选</button>
			<a class="btn btn-sm btn-light" href="<?php echo fubi_url( 'admin/audit' ); ?>">重置</a>
		</div>
	</form>

	<?php if ( empty( $rows ) ) : ?>
		<p class="text-muted small mb-0">没有符合条件的日志。</p>
	<?php else : ?>
		<div class="table-wrap">
			<table class="table table-hover align-middle">
				<thead><tr><th>时间</th><th>员工</th><th>动作</th><th>对象</th><th>IP</th><th>详情</th></tr></thead>
				<tbody>
					<?php foreach ( $rows as $log ) : ?>
						<tr>
							<td class="text-muted"><?php echo e( $log['created_at'] ); ?></td>
							<td><?php echo e( $log['display_name'] ?: '#' . (int) $log['staff_id'] ); ?></td>
							<td><?php echo e( $log['action'] ); ?></td>
							<td class="text-muted"><?php echo e( $log['target_type'] ? $log['target_type'] . '#' . (int) $log['target_id'] : '—' ); ?></td>
							<td class="text-muted"><?php echo e( $log['ip'] ?: '—' ); ?></td>
							<td class="text-muted"><?php echo e( $log['detail'] ?: '—' ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
		$pagerBase  = fubi_url( 'admin/audit' );
		$pagerPage  = $page ?? 1;
		$pagerPages = $pages ?? 1;
		$pagerTotal = $total ?? 0;
		$pagerQuery = array_filter( [ 'q' => $q ?? '', 'action' => $action ?? '', 'date_from' => $date_from ?? '', 'date_to' => $date_to ?? '' ], static fn( $v ) => '' !== (string) $v );
		include __DIR__ . '/partials/admin-pager.php';
		?>
	<?php endif; ?>
</div>
