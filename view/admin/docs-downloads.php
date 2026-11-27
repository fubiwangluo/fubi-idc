<?php
/**
 * 后台 · 资源下载列表。
 *
 * @var array  $rows
 * @var string $q
 * @var bool   $can_manage
 */
use app\service\ContentService;
?>
<?php include __DIR__ . '/partials/content-tabs.php'; ?>

<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
	<div>
		<h2 class="h5 mb-1">资源下载</h2>
		<p class="text-muted small mb-0">发布常用工具、系统镜像、使用文档等资源，前台 /downloads 展示。</p>
	</div>
	<div class="d-flex gap-2">
		<a class="btn btn-sm btn-light" href="<?php echo fubi_url( 'downloads' ); ?>" target="_blank" rel="noopener">查看前台</a>
		<?php if ( $can_manage ) : ?>
			<a class="btn btn-sm btn-primary" href="<?php echo fubi_url( 'admin/docs/downloads/create' ); ?>"><i class="bi bi-plus-lg"></i> 新增资源</a>
		<?php endif; ?>
	</div>
</div>

<div class="admin-card mb-3">
	<form class="row g-2 align-items-end" method="get" action="<?php echo fubi_url( 'admin/docs/downloads' ); ?>">
		<div class="col-md-4">
			<label class="form-label small mb-1">搜索资源</label>
			<input class="form-control form-control-sm" name="q" value="<?php echo e( $q ); ?>" placeholder="输入资源名称">
		</div>
		<div class="col-md-2">
			<button class="btn btn-sm btn-outline-secondary" type="submit">搜索</button>
			<?php if ( '' !== $q ) : ?><a class="btn btn-sm btn-light" href="<?php echo fubi_url( 'admin/docs/downloads' ); ?>">重置</a><?php endif; ?>
		</div>
	</form>
</div>

<div class="admin-card mb-0">
	<div class="admin-card__head">
		<div>
			<h3 class="admin-card__title">资源列表</h3>
			<p class="admin-card__desc">共 <?php echo count( $rows ); ?> 个资源。</p>
		</div>
	</div>

	<?php if ( empty( $rows ) ) : ?>
		<p class="text-muted small mb-0">暂无资源。</p>
	<?php else : ?>
		<div class="table-wrap">
			<table class="table table-hover align-middle">
				<thead><tr><th>资源</th><th>分类</th><th>文件</th><th>下载量</th><th>状态</th><th>发布时间</th><th class="text-end">操作</th></tr></thead>
				<tbody>
					<?php foreach ( $rows as $row ) : ?>
						<tr>
							<td>
								<div class="fw-semibold"><?php echo e( $row['title'] ); ?></div>
								<div class="text-muted small"><?php echo e( mb_substr( (string) ( $row['description'] ?? '' ), 0, 50 ) ); ?></div>
							</td>
							<td class="text-muted small"><?php echo e( $row['category'] ?: '—' ); ?></td>
							<td class="small">
								<div><?php echo e( $row['file_name'] ?: '—' ); ?></div>
								<div class="text-muted"><?php echo e( ContentService::sizeLabel( (int) $row['file_size'] ) ); ?></div>
							</td>
							<td><?php echo (int) $row['downloads']; ?></td>
							<td>
								<span class="badge text-bg-<?php echo (int) $row['enabled'] === 1 ? 'success' : 'secondary'; ?>">
									<?php echo (int) $row['enabled'] === 1 ? '上架' : '下架'; ?>
								</span>
							</td>
							<td class="text-muted small"><?php echo e( $row['published_at'] ?: '—' ); ?></td>
							<td class="text-end">
								<div class="d-flex gap-1 justify-content-end">
									<?php if ( (int) $row['enabled'] === 1 ) : ?>
										<a class="btn btn-sm btn-light" href="<?php echo fubi_url( 'downloads/' . (int) $row['id'] . '/file' ); ?>">下载</a>
									<?php endif; ?>
									<?php if ( $can_manage ) : ?>
										<a class="btn btn-sm btn-outline-primary" href="<?php echo fubi_url( 'admin/docs/downloads/' . (int) $row['id'] . '/edit' ); ?>">编辑</a>
										<form method="post" action="<?php echo fubi_url( 'admin/docs/downloads/' . (int) $row['id'] . '/delete' ); ?>" onsubmit="return confirm('确定删除这个资源及其文件吗?')">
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
