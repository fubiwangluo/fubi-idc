<?php
/**
 * 账号与认证设置页统一标签。
 */
$path = '/' . trim( (string) request()->pathinfo(), '/' );
$tabs = array(
	array( 'label' => '登录与注册', 'icon' => 'bi-shield-check', 'url' => 'admin/settings/auth',     'path' => '/admin/settings/auth',     'permission' => 'settings.auth' ),
	array( 'label' => '邮箱设置',   'icon' => 'bi-envelope-at',  'url' => 'admin/settings/mail',     'path' => '/admin/settings/mail',     'permission' => 'settings.mail' ),
	array( 'label' => '短信设置',   'icon' => 'bi-phone',        'url' => 'admin/settings/sms',      'path' => '/admin/settings/sms',      'permission' => 'settings.sms' ),
	array( 'label' => '微信登录',   'icon' => 'bi-wechat',       'url' => 'admin/settings/wechat',   'path' => '/admin/settings/wechat',   'permission' => 'settings.wechat' ),
	array( 'label' => '实名认证',   'icon' => 'bi-person-vcard', 'url' => 'admin/settings/realname', 'path' => '/admin/settings/realname', 'permission' => 'settings.realname' ),
);
$tabs = array_values( array_filter( $tabs, static fn( array $tab ) : bool => admin_can( (string) $tab['permission'] ) ) );
?>
<?php if ( count( $tabs ) > 1 ) : ?>
	<nav class="auth-settings-tabs" aria-label="账号与认证设置">
		<?php foreach ( $tabs as $tab ) : ?>
			<a class="auth-settings-tab<?php echo $path === $tab['path'] ? ' is-active' : ''; ?>" href="<?php echo fubi_url( $tab['url'] ); ?>">
				<i class="bi <?php echo e( $tab['icon'] ); ?>"></i><?php echo e( $tab['label'] ); ?>
			</a>
		<?php endforeach; ?>
	</nav>
<?php endif; ?>
