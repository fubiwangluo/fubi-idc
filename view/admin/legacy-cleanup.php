<?php
/**
 * 后台 · 旧版资源清理。
 *
 * @var array $files
 */
use app\service\ContentService;
?>
<?php include __DIR__ . '/partials/site-settings-tabs.php'; ?>

<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
	<div>
		<h2 class="h5 mb-1">旧版资源清理</h2>
		<p class="text-muted small mb-0">
			只扫描并清理 <code>public/assets</code> 下旧版首页/产品页遗留的 CSS 与图片。
			页面模板（<code>view/</code>）和代码目录不会出现在这里，也不会被删除。
		</p>
	</div>
</div>

<?php if ( empty( $files ) ) : ?>
	<div class="admin-card text-center py-5 text-muted">
		<i class="bi bi-check2-circle fs-1 d-block mb-2 text-success"></i>
		没有发现旧版残留文件，已经清理干净。
	</div>
<?php else : ?>
	<form method="post" action="<?php echo fubi_url( 'admin/settings/legacy' ); ?>">
		<?php echo admin_csrf_field(); ?>
		<div class="admin-card">
			<div class="admin-card__head">
				<div>
					<h3 class="admin-card__title">发现 <?php echo count( $files ); ?> 个旧版文件</h3>
					<p class="admin-card__desc">以下仅为旧版静态资源；当前模板与样式（site-v2.css / auth.css / admin.css 等）已受保护，不会被删除。</p>
				</div>
				<button class="btn btn-sm btn-outline-danger" type="submit" onclick="return confirm('确定删除选中的旧版资源吗？')">
					<i class="bi bi-trash me-1"></i>删除选中
				</button>
			</div>
			<div class="table-wrap">
				<table class="table align-middle mb-0">
					<thead><tr><th style="width:44px"><input class="form-check-input" type="checkbox" onclick="document.querySelectorAll('.legacy-check').forEach(function(c){c.checked=this.checked}.bind(this))"></th><th>文件</th><th>大小</th></tr></thead>
					<tbody>
						<?php foreach ( $files as $file ) : ?>
							<tr>
								<td><input class="form-check-input legacy-check" type="checkbox" name="files[]" value="<?php echo e( $file['path'] ); ?>"></td>
								<td class="small font-monospace"><?php echo e( $file['path'] ); ?></td>
								<td class="small text-muted"><?php echo e( ContentService::sizeLabel( (int) $file['size'] ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
	</form>
<?php endif; ?>
