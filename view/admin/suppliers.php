<?php
/**
 * 上游供应商列表。
 *
 * @var array $suppliers
 * @var bool  $can_manage
 */
$typeTone = array( 'v10' => 'primary', 'finance' => 'info', 'cloud' => 'success' );
?>
<?php include __DIR__ . '/partials/catalog-tabs.php'; ?>

<div class="d-flex align-items-start justify-content-between flex-wrap gap-3 mb-3">
	<div>
		<h2 class="h5 mb-1">上游供应商</h2>
		<p class="text-muted small mb-0">对接智简魔方云、智简魔方 V10 与魔方财务系统，支持商品/分组同步与自动开通。</p>
	</div>
	<div class="d-flex gap-2">
		<?php if ( $can_manage ) : ?>
			<a class="btn btn-sm btn-primary" href="<?php echo fubi_url( 'admin/suppliers/create' ); ?>">
				<i class="bi bi-plus-lg"></i> 新增供应商
			</a>
		<?php endif; ?>
	</div>
</div>

<?php if ( empty( $suppliers ) ) : ?>
	<div class="admin-card text-center py-5">
		<p class="text-muted mb-3">还没有供应商。</p>
		<?php if ( $can_manage ) : ?>
			<a class="btn btn-sm btn-primary" href="<?php echo fubi_url( 'admin/suppliers/create' ); ?>">新增第一个供应商</a>
		<?php endif; ?>
	</div>
<?php else : ?>
	<div class="sup-grid">
		<?php foreach ( $suppliers as $s ) : ?>
			<?php
			$enabled  = (int) $s['enabled'] === 1;
			$auto     = (int) $s['auto_provision'] === 1;
			$total    = (int) $s['product_total'];
			$online   = (int) $s['product_online'];
			$markup   = 'fixed' === $s['markup_type']
				? '+¥' . number_format( (float) $s['markup_value'], 2 )
				: rtrim( rtrim( number_format( (float) $s['markup_value'], 2, '.', '' ), '0' ), '.' ) . '%';
			$apiHost  = (string) preg_replace( '#^https?://#', '', rtrim( (string) $s['api'], '/' ) );
			?>
			<div class="sup-card">
				<div class="sup-card__head">
					<div>
						<h3 class="sup-card__name">
							<a href="<?php echo fubi_url( 'admin/suppliers/' . (int) $s['id'] ); ?>"><?php echo e( $s['name'] ); ?></a>
						</h3>
						<p class="sup-card__remark">
							<span class="badge text-bg-<?php echo $typeTone[ $s['type'] ] ?? 'secondary'; ?>"><?php echo e( $s['type_label'] ); ?></span>
							<?php echo $s['credential_set'] ? ' · 密钥已配置' : ' · <span class="text-danger">未配置密钥</span>'; ?>
						</p>
					</div>
					<span class="badge text-bg-<?php echo $enabled ? 'success' : 'secondary'; ?>"><?php echo $enabled ? '启用' : '停用'; ?></span>
				</div>

				<?php if ( ! empty( $s['remark'] ) ) : ?>
					<p class="sup-card__remark mb-0"><?php echo e( $s['remark'] ); ?></p>
				<?php endif; ?>

				<div class="sup-card__api">
					<a href="<?php echo e( $s['api'] ); ?>" target="_blank" rel="noopener"><?php echo e( $apiHost ); ?></a>
					<?php if ( ! empty( $s['api_user'] ) ) : ?> · <?php echo e( $s['api_user'] ); ?><?php endif; ?>
				</div>

				<div class="sup-card__meta">
					<div class="sup-meta">
						<span>商品（上架/总数）</span>
						<b><?php echo $online; ?> / <?php echo $total; ?></b>
					</div>
					<div class="sup-meta">
						<span>分组</span>
						<b><?php echo (int) $s['group_total']; ?></b>
					</div>
					<div class="sup-meta">
						<span>加价</span>
						<b><?php echo e( $markup ); ?></b>
					</div>
				</div>

				<div class="sup-card__actions">
					<?php if ( $can_manage ) : ?>
						<a class="btn btn-sm btn-outline-primary" href="<?php echo fubi_url( 'admin/suppliers/' . (int) $s['id'] . '/edit' ); ?>">编辑</a>
						<button class="btn btn-sm btn-light" type="button"
							data-test-supplier="<?php echo (int) $s['id']; ?>"
							data-test-url="<?php echo fubi_url( 'admin/suppliers/' . (int) $s['id'] . '/test' ); ?>"
							data-test-token="<?php echo e( csrf_token() ); ?>">连接测试</button>
					<?php endif; ?>
				</div>

				<div class="sup-card__foot">
					<span>自动开通：<?php echo $auto ? '开启' : '关闭'; ?></span>
					<span>最近同步：<?php echo e( $s['last_sync_at'] ?: '从未同步' ); ?></span>
				</div>
				<?php if ( ! empty( $s['health'] ) ) : ?>
					<p class="small mb-0 mt-2 <?php echo ! empty( $s['health']['ok'] ) ? 'text-success' : 'text-danger'; ?>">
						<i class="bi <?php echo ! empty( $s['health']['ok'] ) ? 'bi-check-circle' : 'bi-exclamation-triangle'; ?>"></i>
						后台保活检测 <?php echo e( (string) ( $s['health']['at'] ?? '' ) ); ?>：<?php echo e( mb_substr( (string) ( $s['health']['msg'] ?? '' ), 0, 80 ) ); ?>
					<?php
					$upstreamBase = (string) ( $s['login_url'] ?? '' );
					if ( '' === $upstreamBase ) {
						$upstreamBase = (string) ( $s['api'] ?? '' );
					}
					if ( '' !== $upstreamBase && preg_match( '#^(https?://[^/]+)#i', $upstreamBase, $m ) ) {
						$upstreamBase = $m[1];
					}
					?>
					<?php if ( empty( $s['health']['ok'] ) && '' !== $upstreamBase ) : ?>
						<a class="ms-1" href="<?php echo e( $upstreamBase ); ?>" target="_blank" rel="noopener">登录上游后台 → API 管理 → 验证并查看</a>
					<?php endif; ?>
					</p>
				<?php endif; ?>
				<p class="sup-card__result" data-test-result="<?php echo (int) $s['id']; ?>" hidden></p>
			</div>
		<?php endforeach; ?>
	</div>
<?php endif; ?>

<script>
(function () {
	Array.prototype.forEach.call(document.querySelectorAll('[data-test-supplier]'), function (btn) {
		btn.addEventListener('click', function () {
			var id = btn.getAttribute('data-test-supplier');
			var box = document.querySelector('[data-test-result="' + id + '"]');
			var doneBtn = (window.AdminUI && AdminUI.button) ? AdminUI.button(btn, '测试中…') : function () { btn.disabled = false; };
			var doneLoad = (window.AdminUI && AdminUI.loading) ? AdminUI.loading('正在连接上游…') : function () {};
			if (box) { box.hidden = false; box.className = 'sup-card__result is-loading'; box.textContent = '正在连接上游…'; }

			fetch(btn.getAttribute('data-test-url'), {
				method: 'POST',
				credentials: 'same-origin',
				headers: {
					'Accept': 'application/json',
					'X-CSRF-Token': btn.getAttribute('data-test-token'),
					'X-Requested-With': 'XMLHttpRequest'
				},
				body: new URLSearchParams({ _csrf: btn.getAttribute('data-test-token') })
			}).then(function (r) { return r.json(); }).then(function (res) {
				if (box) {
					box.className = 'sup-card__result ' + (res.ok ? 'is-ok' : 'is-bad');
					box.textContent = res.message || (res.ok ? '连接成功' : '连接失败');
				}
			}).catch(function () {
				if (box) { box.className = 'sup-card__result is-bad'; box.textContent = '连接失败，请检查网络或上游地址'; }
			}).then(function () {
				doneBtn();
				doneLoad();
			});
		});
	});
})();
</script>
