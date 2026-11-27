<?php
/**
 * 后台最新活动列表。
 *
 * @var array $rows
 * @var array $stats
 * @var bool  $can_manage
 */
?>
<?php include __DIR__ . '/partials/content-tabs.php'; ?>

<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
	<div>
		<h2 class="h5 mb-1">最新活动</h2>
		<p class="text-muted small mb-0">维护前台 /activity 的活动卡、Banner 入口与详情内容。</p>
	</div>
	<?php if ( $can_manage ) : ?>
		<a class="btn btn-primary" href="<?php echo fubi_url( 'admin/activities/create' ); ?>"><i class="bi bi-plus-lg"></i> 新增活动</a>
	<?php endif; ?>
</div>

<div class="admin-stats">
	<div class="admin-stat"><span class="admin-stat__icon"><i class="bi bi-megaphone"></i></span><div><div class="admin-stat__label">全部活动</div><div class="admin-stat__value"><?php echo (int) ( $stats['all'] ?? 0 ); ?></div></div></div>
	<div class="admin-stat admin-stat--green"><span class="admin-stat__icon"><i class="bi bi-play-circle"></i></span><div><div class="admin-stat__label">进行中</div><div class="admin-stat__value"><?php echo (int) ( $stats['ongoing'] ?? 0 ) + (int) ( $stats['longterm'] ?? 0 ); ?></div></div></div>
	<div class="admin-stat admin-stat--orange"><span class="admin-stat__icon"><i class="bi bi-calendar-event"></i></span><div><div class="admin-stat__label">活动预告</div><div class="admin-stat__value"><?php echo (int) ( $stats['upcoming'] ?? 0 ); ?></div></div></div>
	<div class="admin-stat admin-stat--red"><span class="admin-stat__icon"><i class="bi bi-flag"></i></span><div><div class="admin-stat__label">已结束</div><div class="admin-stat__value"><?php echo (int) ( $stats['ended'] ?? 0 ); ?></div></div></div>
</div>

<div class="admin-card mb-0">
	<div class="admin-card__head">
		<div>
			<h3 class="admin-card__title">活动列表</h3>
			<p class="admin-card__desc">前台按发布时间倒序展示,支持按状态筛选。</p>
		</div>
		<a class="btn btn-sm btn-light" href="<?php echo fubi_url( 'activity' ); ?>" target="_blank" rel="noopener">查看前台</a>
	</div>

	<?php if ( empty( $rows ) ) : ?>
		<p class="text-muted small mb-0">暂无活动。</p>
	<?php else : ?>
		<div class="table-wrap">
			<table class="table table-hover align-middle">
				<thead><tr><th>封面</th><th>活动</th><th>角标</th><th>状态</th><th>活动时间</th><th>发布时间</th><th>操作</th></tr></thead>
				<tbody>
					<?php foreach ( $rows as $row ) : ?>
						<tr>
							<td style="width:120px"><img src="<?php echo e( $row['cover_url'] ); ?>" alt="" style="width:104px;height:58px;object-fit:cover;border-radius:6px"></td>
							<td>
								<div class="fw-semibold"><?php echo e( $row['title'] ); ?></div>
								<div class="text-muted small"><?php echo e( mb_substr( (string) $row['summary'], 0, 42 ) ); ?></div>
							</td>
							<td><?php if ( $row['activity_badge'] ) : ?><span class="badge text-bg-danger"><?php echo e( $row['activity_badge'] ); ?></span><?php else : ?><span class="text-muted">—</span><?php endif; ?></td>
							<td><span class="badge text-bg-<?php echo e( admin_status_class( $row['activity_status'] ) ); ?>"><?php echo e( $row['status_label'] ); ?></span></td>
							<td class="text-muted small"><?php echo e( $row['activity_time'] ?: '—' ); ?></td>
							<td class="text-muted small"><?php echo e( $row['published_at'] ?: '—' ); ?></td>
							<td>
								<div class="d-flex gap-1">
									<?php if ( $can_manage ) : ?>
										<a class="btn btn-sm btn-outline-primary" href="<?php echo fubi_url( 'admin/activities/' . (int) $row['id'] . '/edit' ); ?>">编辑</a>
										<form method="post" action="<?php echo fubi_url( 'admin/activities/' . (int) $row['id'] . '/delete' ); ?>" onsubmit="return confirm('确定删除这个活动吗?')">
											<?php echo admin_csrf_field(); ?>
											<button class="btn btn-sm btn-light text-danger" type="submit">删除</button>
										</form>
									<?php else : ?>
										<a class="btn btn-sm btn-light" href="<?php echo fubi_url( 'activity/' . (int) $row['id'] ); ?>" target="_blank" rel="noopener">查看</a>
									<?php endif; ?>
								</div>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</div>
