<?php
/**
 * 新版首页：产品目录优先。
 *
 * 视觉语言与后台/用户中心一致：浅灰背景、白色卡片、细边框、主题蓝，
 * 顶部导航按钮使用实名认证服务商标签的样式。
 */
$copyright = trim( (string) $copyright );
if ( '' === $copyright ) {
	$copyright = '© ' . date( 'Y' ) . ' ' . $brand . ' 版权所有';
}
$qrUrl = static function ( string $path ) : string {
	return preg_match( '#^https?://#i', $path ) ? $path : link_url( $path );
};

$groupList   = array_values( array_filter( $product_groups, static fn ( $g ) => ! empty( $g['products'] ) ) );
$activeGroup = $groupList[0]['key'] ?? '';
$userName    = $user ? (string) ( $user['display_name'] ?: ( $user['email'] ?: ( $user['phone'] ?? '' ) ) ) : '';

/**
 * 卡片直接购买所需的默认参数。
 */
$buyPayload = static function ( array $p ) : array {
	$purchase = json_decode( (string) ( $p['purchase_options'] ?? '' ), true );
	$cycle    = (string) ( $p['upstream_cycle'] ?? 'monthly' );
	$config   = array();
	$custom   = array();
	if ( is_array( $purchase ) ) {
		if ( ! empty( $purchase['cycles'] ) && is_array( $purchase['cycles'] ) ) {
			$cycle = (string) ( $purchase['cycles'][0]['billingcycle'] ?? $cycle );
		}
		foreach ( (array) ( $purchase['options'] ?? array() ) as $opt ) {
			if ( ! is_array( $opt ) || ! isset( $opt['id'] ) ) {
				continue;
			}
			$id = (string) $opt['id'];
			if ( 'quantity' === ( $opt['kind'] ?? '' ) ) {
				$config[ $id ] = (string) ( $opt['default'] ?? $opt['min'] ?? '1' );
			} elseif ( ! empty( $opt['subs'] ) ) {
				$config[ $id ] = (string) ( $opt['default'] ?? $opt['subs'][0]['id'] ?? '' );
			}
		}
		foreach ( (array) ( $purchase['custom_fields'] ?? array() ) as $field ) {
			if ( ! is_array( $field ) ) {
				continue;
			}
			$name = trim( (string) ( $field['field_name'] ?? ( $field['name'] ?? '' ) ) );
			if ( '' === $name ) {
				continue;
			}
			$type = strtolower( (string) ( $field['field_type'] ?? ( $field['type'] ?? 'text' ) ) );
			if ( in_array( $type, array( 'dropdown', 'select' ), true ) ) {
				$opts = preg_split( '/[\r\n,，]+/u', (string) ( $field['field_option'] ?? '' ) ) ?: array();
				$opts = array_values( array_filter( array_map( 'trim', $opts ) ) );
				if ( $opts ) {
					$custom[ $name ] = $opts[0];
				}
			}
		}
	}
	$host     = '';
	$password = '';
	if ( is_array( $purchase ) ) {
		if ( '1' === (string) ( $purchase['host']['show'] ?? '0' ) ) {
			$host = 'fubi' . bin2hex( random_bytes( 4 ) );
		}
		if ( ! empty( $purchase['password'] ) ) {
			$password = bin2hex( random_bytes( 6 ) ) . 'Aa1';
		}
	}
	return array(
		'product_id'     => (int) $p['id'],
		'cycle'          => $cycle,
		'qty'            => 1,
		'config_options' => $config,
		'custom_fields'  => $custom,
		'host'           => $host,
		'password'       => $password,
	);
};
?>
<!doctype html>
<html lang="zh-CN">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="csrf-token" content="<?php echo e( csrf_token() ); ?>">
	<title><?php echo e( $brand ); ?> - 页面不存在</title>
	<meta name="robots" content="noindex,nofollow">
	<link rel="icon" href="<?php echo fubi_url( 'favicon.ico' ); ?>">
	<link rel="stylesheet" href="<?php echo asset_v( 'vendor/bootstrap/5.3.3/bootstrap.min.css' ); ?>">
	<link rel="stylesheet" href="<?php echo asset_v( 'vendor/bootstrap-icons/bootstrap-icons.min.css' ); ?>">
	<?php include __DIR__ . '/partials/site-style.php'; ?>
</head>
<body>

<?php include __DIR__ . '/partials/site-nav.php'; ?>

<main class="container py-5" style="flex:1 0 auto">
	<?php if ( '' !== trim( (string) ( $custom_html ?? '' ) ) ) : ?>
		<div class="c-card reveal p-4 p-lg-5"><?php echo $custom_html; ?></div>
	<?php else : ?>
		<div class="c-card reveal text-center p-5" style="max-width:720px;margin:0 auto">
			<div class="stat-icon mx-auto mb-3" style="width:56px;height:56px;font-size:26px"><i class="bi bi-compass"></i></div>
			<h1 class="display-5 fw-bold mb-2">404</h1>
			<p class="text-muted mb-4">页面不存在，可能已被移动或删除。</p>
			<a class="btn btn-primary px-4" href="<?php echo fubi_url(); ?>">返回首页 <i class="bi bi-arrow-right ms-1"></i></a>
		</div>
	<?php endif; ?>
</main>

<?php include __DIR__ . '/partials/site-footer.php'; ?>

<script src="<?php echo asset_v( 'vendor/bootstrap/5.3.3/bootstrap.bundle.min.js' ); ?>"></script>
<script>
(function () {
	var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var tabs = document.querySelectorAll('[data-group-tab]');
	var panes = document.querySelectorAll('[data-group-pane]');

	function animateRows(pane) {
		if (!window.gsap || reduceMotion || !pane) { return; }
		var rows = pane.querySelectorAll('tbody tr');
		if (!rows.length) { return; }
		gsap.fromTo(rows, { opacity: 0, y: 8 }, { opacity: 1, y: 0, duration: .35, stagger: .04, ease: 'power2.out' });
	}

	function show(key) {
		Array.prototype.forEach.call(tabs, function (tab) {
			tab.classList.toggle('active', tab.getAttribute('data-group-tab') === key);
		});
		Array.prototype.forEach.call(panes, function (pane) {
			var on = pane.getAttribute('data-group-pane') === key;
			pane.hidden = !on;
			if (on) { animateRows(pane); }
		});
	}
	Array.prototype.forEach.call(tabs, function (tab) {
		tab.addEventListener('click', function () { show(tab.getAttribute('data-group-tab')); });
	});
	var active = document.querySelector('[data-group-tab].active');
	if (active) { show(active.getAttribute('data-group-tab')); }

	var csrfMeta = document.querySelector('meta[name="csrf-token"]');
	var csrf = csrfMeta ? csrfMeta.getAttribute('content') : '';
	Array.prototype.forEach.call(document.querySelectorAll('[data-buy]'), function (btn) {
		btn.addEventListener('click', function () {
			if (btn.disabled) { return; }
			var payload;
			try { payload = JSON.parse(btn.getAttribute('data-buy')); } catch (e) { return; }
			var original = btn.innerHTML;
			btn.disabled = true;
			btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>处理中';
			fetch('<?php echo fubi_url( 'api/cart/add' ); ?>', {
				method: 'POST',
				credentials: 'same-origin',
				headers: {
					'Content-Type': 'application/json',
					'Accept': 'application/json',
					'X-CSRF-Token': csrf,
					'X-Requested-With': 'XMLHttpRequest'
				},
				body: JSON.stringify(payload)
			}).then(function (r) {
				return r.json().then(function (j) { return { ok: r.ok, data: j }; });
			}).then(function (res) {
				if (!res.ok) {
					throw new Error((res.data && res.data.message) || '加入购物车失败');
				}
				window.location.href = '<?php echo fubi_url( 'cart' ); ?>';
			}).catch(function (err) {
				btn.disabled = false;
				btn.innerHTML = original;
				alert(err.message || '加入购物车失败');
			});
		});
	});

	if (!window.gsap || !window.ScrollTrigger || reduceMotion) {
		return;
	}

	gsap.registerPlugin(ScrollTrigger);

	gsap.fromTo('.site-nav', { y: -14, opacity: 0 }, { y: 0, opacity: 1, duration: .5, ease: 'power2.out' });

	gsap.set('.reveal', { y: 24, opacity: 0 });
	ScrollTrigger.batch('.reveal', {
		start: 'top 88%',
		once: true,
		onEnter: function (batch) {
			gsap.fromTo(batch, { y: 24, opacity: 0 }, { y: 0, opacity: 1, duration: .6, stagger: .08, ease: 'power3.out' });
		}
	});

	ScrollTrigger.refresh();
})();
</script>
</body>
</html>
