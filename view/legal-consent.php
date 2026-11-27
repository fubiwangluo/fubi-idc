<?php
/**
 * 登录后补充同意服务协议 / 隐私政策。
 *
 * @var array  $terms
 * @var array  $privacy
 * @var string $next
 * @var string $error
 */
?>
<div class="legal-page">
	<div class="container py-4 py-lg-5">
		<div class="legal-consent">
			<div class="legal-consent__head">
				<div class="legal-page__eyebrow">账号使用确认</div>
				<h1>确认服务协议与隐私政策</h1>
				<p>为了继续使用账号和服务，请阅读并确认以下条款。</p>
			</div>

			<?php if ( ! empty( $error ) ) : ?>
				<div class="alert alert-danger py-2 small" role="alert"><?php echo e( $error ); ?></div>
			<?php endif; ?>

			<div class="legal-consent__docs">
				<a href="<?php echo fubi_url( 'terms' ); ?>" target="_blank" rel="noopener">
					<i class="bi bi-file-earmark-text"></i>
					<span>
						<strong><?php echo e( $terms['title'] ); ?></strong>
						<small>版本 <?php echo e( $terms['version'] ); ?></small>
					</span>
					<i class="bi bi-box-arrow-up-right"></i>
				</a>
				<a href="<?php echo fubi_url( 'privacy' ); ?>" target="_blank" rel="noopener">
					<i class="bi bi-shield-check"></i>
					<span>
						<strong><?php echo e( $privacy['title'] ); ?></strong>
						<small>版本 <?php echo e( $privacy['version'] ); ?></small>
					</span>
					<i class="bi bi-box-arrow-up-right"></i>
				</a>
			</div>

			<form method="post" action="<?php echo fubi_url( 'legal/consent' ); ?>">
				<input type="hidden" name="_csrf" value="<?php echo e( csrf_token() ); ?>">
				<input type="hidden" name="next" value="<?php echo e( '/' . $next ); ?>">
				<label class="legal-consent__check">
					<input type="checkbox" name="agree" value="1" required>
					<span>我已阅读并同意《<?php echo e( $terms['title'] ); ?>》和《<?php echo e( $privacy['title'] ); ?>》，并了解相关服务、退款、数据与隐私规则。</span>
				</label>
				<button class="btn btn-primary w-100" type="submit">同意并继续</button>
			</form>
			<p class="legal-consent__hint">不同意将无法继续使用账号相关功能；你可以 <a href="<?php echo fubi_url( 'logout' ); ?>">退出登录</a> 或联系客服。</p>
		</div>
	</div>
</div>
