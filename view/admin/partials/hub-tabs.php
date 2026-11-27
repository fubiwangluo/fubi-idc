<?php
/**
 * 后台模块内统一标签。
 *
 * @var array  $hubTabs  [['label','icon','url','match'=>[],'permission'=>''], ...]
 * @var string $hubLabel 可访问名称
 */
$hubTabs  = isset( $hubTabs ) && is_array( $hubTabs ) ? $hubTabs : array();
$hubLabel = (string) ( $hubLabel ?? '模块导航' );
$hubPath  = '/' . trim( (string) request()->pathinfo(), '/' );

$hubCan = static function ( array $tab ) : bool {
	$permission = (string) ( $tab['permission'] ?? '' );
	$any        = (array) ( $tab['permission_any'] ?? array() );
	if ( '' !== $permission && admin_can( $permission ) ) {
		return true;
	}
	return ! empty( $any ) && admin_can_any( $any );
};

$hubTabs = array_values( array_filter( $hubTabs, $hubCan ) );
?>
<?php if ( count( $hubTabs ) > 1 ) : ?>
	<nav class="auth-settings-tabs" aria-label="<?php echo e( $hubLabel ); ?>">
		<?php foreach ( $hubTabs as $tab ) : ?>
			<?php
			$active = false;
			foreach ( (array) ( $tab['match'] ?? array() ) as $prefix ) {
				$prefix = rtrim( (string) $prefix, '/' );
				if ( '' !== $prefix && ( $hubPath === $prefix || str_starts_with( $hubPath, $prefix . '/' ) ) ) {
					$active = true;
					break;
				}
			}
			foreach ( (array) ( $tab['match_exact'] ?? array() ) as $exact ) {
				if ( $hubPath === rtrim( (string) $exact, '/' ) ) {
					$active = true;
					break;
				}
			}
			?>
			<a class="auth-settings-tab<?php echo $active ? ' is-active' : ''; ?>" href="<?php echo fubi_url( (string) $tab['url'] ); ?>">
				<i class="bi <?php echo e( (string) ( $tab['icon'] ?? 'bi-circle' ) ); ?>"></i><?php echo e( (string) $tab['label'] ); ?>
			</a>
		<?php endforeach; ?>
	</nav>
<?php endif; ?>
