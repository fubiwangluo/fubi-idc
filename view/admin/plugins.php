<?php
/**
 * 后台 · 接口插件（按类别分页）。
 *
 * @var string $type
 * @var string $type_label
 * @var array  $types
 * @var array  $items
 * @var bool   $can_upload
 */
?>
<div class="admin-card">
	<div class="admin-card__head">
		<div>
			<h2 class="admin-card__title">接口插件</h2>
			<p class="admin-card__desc">支付、短信、实名接口按插件方式安装和启停；第三方插件可通过 ZIP 包上传。余额支付为内置能力，不受插件影响。</p>
		</div>
	</div>

	<div class="d-flex flex-wrap gap-2">
		<?php foreach ( $types as $key => $label ) : ?>
			<a class="btn btn-sm <?php echo $key === $type ? 'btn-primary' : 'btn-light'; ?>"
			   href="<?php echo fubi_url( 'admin/plugins/' . $key ); ?>">
				<?php echo e( $label ); ?>
			</a>
		<?php endforeach; ?>
	</div>
</div>

<div class="admin-card">
	<div class="admin-card__head">
		<div>
			<h2 class="admin-card__title"><?php echo e( $type_label ); ?></h2>
			<p class="admin-card__desc">
				<?php if ( 'payment' === $type ) : ?>
					可同时启用多个支付渠道，收银台会显示所有已启用方式。
				<?php else : ?>
					同一时间只启用一个接口；启用新接口会自动停用同类的其他接口。
				<?php endif; ?>
			</p>
		</div>
	</div>

	<?php if ( $can_upload ) : ?>
		<form class="border rounded-3 p-3 mb-3" method="post" enctype="multipart/form-data"
			  action="<?php echo fubi_url( 'admin/plugins/upload' ); ?>">
			<?php echo admin_csrf_field(); ?>
			<input type="hidden" name="type" value="<?php echo e( $type ); ?>">
			<div class="d-flex flex-wrap align-items-end gap-2">
				<div class="flex-grow-1" style="min-width:240px">
					<label class="form-label mb-1" for="plugin_package">上传第三方插件包（.zip）</label>
					<input class="form-control form-control-sm" id="plugin_package" name="package" type="file" accept=".zip" required>
					<div class="form-text">
						包内需包含 <code>plugin.json</code>，入口类需实现对应的插件接口；ZIP 不超过 5MB。
						<?php if ( 'payment' === $type ) : ?>
							支付插件需实现 <code>PaymentPluginInterface</code>。
						<?php elseif ( 'sms' === $type ) : ?>
							短信插件需实现 <code>SmsPluginInterface</code>。
						<?php else : ?>
							实名插件需实现 <code>RealnamePluginInterface</code>。
						<?php endif; ?>
					</div>
				</div>
				<button class="btn btn-primary btn-sm" type="submit">上传并安装</button>
			</div>
		</form>
	<?php else : ?>
		<div class="alert alert-light border py-2 small mb-3">第三方插件包仅超级管理员可上传。</div>
	<?php endif; ?>

	<div class="row g-3">
		<?php foreach ( $items as $item ) : ?>
			<?php
			$row = $item['installed'];
			$installed = ! empty( $row );
			$enabled = $installed && (int) $row['status'] === 1;
			$isUpload = 'upload' === ( $item['source'] ?? 'builtin' );
			?>
			<div class="col-md-6">
				<div class="border rounded-3 p-3 h-100 d-flex flex-column gap-2" style="background:#fff">
					<div class="d-flex align-items-start justify-content-between gap-2">
						<div>
							<div class="fw-semibold">
								<?php echo e( $item['name'] ); ?>
								<span class="text-muted small">v<?php echo e( $item['version'] ); ?></span>
								<?php if ( $isUpload ) : ?>
									<span class="badge text-bg-info ms-1">第三方</span>
								<?php endif; ?>
							</div>
							<div class="text-muted small"><?php echo e( $item['description'] ); ?></div>
							<?php if ( $isUpload ) : ?>
								<div class="text-muted small mt-1">代码：<code><?php echo e( $item['code'] ); ?></code></div>
							<?php endif; ?>
						</div>
						<span class="badge text-bg-<?php echo $enabled ? 'success' : ( $installed ? 'secondary' : 'light text-dark' ); ?>">
							<?php echo $enabled ? '已启用' : ( $installed ? '已安装 · 未启用' : '未安装' ); ?>
						</span>
					</div>
					<div class="mt-auto d-flex flex-wrap align-items-center gap-2">
						<a class="btn btn-sm btn-light" href="<?php echo fubi_url( $item['config_url'] ); ?>">配置</a>
						<?php if ( admin_can( 'plugin.manage' ) ) : ?>
							<?php if ( ! $installed ) : ?>
								<form method="post" action="<?php echo fubi_url( 'admin/plugins/' . $type . '/' . $item['code'] . '/install' ); ?>">
									<?php echo admin_csrf_field(); ?>
									<button class="btn btn-sm btn-primary" type="submit">安装并启用</button>
								</form>
							<?php else : ?>
								<form method="post" action="<?php echo fubi_url( 'admin/plugins/' . $type . '/' . $item['code'] . ( $enabled ? '/disable' : '/enable' ) ); ?>">
									<?php echo admin_csrf_field(); ?>
									<button class="btn btn-sm <?php echo $enabled ? 'btn-light' : 'btn-primary'; ?>" type="submit"><?php echo $enabled ? '停用' : '启用'; ?></button>
								</form>
								<form method="post" action="<?php echo fubi_url( 'admin/plugins/' . $type . '/' . $item['code'] . '/uninstall' ); ?>"
									  onsubmit="return confirm('<?php echo $isUpload ? '确认卸载该第三方插件吗？插件文件会移入备份目录，配置将删除。' : '确认卸载该插件吗？卸载后对应接口将不可用，密钥配置会保留。'; ?>');">
									<?php echo admin_csrf_field(); ?>
									<button class="btn btn-sm btn-light text-danger" type="submit">卸载</button>
								</form>
							<?php endif; ?>
						<?php endif; ?>
					</div>
				</div>
			</div>
		<?php endforeach; ?>
	</div>
</div>
