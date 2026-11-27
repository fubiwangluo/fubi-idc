<?php
/**
 * 后台 · 微信登录设置。
 *
 * @var array  $settings
 * @var bool   $configured
 * @var string $callback_url
 */
$v = static function ( $key, $default = '' ) use ( $settings ) {
	return isset( $settings[ $key ] ) ? (string) $settings[ $key ] : (string) $default;
};
$enabled  = '1' === $v( 'wechat_enabled', '0' );
$mode     = $v( 'wechat_mode', 'mp' );
$mpSet    = ! empty( $settings['wechat_mp_secret_set'] );
$openSet  = ! empty( $settings['wechat_open_secret_set'] );
$autoReg  = '1' === $v( 'wechat_auto_register', '1' );
?>
<?php include __DIR__ . '/partials/auth-settings-tabs.php'; ?>

<div class="alert alert-info py-2 small">
	微信登录要求站点使用已备案域名并通过 80/443 端口访问；本地 IP、端口或未备案域名无法完成微信回调。
	当前回调地址：<code><?php echo e( $callback_url ); ?></code>
</div>

<form method="post" action="<?php echo fubi_url( 'admin/settings/wechat' ); ?>">
	<?php echo admin_csrf_field(); ?>

	<div class="admin-card">
		<div class="admin-card__head">
			<div>
				<h3 class="admin-card__title">微信登录</h3>
				<p class="admin-card__desc">支持公众号网页授权登录与开放平台网站应用扫码登录，二者选择其一。</p>
			</div>
			<div class="d-flex gap-2">
				<span class="badge text-bg-<?php echo $enabled ? 'success' : 'secondary'; ?>"><?php echo $enabled ? '已启用' : '未启用'; ?></span>
				<span class="badge text-bg-<?php echo $configured ? 'success' : 'warning'; ?>"><?php echo $configured ? '已配置' : '未配置完整'; ?></span>
			</div>
		</div>

		<div class="row g-3">
			<div class="col-md-4">
				<label class="form-label">启用微信登录</label>
				<div class="form-check form-switch">
					<input class="form-check-input" type="checkbox" role="switch" name="wechat_enabled" value="1" id="wechat_enabled" <?php echo $enabled ? 'checked' : ''; ?>>
					<label class="form-check-label small" for="wechat_enabled">登录页显示「微信扫码登录」</label>
				</div>
			</div>
			<div class="col-md-4">
				<label class="form-label" for="wechat_mode">登录方式</label>
				<select class="form-select" id="wechat_mode" name="wechat_mode">
					<option value="mp"<?php echo 'mp' === $mode ? ' selected' : ''; ?>>公众号网页授权（mp）</option>
					<option value="open"<?php echo 'open' === $mode ? ' selected' : ''; ?>>开放平台网站应用扫码（open）</option>
				</select>
				<div class="form-text">公众号需为已认证服务号；扫码登录需在开放平台创建「网站应用」。</div>
			</div>
			<div class="col-md-4">
				<label class="form-label">自动注册</label>
				<div class="form-check form-switch">
					<input class="form-check-input" type="checkbox" role="switch" name="wechat_auto_register" value="1" id="wechat_auto_register" <?php echo $autoReg ? 'checked' : ''; ?>>
					<label class="form-check-label small" for="wechat_auto_register">未绑定时自动创建账号</label>
				</div>
			</div>
		</div>
	</div>

	<div class="admin-card">
		<div class="admin-card__head">
			<div>
				<h3 class="admin-card__title">公众号网页授权</h3>
				<p class="admin-card__desc">
					公众号后台 → 设置与开发 → 公众号设置 → 功能设置 → 网页授权域名，填写站点域名（不含协议与路径）。
					AppSecret 使用 AES-256-GCM 加密存储。
				</p>
			</div>
		</div>
		<div class="row g-3">
			<div class="col-md-6">
				<label class="form-label" for="wechat_mp_appid">AppID</label>
				<input class="form-control" id="wechat_mp_appid" name="wechat_mp_appid" value="<?php echo e( $v( 'wechat_mp_appid' ) ); ?>" placeholder="wx1234567890abcdef">
			</div>
			<div class="col-md-6">
				<label class="form-label" for="wechat_mp_secret">AppSecret</label>
				<input class="form-control" id="wechat_mp_secret" name="wechat_mp_secret" type="password" autocomplete="new-password" placeholder="<?php echo $mpSet ? '已保存，留空不修改' : '请输入公众号 AppSecret'; ?>">
			</div>
			<div class="col-md-4">
				<label class="form-label" for="wechat_mp_scope">授权作用域</label>
				<select class="form-select" id="wechat_mp_scope" name="wechat_mp_scope">
					<option value="snsapi_userinfo"<?php echo 'snsapi_base' !== $v( 'wechat_mp_scope', 'snsapi_userinfo' ) ? ' selected' : ''; ?>>snsapi_userinfo（获取昵称头像，推荐）</option>
					<option value="snsapi_base"<?php echo 'snsapi_base' === $v( 'wechat_mp_scope' ) ? ' selected' : ''; ?>>snsapi_base（静默授权，仅 openid）</option>
				</select>
			</div>
		</div>
	</div>

	<div class="admin-card">
		<div class="admin-card__head">
			<div>
				<h3 class="admin-card__title">开放平台扫码登录</h3>
				<p class="admin-card__desc">
					微信开放平台 → 管理中心 → 网站应用，授权回调域填写站点域名（不含协议与路径）。
					需网站应用审核通过后才可使用扫码登录。
				</p>
			</div>
		</div>
		<div class="row g-3">
			<div class="col-md-6">
				<label class="form-label" for="wechat_open_appid">网站应用 AppID</label>
				<input class="form-control" id="wechat_open_appid" name="wechat_open_appid" value="<?php echo e( $v( 'wechat_open_appid' ) ); ?>" placeholder="wx1234567890abcdef">
			</div>
			<div class="col-md-6">
				<label class="form-label" for="wechat_open_secret">网站应用 AppSecret</label>
				<input class="form-control" id="wechat_open_secret" name="wechat_open_secret" type="password" autocomplete="new-password" placeholder="<?php echo $openSet ? '已保存，留空不修改' : '请输入网站应用 AppSecret'; ?>">
			</div>
		</div>
	</div>

	<div class="d-flex gap-2">
		<button class="btn btn-primary" type="submit">保存设置</button>
		<a class="btn btn-light" href="<?php echo fubi_url( 'login' ); ?>" target="_blank" rel="noopener">查看登录页</a>
	</div>
</form>
