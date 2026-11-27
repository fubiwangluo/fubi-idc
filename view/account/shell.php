<?php
/**
 * 客户中心外壳。
 *
 * @var string $title
 * @var string $content
 * @var string $active
 * @var array|null $flash
 * @var array $user
 */
$menu  = $menu ?? account_menu();
$uid   = (int) $user['id'];
$name  = $user['display_name'] ? $user['display_name'] : ($user['email'] ?: (string) ($user['phone'] ?? ''));
$bal   = $balance ?? balance( $uid );
$initial = mb_strtoupper( mb_substr( $name, 0, 1 ) );
$unread  = $unread ?? notify_unread_count( $uid );
?>
<div class="ac-wrap">
	<aside class="ac-side">
		<div class="ac-user">
			<span class="ac-user__avatar"><?php echo e( $initial ); ?></span>
			<div class="ac-user__info">
				<b><?php echo e( $name ); ?></b>
				<small><?php echo e( $user['email'] ?: (string) ( $user['phone'] ?? '' ) ); ?></small>
			</div>
		</div>

		<div class="ac-balance">
			<div class="ac-balance__label">账户余额</div>
			<div class="ac-balance__row">
				<strong>&yen;<?php echo e( $bal ); ?></strong>
				<a href="<?php echo fubi_url( 'account/recharge' ); ?>">充值</a>
			</div>
		</div>

		<nav class="ac-nav" aria-label="用户中心">
			<?php foreach ( $menu as $group => $items ) : ?>
				<div class="ac-nav__label"><?php echo e( $group ); ?></div>
				<?php foreach ( $items as $item ) : ?>
					<a class="ac-nav__link<?php echo $active === $item['key'] ? ' is-active' : ''; ?>" href="<?php echo e( $item['url'] ); ?>"><?php echo e( $item['label'] ); ?><?php if ( 'notifications' === $item['key'] && $unread > 0 ) : ?><span class="ac-nav__badge"><?php echo (int) $unread; ?></span><?php endif; ?></a>
				<?php endforeach; ?>
			<?php endforeach; ?>
		</nav>

		<div class="ac-side__help">
			遇到问题?<a href="<?php echo fubi_url( 'account/tickets/new' ); ?>">提交工单</a>
		</div>
	</aside>

	<div class="ac-main">
		<div class="ac-head">
			<div>
				<div class="ac-head__crumb">
					<a href="<?php echo fubi_url( 'account' ); ?>">用户中心</a>
					<span>/</span>
					<span><?php echo e( $title ); ?></span>
				</div>
				<h1 class="ac-head__title"><?php echo e( $title ); ?></h1>
			</div>
			<select class="ac-mnav" data-account-nav aria-label="用户中心导航">
				<?php foreach ( $menu as $group => $items ) : ?>
					<optgroup label="<?php echo e( $group ); ?>">
						<?php foreach ( $items as $item ) : ?>
							<option value="<?php echo e( $item['url'] ); ?>"<?php echo $active === $item['key'] ? ' selected' : ''; ?>><?php echo e( $item['label'] ); ?></option>
						<?php endforeach; ?>
					</optgroup>
				<?php endforeach; ?>
			</select>
		</div>

		<?php if ( $flash ) : ?>
			<div class="ac-alert ac-alert--<?php echo e( $flash['type'] ); ?>" role="alert"><?php echo e( $flash['message'] ); ?></div>
		<?php endif; ?>

		<?php echo $content; ?>
	</div>
</div>

<script src="<?php echo asset_v( 'js/account.js' ); ?>"></script>
