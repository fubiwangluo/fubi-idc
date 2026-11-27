<?php
/**
 * 意愿核身 H5 结束落地页（手机端）。
 *
 * @var string $state success | failed
 * @var string $msg
 */
$ok      = 'success' === $state;
$pending = 'pending' === $state;
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<title><?php echo $pending ? '核身结果确认中' : ( $ok ? '核身完成' : '核身未通过' ); ?> · 伏笔IDC</title>
	<style>
		*{box-sizing:border-box}
		body{margin:0;padding:32px 18px;background:#F7F8FA;color:#1D2129;font:15px/1.6 -apple-system,BlinkMacSystemFont,"Segoe UI","PingFang SC","Microsoft YaHei",sans-serif}
		.wrap{max-width:420px;margin:0 auto}
		.brand{display:flex;align-items:center;gap:8px;margin-bottom:20px;font-size:14px;color:#4E5969}
		.brand i{width:8px;height:8px;border-radius:50%;background:#1D2129}
		.card{background:#fff;border:1px solid #E5E6EB;border-radius:10px;padding:26px 20px;text-align:center}
		.icon{width:52px;height:52px;margin:0 auto 14px}
		h1{margin:0 0 8px;font-size:18px;font-weight:600}
		p{margin:0;color:#86909C;font-size:13px;line-height:1.7}
	</style>
</head>
<body>
<div class="wrap">
	<div class="brand"><i></i>伏笔IDC</div>
	<div class="card">
		<?php if ( $pending ) : ?>
			<svg class="icon" viewBox="0 0 52 52" aria-hidden="true"><circle cx="26" cy="26" r="24" fill="none" stroke="#165DFF" stroke-width="2"/><path d="M26 15v12l8 5" fill="none" stroke="#165DFF" stroke-width="3" stroke-linecap="round"/></svg>
			<h1>正在确认核身结果</h1>
			<p>请稍候，本页会自动刷新；也可以直接回到电脑上查看。</p>
		<?php elseif ( $ok ) : ?>
			<svg class="icon" viewBox="0 0 52 52" aria-hidden="true"><circle cx="26" cy="26" r="24" fill="none" stroke="#00A870" stroke-width="2"/><path d="m15 27 7 7 15-16" fill="none" stroke="#00A870" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>
			<h1>意愿核身已完成</h1>
			<p>请回到电脑上的实名认证页面，页面会自动更新为已认证，本页可以关闭。</p>
		<?php else : ?>
			<svg class="icon" viewBox="0 0 52 52" aria-hidden="true"><circle cx="26" cy="26" r="24" fill="none" stroke="#CB2634" stroke-width="2"/><path d="m19 19 14 14m0-14-14 14" fill="none" stroke="#CB2634" stroke-width="3" stroke-linecap="round"/></svg>
			<h1>核身未通过</h1>
			<p><?php echo e( '' !== $msg ? $msg : '请回到电脑上重新发起核身。' ); ?></p>
		<?php endif; ?>
	</div>
</div>
<?php if ( $pending ) : ?>
<script>setTimeout(function () { location.reload(); }, 3000);</script>
<?php endif; ?>
</body>
</html>
