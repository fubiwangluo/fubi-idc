<?php
/**
 * 供应商新增/编辑。
 *
 * @var array|null $supplier
 * @var string     $error
 */
$s = $supplier ?: [];
$v = static function ( string $key, $default = '' ) use ( $s ) {
	return array_key_exists( $key, $s ) && null !== $s[ $key ] ? $s[ $key ] : $default;
};
$editing = ! empty( $s['id'] );
?>
<div class="d-flex align-items-center justify-content-between mb-3">
	<div>
		<h2 class="h5 mb-1"><?php echo $editing ? '编辑供应商' : '新增供应商'; ?></h2>
		<p class="text-muted small mb-0">供应商保存后可测试连接并同步商品。</p>
	</div>
	<a class="btn btn-sm btn-light" href="<?php echo fubi_url( 'admin/suppliers' ); ?>">返回列表</a>
</div>

<?php if ( '' !== $error ) : ?>
	<div class="alert alert-danger py-2 small"><?php echo e( $error ); ?></div>
<?php endif; ?>

<form method="post" action="<?php echo fubi_url( $editing ? 'admin/suppliers/' . (int) $s['id'] . '/edit' : 'admin/suppliers/create' ); ?>">
	<?php echo admin_csrf_field(); ?>

	<div class="admin-card">
		<div class="admin-card__head">
			<div>
				<h3 class="admin-card__title">接口信息</h3>
				<p class="admin-card__desc">API 账号/密钥来自上游系统的 API 管理，请确保账号具备代理权限。</p>
				<div class="form-text mt-1">
					登录上游用的是这里填的 <b>API 密钥</b>（在 <code>/zjmf_api_login</code> 里作为密码提交），
					<b>不是</b>上游账户的登录密码；账户密码只在「验证并查看」时用于在上游页面显示密钥。
				</div>
			</div>
		</div>
		<div class="row g-3">
			<div class="col-md-4">
				<label class="form-label" for="name">供应商名称</label>
				<input class="form-control" id="name" name="name" value="<?php echo e( $v( 'name' ) ); ?>" required>
			</div>
			<div class="col-md-4">
				<label class="form-label" for="type">上游类型</label>
				<select class="form-select" id="type" name="type">
					<option value="finance"<?php echo 'finance' === $v( 'type', 'finance' ) ? ' selected' : ''; ?>>魔方财务</option>
					<option value="v10"<?php echo 'v10' === $v( 'type' ) ? ' selected' : ''; ?>>智简魔方 V10</option>
					<option value="cloud"<?php echo 'cloud' === $v( 'type' ) ? ' selected' : ''; ?>>智简魔方云</option>
				</select>
				<div class="form-text">
					魔方云按 V10 接口直连：接口地址填魔方云站点根地址，API 账号/密钥使用具备代理权限的账号。
					同步时会读取商品详情中的区域、线路、规格、镜像与计价表，上架后可在购买弹窗中选择配置。
					<br><b>注意</b>：经「魔方财务」中转时，财务只导出自己的代理配置，磁盘等上限会固定成财务模板值（常见 0–1000G）；
					要拿到魔方云真实上限，请直接使用「智简魔方云」类型对接。
				</div>
			</div>
			<div class="col-md-4">
				<label class="form-label" for="currency">结算币种</label>
				<input class="form-control" id="currency" name="currency" value="<?php echo e( $v( 'currency', 'CNY' ) ); ?>" placeholder="CNY">
			</div>
			<div class="col-md-8">
				<label class="form-label" for="api">接口地址</label>
				<input class="form-control" id="api" name="api" value="<?php echo e( $v( 'api' ) ); ?>" placeholder="https://www.example.com" required>
				<div class="form-text">只填站点根地址，不要带 <code>/api</code>。</div>
			</div>
			<div class="col-md-4">
				<label class="form-label" for="login_url">前台登录地址</label>
				<input class="form-control" id="login_url" name="login_url" value="<?php echo e( $v( 'login_url' ) ); ?>" placeholder="可选">
			</div>
			<div class="col-md-4">
				<label class="form-label" for="api_user">API 账号</label>
				<input class="form-control" id="api_user" name="api_user" value="<?php echo e( $v( 'api_user' ) ); ?>" required>
			</div>
			<div class="col-md-4">
				<label class="form-label" for="api_key">API 密钥</label>
				<input class="form-control" id="api_key" name="api_key" type="password" autocomplete="new-password" placeholder="<?php echo $editing && '' !== (string) $v( 'api_key' ) ? '已保存，留空不修改' : '请输入 API 密钥'; ?>"<?php echo $editing ? '' : ' required'; ?>>
			</div>
			<div class="col-md-4">
				<label class="form-label" for="rate">汇率</label>
				<input class="form-control" id="rate" name="rate" type="number" step="0.0001" value="<?php echo e( $v( 'rate', '1.0000' ) ); ?>">
				<div class="form-text">上游币种换算人民币，1 表示不换算。</div>
			</div>
			<div class="col-md-4">
				<label class="form-label" for="price_basis">取价方式</label>
				<select class="form-select" id="price_basis" name="price_basis">
					<option value="agent"<?php echo 'agent' === $v( 'price_basis', 'agent' ) ? ' selected' : ''; ?>>代理价</option>
					<option value="standard"<?php echo 'standard' === $v( 'price_basis' ) ? ' selected' : ''; ?>>标准价</option>
				</select>
			</div>
			<div class="col-md-8">
				<label class="form-label" for="remark">备注</label>
				<input class="form-control" id="remark" name="remark" value="<?php echo e( $v( 'remark' ) ); ?>">
			</div>
		</div>
	</div>

	<div class="admin-card">
		<div class="admin-card__head">
			<div>
				<h3 class="admin-card__title">定价规则</h3>
				<p class="admin-card__desc">商品售价 = 上游月成本 × 汇率，再按规则加价。商品和分组可单独覆盖。</p>
			</div>
		</div>
		<div class="row g-3">
			<div class="col-md-6">
				<label class="form-label">新购加价</label>
				<div class="input-group">
					<select class="form-select" name="markup_type" style="max-width:130px">
						<option value="percent"<?php echo 'percent' === $v( 'markup_type', 'percent' ) ? ' selected' : ''; ?>>按百分比</option>
						<option value="fixed"<?php echo 'fixed' === $v( 'markup_type' ) ? ' selected' : ''; ?>>按固定值</option>
					</select>
					<input class="form-control" name="markup_value" type="number" step="0.01" value="<?php echo e( $v( 'markup_value', '0.00' ) ); ?>">
					<span class="input-group-text">% / 元</span>
				</div>
				<div class="form-text">例如百分比 20 表示加价 20%；固定值 10 表示每月加 10 元。</div>
			</div>
			<div class="col-md-6">
				<label class="form-label">续费加价</label>
				<div class="input-group">
					<select class="form-select" name="renew_markup_type" style="max-width:130px">
						<option value="percent"<?php echo 'percent' === $v( 'renew_markup_type', 'percent' ) ? ' selected' : ''; ?>>按百分比</option>
						<option value="fixed"<?php echo 'fixed' === $v( 'renew_markup_type' ) ? ' selected' : ''; ?>>按固定值</option>
					</select>
					<input class="form-control" name="renew_markup_value" type="number" step="0.01" value="<?php echo e( $v( 'renew_markup_value', '0.00' ) ); ?>">
					<span class="input-group-text">% / 元</span>
				</div>
			</div>
		</div>

		<div class="d-flex flex-wrap gap-4 mt-3">
			<?php echo admin_switch( 'enabled', 'enabled', '启用该供应商', (int) $v( 'enabled', 1 ) === 1 ); ?>
			<?php echo admin_switch( 'auto_provision', 'auto_provision', '支付后自动开通/续费', (int) $v( 'auto_provision', 0 ) === 1 ); ?>
			<div class="form-check">
				<input type="hidden" name="sync_groups" value="1">
			</div>
		</div>
	</div>

	<div class="d-flex gap-2">
		<button class="btn btn-primary" type="submit">保存供应商</button>
		<a class="btn btn-light" href="<?php echo fubi_url( 'admin/suppliers' ); ?>">取消</a>
	</div>
</form>
