<?php
/**
 * 后台 · 教程中心列表。
 *
 * @var array  $rows
 * @var string $q
 * @var bool   $can_create
 * @var bool   $can_edit
 * @var bool   $can_delete
 */
use app\service\ContentService;
use app\service\TutorialService;

$rows = $rows ?? array();
?>
<?php include __DIR__ . '/partials/content-tabs.php'; ?>

<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
	<div>
		<h2 class="h5 mb-1">教程中心</h2>
		<p class="text-muted small mb-0">发布购买、配置与使用教程，支持封面与附件上传。</p>
	</div>
	<?php if ( ! empty( $can_create ) ) : ?>
		<a class="btn btn-primary" href="<?php echo fubi_url( 'admin/tutorials/create' ); ?>"><i class="bi bi-plus-lg me-1"></i>新增教程</a>
	<?php endif; ?>
</div>

<div class="admin-card">
	<div class="admin-card__head">
		<div>
			<h3 class="admin-card__title">教程列表</h3>
			<p class="admin-card__desc">共 <?php echo count( $rows ); ?> 篇教程。</p>
		</div>
		<form class="d-flex gap-2" method="get" action="<?php echo fubi_url( 'admin/tutorials' ); ?>">
			<input class="form-control form-control-sm" name="q" value="<?php echo e( $q ); ?>" placeholder="搜索标题 / 分类" style="width:200px">
			<button class="btn btn-sm btn-outline-secondary" type="submit">搜索</button>
		</form>
	</div>

	<?php if ( empty( $rows ) ) : ?>
		<p class="text-muted small mb-0">还没有教程。<?php echo ! empty( $can_create ) ? '点击右上角「新增教程」发布第一篇。' : ''; ?></p>
	<?php else : ?>
		<div class="table-wrap">
			<table class="table table-hover align-middle mb-0">
				<thead>
					<tr>
						<th style="width:90px">封面</th>
						<th>标题</th>
						<th style="width:120px">分类</th>
						<th style="width:90px">浏览</th>
						<th style="width:120px">附件</th>
						<th style="width:80px">排序</th>
						<th style="width:80px">状态</th>
						<th style="width:170px" class="text-end">操作</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $rows as $t ) : ?>
						<?php $cover = TutorialService::coverUrl( (string) ( $t['cover'] ?? '' ) ); ?>
						<tr>
							<td>
								<?php if ( '' !== $cover ) : ?>
									<img src="<?php echo e( $cover ); ?>" alt="" style="width:72px;height:44px;object-fit:cover;border-radius:6px">
								<?php else : ?>
									<span class="text-muted small">无</span>
								<?php endif; ?>
							</td>
							<td>
								<div class="fw-semibold"><?php echo e( $t['title'] ); ?></div>
								<?php if ( ! empty( $t['summary'] ) ) : ?>
									<div class="text-muted small text-truncate" style="max-width:380px"><?php echo e( $t['summary'] ); ?></div>
								<?php endif; ?>
							</td>
							<td class="small"><?php echo e( $t['category'] ?: '通用教程' ); ?></td>
							<td class="small text-muted"><?php echo (int) $t['views']; ?></td>
							<td class="small">
								<?php if ( ! empty( $t['file_path'] ) ) : ?>
									<span class="badge text-bg-light"><?php echo e( strtoupper( (string) $t['file_type'] ) ); ?> · <?php echo e( ContentService::sizeLabel( (int) $t['file_size'] ) ); ?></span>
								<?php else : ?>
									<span class="text-muted">—</span>
								<?php endif; ?>
							</td>
							<td class="small"><?php echo (int) $t['sort']; ?></td>
							<td>
								<span class="badge text-bg-<?php echo (int) $t['enabled'] === 1 ? 'success' : 'secondary'; ?>"><?php echo (int) $t['enabled'] === 1 ? '已发布' : '草稿'; ?></span>
							</td>
							<td class="text-end">
								<a class="btn btn-sm btn-light" href="<?php echo fubi_url( 'tutorials/' . (int) $t['id'] ); ?>" target="_blank" rel="noopener">预览</a>
								<?php if ( ! empty( $can_edit ) ) : ?>
									<a class="btn btn-sm btn-outline-primary" href="<?php echo fubi_url( 'admin/tutorials/' . (int) $t['id'] . '/edit' ); ?>">编辑</a>
								<?php endif; ?>
								<?php if ( ! empty( $can_delete ) ) : ?>
									<form class="d-inline" method="post" action="<?php echo fubi_url( 'admin/tutorials/' . (int) $t['id'] . '/delete' ); ?>" onsubmit="return confirm('删除该教程？封面与附件会一并删除。');">
										<?php echo admin_csrf_field(); ?>
										<button class="btn btn-sm btn-outline-danger" type="submit">删除</button>
									</form>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</div>
