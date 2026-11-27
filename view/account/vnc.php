<?php
/**
 * 本地 noVNC 客户端（独立页面，iframe 加载）。
 *
 * @var string $ws
 * @var string $pass
 * @var string $name
 */
$rfbUrl = rtrim( base_url(), '/' ) . '/assets/vendor/novnc/core/rfb.js';
?><!DOCTYPE html>
<html lang="zh-CN">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>VNC - <?php echo e( $name ); ?></title>
	<style>
		html, body { height: 100%; margin: 0; background: #1b1b1b; }
		body { display: flex; flex-direction: column; font-family: -apple-system, "Segoe UI", "Microsoft YaHei", sans-serif; }
		#bar {
			display: flex;
			align-items: center;
			gap: 12px;
			height: 34px;
			padding: 0 12px;
			background: #2a2a2a;
			color: #d6d6d6;
			font-size: 12px;
		}
		#bar b { color: #fff; font-weight: 600; }
		#status { flex: 1; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
		#bar button {
			height: 24px;
			padding: 0 10px;
			border: 1px solid #444;
			border-radius: 4px;
			background: #333;
			color: #ddd;
			font-family: inherit;
			font-size: 12px;
			cursor: pointer;
		}
		#bar button:hover { background: #3d3d3d; color: #fff; }
		#screen { flex: 1; min-height: 0; background: #000; }
		#screen canvas { display: block; }
	</style>
</head>
<body>
<div id="bar">
	<b><?php echo e( $name ); ?></b>
	<span id="status">正在连接…</span>
	<button type="button" id="cad">Ctrl+Alt+Del</button>
	<button type="button" id="full">全屏</button>
</div>
<div id="screen"></div>
<script type="module">
	const statusEl = document.getElementById('status');
	const screenEl = document.getElementById('screen');
	const ws = <?php echo json_encode( $ws, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
	const password = <?php echo json_encode( $pass, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
	const rfbUrl = <?php echo json_encode( $rfbUrl ); ?>;
	let rfb = null;

	function setStatus(text) { statusEl.textContent = text; }

	window.addEventListener('error', (e) => setStatus('脚本错误：' + (e.message || '未知')));
	window.addEventListener('unhandledrejection', (e) => setStatus('加载失败：' + (e.reason && e.reason.message ? e.reason.message : e.reason)));

	let RFB = null;
	try {
		const mod = await import(rfbUrl);
		RFB = mod.default;
	} catch (err) {
		setStatus('加载 VNC 组件失败：' + err.message);
	}

	if (RFB) {
		try {
			rfb = new RFB(screenEl, ws, { credentials: { password: password } });
			rfb.scaleViewport = true;
			rfb.resizeSession = false;
			rfb.clipViewport = false;
			rfb.addEventListener('connect', () => {
				clearTimeout(timer);
				setStatus('已连接');
			});
			rfb.addEventListener('disconnect', (e) => {
				clearTimeout(timer);
				setStatus(e.detail.clean ? '连接已关闭' : '连接中断，请刷新重试');
			});
			rfb.addEventListener('credentialsrequired', () => {
				const input = window.prompt('VNC 密码');
				if (input) { rfb.sendCredentials({ password: input }); }
			});
			rfb.addEventListener('securityfailure', (e) => setStatus('认证失败：' + (e.detail.reason || '密码错误')));

			var timer = setTimeout(() => {
				if (rfb && statusEl.textContent === '正在连接…') {
					setStatus('连接超时：无法连到 VNC 服务，请检查网络或稍后重试');
				}
			}, 25000);
		} catch (err) {
			setStatus('初始化失败：' + err.message);
		}
	}

	document.getElementById('cad').addEventListener('click', () => { if (rfb) { rfb.sendCtrlAltDel(); } });
	document.getElementById('full').addEventListener('click', () => {
		if (document.fullscreenElement) { document.exitFullscreen(); }
		else { document.documentElement.requestFullscreen().catch(() => {}); }
	});
</script>
</body>
</html>
