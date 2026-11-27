<?php
/**
 * 后台 · 法律条款。
 *
 * @var array $docs
 * @var array $versions
 */
$tabs = [
	'terms'   => '服务协议',
	'privacy' => '隐私政策',
];
$active = 'terms';
?>
<?php include __DIR__ . '/partials/site-settings-tabs.php'; ?>

<div class="admin-card">
	<div class="admin-card__head">
		<div>
			<h2 class="admin-card__title">法律条款</h2>
			<p class="admin-card__desc">服务协议与隐私政策会显示在独立页面；修改内容时必须同时更新版本号，用户同意记录会保存版本、时间和来源。</p>
		</div>
	</div>

	<ul class="nav nav-pills admin-provider-tabs mb-3" role="tablist">
		<?php foreach ( $tabs as $key => $label ) : ?>
			<li class="nav-item" role="presentation">
				<button class="nav-link<?php echo $key === $active ? ' active' : ''; ?>" type="button" role="tab" data-legal-tab="<?php echo e( $key ); ?>"><?php echo e( $label ); ?></button>
			</li>
		<?php endforeach; ?>
	</ul>

	<?php foreach ( $tabs as $key => $label ) : ?>
		<?php
		$doc = $docs[ $key ] ?? [];
		$versionRows = $versions[ $key ] ?? [];
		?>
		<div class="legal-settings-pane" data-legal-pane="<?php echo e( $key ); ?>"<?php echo $key === $active ? '' : ' hidden'; ?>>
			<form method="post" action="<?php echo fubi_url( 'admin/settings/legal' ); ?>">
				<?php echo admin_csrf_field(); ?>
				<input type="hidden" name="type" value="<?php echo e( $key ); ?>">
				<div class="admin-card">
					<div class="admin-card__head">
						<div>
							<h3 class="admin-card__title"><?php echo e( $label ); ?></h3>
							<p class="admin-card__desc">
								<?php if ( ! empty( $doc['is_default'] ) ) : ?>
									当前为系统默认模板，保存后会写入数据库并成为正式版本。
								<?php else : ?>
									当前版本 <?php echo e( $doc['version'] ?? '' ); ?>，生效时间 <?php echo e( $doc['effective_at'] ?: '—' ); ?>。
								<?php endif; ?>
							</p>
						</div>
						<a class="btn btn-sm btn-light" href="<?php echo fubi_url( 'terms' === $key ? 'terms' : 'privacy' ); ?>" target="_blank" rel="noopener">预览</a>
					</div>

					<div class="row g-3">
						<div class="col-md-8">
							<label class="form-label" for="legal_title_<?php echo e( $key ); ?>">页面标题</label>
							<input class="form-control" id="legal_title_<?php echo e( $key ); ?>" name="title" value="<?php echo e( (string) ( $doc['title'] ?? $label ) ); ?>" maxlength="100" required>
						</div>
						<div class="col-md-4">
							<label class="form-label" for="legal_version_<?php echo e( $key ); ?>">版本号</label>
							<input class="form-control" id="legal_version_<?php echo e( $key ); ?>" name="version" value="<?php echo e( (string) ( $doc['version'] ?? '1.0' ) ); ?>" maxlength="40" required>
							<div class="form-text">修改内容后必须更新版本号。</div>
						</div>
						<div class="col-12">
							<label class="form-label" for="legal_content_<?php echo e( $key ); ?>">条款内容</label>
							<textarea class="form-control font-monospace" id="legal_content_<?php echo e( $key ); ?>" name="content" rows="22" required><?php echo e( (string) ( $doc['content'] ?? '' ) ); ?></textarea>
							<div class="form-text">纯文本保存，支持换行；可使用 <code>{brand}</code>、<code>{company}</code>、<code>{site_url}</code>、<code>{contact_email}</code>、<code>{contact_phone}</code>、<code>{date}</code> 占位符。</div>
						</div>
					</div>

					<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">
						<div class="text-muted small">保存后立即在前台生效；用户下次访问账号页面时需要同意新版本。</div>
						<button class="btn btn-primary" type="submit">保存<?php echo e( $label ); ?></button>
					</div>
				</div>
			</form>

			<?php if ( $versionRows ) : ?>
				<div class="admin-card">
					<div class="admin-card__head"><h3 class="admin-card__title">历史版本</h3></div>
					<div class="table-wrap">
						<table class="table table-sm align-middle mb-0">
							<thead><tr><th>版本</th><th>生效时间</th><th>创建时间</th></tr></thead>
							<tbody>
								<?php foreach ( $versionRows as $v ) : ?>
									<tr>
										<td><?php echo e( (string) $v['version'] ); ?></td>
										<td class="text-muted"><?php echo e( (string) ( $v['effective_at'] ?: '—' ) ); ?></td>
										<td class="text-muted"><?php echo e( (string) $v['created_at'] ); ?></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				</div>
			<?php endif; ?>
		</div>
	<?php endforeach; ?>
</div>

<script>
(function () {
	var tabs = document.querySelectorAll('[data-legal-tab]');
	var panes = document.querySelectorAll('[data-legal-pane]');
	function show(key) {
		Array.prototype.forEach.call(tabs, function (tab) {
			tab.classList.toggle('active', tab.getAttribute('data-legal-tab') === key);
		});
		Array.prototype.forEach.call(panes, function (pane) {
			var on = pane.getAttribute('data-legal-pane') === key;
			pane.hidden = !on;
		});
	}
	Array.prototype.forEach.call(tabs, function (tab) {
		tab.addEventListener('click', function () { show(tab.getAttribute('data-legal-tab')); });
	});
})();
</script>
