<?php
/**
 * 用户中心 · API 管理。
 *
 * @var array  $keys
 * @var string $new_key
 * @var string $error
 */
?>
<?php if ( ! empty( $error ) ) : ?>
	<div class="ac-alert ac-alert--danger"><?php echo e( $error ); ?></div>
<?php endif; ?>

<?php if ( ! empty( $new_key ) ) : ?>
	<div class="ac-card" style="border-color:#B7E2C0;background:#F4FFF7">
		<div class="ac-card__head">
			<div>
				<h2 class="ac-card__title">新 API Key 已生成</h2>
				<p class="ac-card__desc">完整 Key 只显示这一次，请立即复制保存；离开页面后无法再次查看。</p>
			</div>
		</div>
		<div class="d-flex flex-wrap gap-2 align-items-center">
			<input class="ac-input flex-grow-1" id="new_api_key" type="text" readonly value="<?php echo e( $new_key ); ?>" style="font-family:ui-monospace,monospace">
			<button class="btn btn-primary" type="button" data-copy-key>复制 Key</button>
		</div>
	</div>
<?php endif; ?>

<div class="ac-card">
	<div class="ac-card__head">
		<div>
			<h2 class="ac-card__title">创建 API Key</h2>
			<p class="ac-card__desc">API Key 可用于下单、续费、查询订单/账单/服务等自动化操作。请勿泄露或提交到公开代码仓库。</p>
		</div>
	</div>
	<form class="ac-form" method="post" action="<?php echo fubi_url( 'account/api' ); ?>">
		<input type="hidden" name="_csrf" value="<?php echo e( csrf_token() ); ?>">
		<div class="row g-3 align-items-end">
			<div class="col-md-8">
				<label class="form-label" for="api_key_name">Key 名称</label>
				<input class="ac-input" id="api_key_name" name="name" type="text" maxlength="60" required placeholder="例如：监控脚本 / 自动续费 / 财务系统">
			</div>
			<div class="col-md-4">
				<button class="btn btn-primary w-100" type="submit">创建 API Key</button>
			</div>
		</div>
	</form>
</div>

<div class="ac-card">
	<div class="ac-card__head">
		<div>
			<h2 class="ac-card__title">我的 API Keys</h2>
			<p class="ac-card__desc">最多保留 10 个有效 Key；不再使用时请及时撤销。</p>
		</div>
	</div>
	<?php if ( empty( $keys ) ) : ?>
		<div class="ac-empty"><h3>暂无 API Key</h3><p>创建后即可通过 API 管理订单和服务。</p></div>
	<?php else : ?>
		<div class="ac-table-wrap">
			<table class="ac-table">
				<thead><tr><th>名称</th><th>Key 前缀</th><th>状态</th><th>创建时间</th><th>最近使用</th><th>操作</th></tr></thead>
				<tbody>
					<?php foreach ( $keys as $key ) : ?>
						<tr>
							<td><?php echo e( $key['name'] ); ?></td>
							<td><code><?php echo e( $key['key_prefix'] ); ?>…</code></td>
							<td>
								<span class="ac-badge ac-badge--<?php echo (int) $key['status'] === 1 ? 'ok' : ''; ?>">
									<?php echo (int) $key['status'] === 1 ? '有效' : '已撤销'; ?>
								</span>
							</td>
							<td class="is-muted"><?php echo e( $key['created_at'] ); ?></td>
							<td class="is-muted">
								<?php echo e( $key['last_used_at'] ?: '—' ); ?>
								<?php if ( ! empty( $key['last_used_ip'] ) ) : ?><div class="is-sub"><?php echo e( $key['last_used_ip'] ); ?></div><?php endif; ?>
							</td>
							<td>
								<?php if ( (int) $key['status'] === 1 ) : ?>
									<form method="post" action="<?php echo fubi_url( 'account/api/' . (int) $key['id'] . '/revoke' ); ?>" onsubmit="return confirm('确认撤销该 API Key 吗？撤销后使用它的程序将无法继续调用。');">
										<input type="hidden" name="_csrf" value="<?php echo e( csrf_token() ); ?>">
										<button class="ac-btn ac-btn--sm" type="submit">撤销</button>
									</form>
								<?php else : ?>
									<span class="is-muted">—</span>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</div>

<div class="ac-card">
	<div class="ac-card__head">
		<div>
			<h2 class="ac-card__title">API 调用说明</h2>
			<p class="ac-card__desc">所有接口使用 HTTPS，鉴权头二选一：<code>X-API-Key: fubi_xxx</code> 或 <code>Authorization: Bearer fubi_xxx</code>。</p>
		</div>
	</div>
	<div class="ac-table-wrap">
		<table class="ac-table">
			<thead><tr><th>方法</th><th>路径</th><th>说明</th></tr></thead>
			<tbody>
				<tr><td>GET</td><td><code>/api/v1/me</code></td><td>账号、余额、代理等级、实名状态</td></tr>
				<tr><td>GET</td><td><code>/api/v1/products</code></td><td>商品列表（含代理价）</td></tr>
				<tr><td>GET</td><td><code>/api/v1/products/{id}</code></td><td>商品详情、购买选项和周期价格</td></tr>
				<tr><td>GET</td><td><code>/api/v1/orders</code></td><td>订单列表</td></tr>
				<tr><td>POST</td><td><code>/api/v1/orders</code></td><td>创建订单，参数同网页下单</td></tr>
				<tr><td>GET</td><td><code>/api/v1/invoices</code></td><td>账单列表</td></tr>
				<tr><td>GET</td><td><code>/api/v1/invoices/{id}/pay-info</code></td><td>可用支付方式和余额</td></tr>
				<tr><td>POST</td><td><code>/api/v1/invoices/{id}/pay</code></td><td>发起支付，JSON：<code>{"method":"balance"}</code></td></tr>
				<tr><td>GET</td><td><code>/api/v1/services</code></td><td>服务列表</td></tr>
				<tr><td>GET</td><td><code>/api/v1/services/{id}</code></td><td>服务详情；加 <code>?credentials=1</code> 返回密码</td></tr>
				<tr><td>POST</td><td><code>/api/v1/services/{id}/renew</code></td><td>生成续费账单，JSON：<code>{"cycle":"monthly"}</code></td></tr>
			</tbody>
		</table>
	</div>
	<div class="ac-help mt-3">下单前需完成实名认证；API Key 权限等同于账号，请只在可信服务器保存。</div>
</div>

<script>
(function () {
	var btn = document.querySelector('[data-copy-key]');
	var input = document.getElementById('new_api_key');
	if (!btn || !input) return;
	btn.addEventListener('click', function () {
		input.select();
		input.setSelectionRange(0, input.value.length);
		try {
			navigator.clipboard.writeText(input.value);
			btn.textContent = '已复制';
		} catch (e) {
			document.execCommand('copy');
			btn.textContent = '已复制';
		}
	});
})();
</script>
