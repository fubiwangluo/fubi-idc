<?php
/**
 * 手机端授权完成提示。
 *
 * @var bool   $ok
 * @var string $message
 */
?>
<main class="container py-5">
	<div class="c-card p-5 mx-auto text-center" style="max-width:420px">
		<?php if ( ! empty( $ok ) ) : ?>
			<i class="bi bi-check-circle-fill text-success" style="font-size:48px"></i>
			<h1 class="h5 fw-bold mt-3">授权成功</h1>
			<p class="text-muted small mb-0">请回到电脑浏览器继续，页面会自动完成登录。</p>
		<?php else : ?>
			<i class="bi bi-x-circle-fill text-danger" style="font-size:48px"></i>
			<h1 class="h5 fw-bold mt-3">授权失败</h1>
			<p class="text-muted small mb-0"><?php echo e( (string) $message ); ?></p>
		<?php endif; ?>
	</div>
</main>
