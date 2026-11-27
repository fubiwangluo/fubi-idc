<?php
/**
 * 个人信息。
 *
 * @var array  $user
 * @var string $error
 * @var string $balance
 */
?>
<div class="ac-grid-2">
	<div class="ac-card">
		<div class="ac-card__head"><h2 class="ac-card__title">账号信息</h2></div>
		<div class="ac-kv">
			<div class="ac-kv__row"><span>邮箱</span><span><?php echo e( $user['email'] ); ?></span></div>
			<div class="ac-kv__row"><span>显示名称</span><span><?php echo e( $user['display_name'] ); ?></span></div>
			<div class="ac-kv__row"><span>账户余额</span><span>&yen;<?php echo e( $balance ); ?></span></div>
			<div class="ac-kv__row"><span>注册时间</span><span><?php echo e( $user['created_at'] ); ?></span></div>
			<div class="ac-kv__row"><span>实名状态</span><span><a href="<?php echo fubi_url( 'account/realname' ); ?>">查看</a></span></div>
		</div>
	</div>

	<div class="ac-card">
		<div class="ac-card__head"><h2 class="ac-card__title">修改资料</h2></div>
		<?php if ( ! empty( $error ) ) : ?><div class="ac-alert ac-alert--danger"><?php echo e( $error ); ?></div><?php endif; ?>
		<form class="ac-form" method="post" action="<?php echo fubi_url( 'account/profile' ); ?>">
			<input type="hidden" name="_csrf" value="<?php echo e( csrf_token() ); ?>">
			<div class="ac-field">
				<label for="display_name">显示名称</label>
				<input class="ac-input" id="display_name" name="display_name" type="text" maxlength="60" value="<?php echo e( $user['display_name'] ); ?>" required>
				<div class="ac-help">登录邮箱暂不支持前台修改；如需变更请联系客服。</div>
			</div>
			<button class="ac-btn ac-btn--primary" type="submit">保存资料</button>
		</form>
	</div>
</div>
