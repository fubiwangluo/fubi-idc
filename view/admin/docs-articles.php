<?php
/**
 * 后台 · 文档中心文章列表（网站资讯 / 网站公告）。
 *
 * @var string $type
 * @var string $type_label
 * @var string $type_desc
 * @var array  $rows
 * @var string $q
 * @var string $base
 * @var bool   $can_manage
 */
?>
<?php include __DIR__ . '/partials/content-tabs.php'; ?>

<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
	<div>
		<h2 class="h5 mb-1"><?php echo e( $type_label ); ?></h2>
		<p class="text-muted small mb-0"><?php echo e( $type_desc ); ?></p>
	</div>
	<div class="d-flex gap-2">
		<a class="btn btn-sm btn-light" href="<?php echo fubi_url( 'admin/docs/' . ( 'news' === $type ? 'news' : 'announcement' ) ); ?>">刷新</a>
		<?php if ( $can_manage ) : ?>
			<a class="btn btn-sm btn-primary" href="<?php echo fubi_url( $base . '/create' ); ?>"><i class="bi bi-plus-lg"></i> 新增<?php echo e( $type_label ); ?></a>
		<?php endif; ?>
	</div>
</div>

<div class="admin-card mb-3">
	<form class="row g-2 align-items-end" method="get" action="<?php echo fubi_url( $base ); ?>">
		<div class="col-md-4">
			<label class="form-label small mb-1">搜索标题</label>
			<input class="form-control form-control-sm" name="q" value="<?php echo e( $q ); ?>" placeholder="输入关键词">
		</div>
		<div class="col-md-2">
			<button class="btn btn-sm btn-outline-secondary" type="submit">搜索</button>
			<?php if ( '' !== $q ) : ?><a class="btn btn-sm btn-light" href="<?php echo fubi_url( $base ); ?>">重置</a><?php endif; ?>
		</div>
	</form>
</div>

<div class="admin-card mb-0">
	<div class="admin-card__head">
		<div>
			<h3 class="admin-card__title">内容列表</h3>
			<p class="admin-card__desc">共 <?php echo count( $rows ); ?> 条，按置顶与发布时间排序。</p>
		</div>
		<a class="btn btn-sm btn-light" href="<?php echo fubi_url(); ?>" target="_blank" rel="noopener">查看首页</a>
	</div>

	<?php if ( empty( $rows ) ) : ?>
		<p class="text-muted small mb-0">暂无内容。</p>
	<?php else : ?>
		<div class="table-wrap">
			<table class="table table-hover align-middle">
				<thead><tr><th>标题</th><th>置顶</th><th>发布时间</th><th class="text-end">操作</th></tr></thead>
				<tbody>
					<?php foreach ( $rows as $row ) : ?>
						<tr>
							<td>
								<div class="fw-semibold"><?php echo e( $row['title'] ); ?></div>
								<div class="text-muted small"><?php echo e( mb_substr( (string) ( $row['excerpt'] ?? '' ), 0, 60 ) ); ?></div>
							</td>
							<td><?php echo (int) $row['is_top'] === 1 ? '<span class="badge text-bg-danger">置顶</span>' : '<span class="text-muted">—</span>'; ?></td>
							<td class="text-muted small"><?php echo e( $row['published_at'] ?: '—' ); ?></td>
							<td class="text-end">
								<div class="d-flex gap-1 justify-content-end">
									<a class="btn btn-sm btn-light" href="<?php echo fubi_url( 'news/' . (int) $row['id'] ); ?>" target="_blank" rel="noopener">查看</a>
									<?php if ( $can_manage ) : ?>
										<a class="btn btn-sm btn-outline-primary" href="<?php echo fubi_url( $base . '/' . (int) $row['id'] . '/edit' ); ?>">编辑</a>
										<form method="post" action="<?php echo fubi_url( $base . '/' . (int) $row['id'] . '/delete' ); ?>" onsubmit="return confirm('确定删除这条内容吗?')">
											<?php echo admin_csrf_field(); ?>
											<button class="btn btn-sm btn-light text-danger" type="submit">删除</button>
										</form>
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
