<?php
/**
 * 登录 / 注册 / 重置密码独立页面。
 *
 * 无头部导航，居中卡片；登录与注册在卡片顶部用分段按钮切换。
 *
 * @var string $title
 * @var string $content
 * @var string $register_content
 * @var string $mode
 */
$brand  = $brand ?? setting( 'brand_name', cfg( 'site.name' ) );
$slogan = $slogan ?? setting( 'brand_slogan', cfg( 'site.slogan' ) );
$logo   = $logo ?? setting( 'logo', '' );
$page   = ( isset( $title ) && '' !== $title ) ? $title : '登录';

$mode           = isset( $mode ) && in_array( $mode, array( 'login', 'register', 'single' ), true ) ? $mode : 'login';
$registerContent = isset( $register_content ) ? (string) $register_content : '';
$dual           = '' !== $registerContent && 'single' !== $mode;
$is_reg         = 'register' === $mode;
$authTheme      = setting( 'auth_theme', 'farm' );
$isBrand        = 'brand' === $authTheme;
?><!doctype html>
<html lang="zh-CN">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?php echo e( $page . ' - ' . $brand ); ?></title>
	<meta name="description" content="<?php echo e( setting( 'brand_slogan', cfg( 'site.slogan' ) ) ); ?>">
	<meta name="theme-color" content="#F2F6FF">
	<meta name="csrf-token" content="<?php echo e( csrf_token() ); ?>">
	<meta name="api-base" content="<?php echo e( fubi_url( 'api' ) ); ?>">
	<link rel="icon" href="<?php echo fubi_url( 'favicon.ico' ); ?>">
	<link rel="stylesheet" href="<?php echo asset_v( 'css/site-v2.css' ); ?>">
	<link rel="stylesheet" href="<?php echo asset_v( $isBrand ? 'css/auth-brand.css' : 'css/auth-v2.css' ); ?>">
</head>
<body class="auth-page auth-page--v2 <?php echo $isBrand ? 'auth-theme-brand' : 'auth-theme-farm'; ?>" data-auth-initial="<?php echo e( $initial_tab ?? 'email' ); ?>" data-auth-mode="<?php echo e( $mode ); ?>"
	data-mode-url-login="<?php echo e( fubi_url( 'login' ) ); ?>" data-mode-url-register="<?php echo e( fubi_url( 'register' ) ); ?>">

<?php if ( ! $isBrand ) : ?>
<div class="auth-bg" aria-hidden="true">
	<span class="auth-bg__sun"></span>
	<span class="auth-bg__cloud auth-bg__cloud--a"></span>
	<span class="auth-bg__cloud auth-bg__cloud--b"></span>
	<span class="auth-bg__cloud auth-bg__cloud--c"></span>
	<span class="auth-bg__hill auth-bg__hill--back"></span>
	<span class="auth-bg__hill auth-bg__hill--front"></span>

	<span class="farm-deco farm-deco--windmill" aria-hidden="true">
		<svg viewBox="0 0 100 100">
			<path d="M42 94 L46 40 H54 L58 94 Z" fill="#FFF8E8" stroke="#E6D6B4" stroke-width="2"/>
			<path d="M43 40 L50 27 L57 40 Z" fill="#F2836F"/>
			<g class="farm-blades" stroke="#9FB6C9" stroke-width="5" stroke-linecap="round">
				<path d="M50 44 V18"/>
				<path d="M50 44 L72 32"/>
				<path d="M50 44 L72 56"/>
				<path d="M50 44 L28 56"/>
				<path d="M50 44 L28 32"/>
			</g>
			<circle cx="50" cy="44" r="5" fill="#F2C14E"/>
			<rect x="46" y="68" width="8" height="14" rx="2" fill="#B97745"/>
		</svg>
	</span>

	<span class="farm-deco farm-deco--sunflower" aria-hidden="true">
		<svg viewBox="0 0 100 100">
			<path d="M50 52 V94" stroke="#4FAE45" stroke-width="4" stroke-linecap="round"/>
			<path d="M50 72 q-16 -2 -20 -14" stroke="#4FAE45" stroke-width="4" fill="none" stroke-linecap="round"/>
			<path d="M50 80 q16 -2 20 -14" stroke="#4FAE45" stroke-width="4" fill="none" stroke-linecap="round"/>
			<g fill="#FFD45E">
				<ellipse cx="50" cy="22" rx="7" ry="13"/>
				<ellipse cx="50" cy="78" rx="7" ry="13"/>
				<ellipse cx="22" cy="50" rx="13" ry="7"/>
				<ellipse cx="78" cy="50" rx="13" ry="7"/>
				<ellipse cx="30" cy="30" rx="7" ry="12" transform="rotate(-45 30 30)"/>
				<ellipse cx="70" cy="30" rx="7" ry="12" transform="rotate(45 70 30)"/>
				<ellipse cx="30" cy="70" rx="7" ry="12" transform="rotate(45 30 70)"/>
				<ellipse cx="70" cy="70" rx="7" ry="12" transform="rotate(-45 70 70)"/>
			</g>
			<circle cx="50" cy="50" r="13" fill="#B97745"/>
			<circle cx="46" cy="46" r="2" fill="#8A562E"/>
			<circle cx="54" cy="48" r="2" fill="#8A562E"/>
			<circle cx="50" cy="55" r="2" fill="#8A562E"/>
		</svg>
	</span>

	<span class="farm-deco farm-deco--sheep" aria-hidden="true">
		<svg viewBox="0 0 100 100">
			<g fill="#FFFFFF">
				<circle cx="38" cy="52" r="15"/>
				<circle cx="54" cy="45" r="14"/>
				<circle cx="68" cy="54" r="13"/>
				<circle cx="50" cy="61" r="14"/>
				<circle cx="63" cy="64" r="11"/>
			</g>
			<circle cx="78" cy="45" r="9" fill="#5B5B5B"/>
			<path d="M84 40 q7 3 4 9" stroke="#5B5B5B" stroke-width="3" fill="none" stroke-linecap="round"/>
			<rect x="40" y="70" width="4" height="14" rx="2" fill="#5B5B5B"/>
			<rect x="58" y="70" width="4" height="14" rx="2" fill="#5B5B5B"/>
			<circle cx="76" cy="43" r="1.6" fill="#FFF"/>
		</svg>
	</span>

	<span class="farm-deco farm-deco--barn" aria-hidden="true">
		<svg viewBox="0 0 100 100">
			<rect x="20" y="46" width="60" height="42" rx="2" fill="#E86A5A"/>
			<path d="M13 48 L50 22 L87 48 Z" fill="#C94F42"/>
			<rect x="43" y="62" width="16" height="26" fill="#FFF4E2"/>
			<path d="M43 62 L59 88 M59 62 L43 88" stroke="#E86A5A" stroke-width="2"/>
			<rect x="28" y="54" width="11" height="11" rx="1.5" fill="#BFE9FF"/>
			<rect x="62" y="54" width="11" height="11" rx="1.5" fill="#BFE9FF"/>
			<rect x="46" y="30" width="8" height="10" rx="1.5" fill="#FFF4E2"/>
		</svg>
	</span>

	<span class="farm-deco farm-deco--tractor" aria-hidden="true">
		<svg viewBox="0 0 100 100">
			<rect x="28" y="46" width="44" height="20" rx="5" fill="#5FBF4A"/>
			<rect x="48" y="33" width="22" height="17" rx="4" fill="#8FD96A"/>
			<rect x="52" y="36" width="14" height="10" rx="2" fill="#BFE9FF"/>
			<rect x="26" y="58" width="8" height="11" rx="2" fill="#F2C14E"/>
			<circle cx="70" cy="72" r="15" fill="#3E4A52"/>
			<circle cx="70" cy="72" r="7" fill="#B9C4CC"/>
			<circle cx="38" cy="76" r="10" fill="#3E4A52"/>
			<circle cx="38" cy="76" r="4.5" fill="#B9C4CC"/>
			<rect x="44" y="42" width="10" height="6" rx="2" fill="#3E4A52"/>
		</svg>
	</span>

	<span class="farm-deco farm-deco--hay" aria-hidden="true">
		<svg viewBox="0 0 100 100">
			<g transform="rotate(-8 50 58)">
				<rect x="18" y="40" width="64" height="38" rx="19" fill="#F2C14E"/>
				<path d="M34 42 q9 16 0 34 M50 42 q9 16 0 34 M66 42 q9 16 0 34" stroke="#D9A83A" stroke-width="2.5" fill="none" stroke-linecap="round"/>
			</g>
		</svg>
	</span>

	<span class="farm-deco farm-deco--duck" aria-hidden="true">
		<svg viewBox="0 0 100 100">
			<ellipse cx="52" cy="64" rx="24" ry="15" fill="#FFFFFF"/>
			<circle cx="32" cy="50" r="11" fill="#FFFFFF"/>
			<path d="M21 50 l-9 4 9 4 Z" fill="#F5A623"/>
			<circle cx="31" cy="47" r="1.7" fill="#333333"/>
			<path d="M64 58 q12 -8 18 2" stroke="#E5E6EB" stroke-width="3" fill="none" stroke-linecap="round"/>
			<rect x="44" y="76" width="4" height="8" rx="2" fill="#F5A623"/>
			<rect x="58" y="76" width="4" height="8" rx="2" fill="#F5A623"/>
		</svg>
	</span>

	<span class="farm-deco farm-deco--chicken" aria-hidden="true">
		<svg viewBox="0 0 100 100">
			<ellipse cx="52" cy="62" rx="21" ry="16" fill="#FFFFFF"/>
			<circle cx="34" cy="45" r="10" fill="#FFFFFF"/>
			<path d="M30 35 q2 -7 5 0 q2 -7 5 0" fill="#F26D6D"/>
			<path d="M24 45 l-8 4 8 4 Z" fill="#F5A623"/>
			<circle cx="33" cy="43" r="1.7" fill="#333333"/>
			<path d="M70 54 q9 -7 13 1" stroke="#E5E6EB" stroke-width="3" fill="none" stroke-linecap="round"/>
			<rect x="46" y="76" width="4" height="8" rx="2" fill="#F5A623"/>
			<rect x="58" y="76" width="4" height="8" rx="2" fill="#F5A623"/>
		</svg>
	</span>

	<span class="farm-deco farm-deco--butterfly farm-deco--butterfly-a" aria-hidden="true">
		<svg viewBox="0 0 100 100">
			<g fill="#8FD3F4">
				<ellipse cx="38" cy="42" rx="13" ry="17" transform="rotate(-20 38 42)"/>
				<ellipse cx="62" cy="42" rx="13" ry="17" transform="rotate(20 62 42)"/>
				<ellipse cx="41" cy="66" rx="10" ry="13" transform="rotate(-15 41 66)"/>
				<ellipse cx="59" cy="66" rx="10" ry="13" transform="rotate(15 59 66)"/>
			</g>
			<rect x="48" y="38" width="4" height="32" rx="2" fill="#5B5B5B"/>
		</svg>
	</span>

	<span class="farm-deco farm-deco--butterfly farm-deco--butterfly-b" aria-hidden="true">
		<svg viewBox="0 0 100 100">
			<g fill="#FFB3C7">
				<ellipse cx="38" cy="42" rx="13" ry="17" transform="rotate(-20 38 42)"/>
				<ellipse cx="62" cy="42" rx="13" ry="17" transform="rotate(20 62 42)"/>
				<ellipse cx="41" cy="66" rx="10" ry="13" transform="rotate(-15 41 66)"/>
				<ellipse cx="59" cy="66" rx="10" ry="13" transform="rotate(15 59 66)"/>
			</g>
			<rect x="48" y="38" width="4" height="32" rx="2" fill="#5B5B5B"/>
		</svg>
	</span>
</div>
<?php else : ?>
<div class="auth-bg" aria-hidden="true">
	<span class="auth-bg__blob auth-bg__blob--a"></span>
	<span class="auth-bg__blob auth-bg__blob--b"></span>
	<span class="auth-bg__grid"></span>
</div>
<?php endif; ?>

<main class="auth-stage">
	<section class="auth-card">
		<?php if ( ! $isBrand ) : ?>
		<aside class="auth-visual">
			<svg class="auth-visual__scene" viewBox="0 0 400 640" preserveAspectRatio="xMidYMax slice" aria-hidden="true" focusable="false">
				<defs>
					<linearGradient id="farmSky" x1="0" y1="0" x2="0" y2="1">
						<stop offset="0%" stop-color="#A8E3FF"/>
						<stop offset="55%" stop-color="#DFF6FF"/>
						<stop offset="100%" stop-color="#F4FFF0"/>
					</linearGradient>
					<linearGradient id="farmHillBack" x1="0" y1="0" x2="0" y2="1">
						<stop offset="0%" stop-color="#D9F6C8"/>
						<stop offset="100%" stop-color="#C3EFAA"/>
					</linearGradient>
					<linearGradient id="farmHillMid" x1="0" y1="0" x2="0" y2="1">
						<stop offset="0%" stop-color="#B9EC9E"/>
						<stop offset="100%" stop-color="#9FE07F"/>
					</linearGradient>
					<linearGradient id="farmHillFront" x1="0" y1="0" x2="0" y2="1">
						<stop offset="0%" stop-color="#94DF76"/>
						<stop offset="100%" stop-color="#74CE5C"/>
					</linearGradient>
					<radialGradient id="farmSunGlow">
						<stop offset="0%" stop-color="#FFE27A" stop-opacity=".85"/>
						<stop offset="100%" stop-color="#FFE27A" stop-opacity="0"/>
					</radialGradient>
				</defs>

				<rect width="400" height="640" fill="url(#farmSky)"/>

				<circle cx="322" cy="86" r="66" fill="url(#farmSunGlow)"/>
				<circle cx="322" cy="86" r="30" fill="#FFDE6B"/>
				<circle cx="322" cy="86" r="23" fill="#FFE99B"/>

				<g fill="#FFFFFF" opacity=".92">
					<ellipse cx="72" cy="120" rx="34" ry="18"/>
					<ellipse cx="100" cy="110" rx="26" ry="16"/>
					<ellipse cx="44" cy="112" rx="20" ry="13"/>
					<g opacity=".8">
						<ellipse cx="210" cy="82" rx="26" ry="13"/>
						<ellipse cx="232" cy="75" rx="18" ry="11"/>
						<ellipse cx="190" cy="76" rx="14" ry="9"/>
					</g>
					<g opacity=".75">
						<ellipse cx="286" cy="180" rx="30" ry="14"/>
						<ellipse cx="310" cy="172" rx="20" ry="11"/>
					</g>
				</g>

				<g stroke="#5C8FA8" stroke-width="2" fill="none" stroke-linecap="round" opacity=".55">
					<path d="M96 178c4-5 8-5 12 0 4-5 8-5 12 0"/>
					<path d="M140 200c3-4 6-4 9 0 3-4 6-4 9 0"/>
				</g>

				<path d="M0 430 C60 396 120 412 180 400 C245 387 320 372 400 406 L400 640 L0 640 Z" fill="url(#farmHillBack)"/>
				<path d="M0 476 C80 440 150 466 220 450 C290 434 350 452 400 444 L400 640 L0 640 Z" fill="url(#farmHillMid)"/>
				<path d="M0 552 C90 514 170 542 250 524 C320 508 366 528 400 520 L400 640 L0 640 Z" fill="url(#farmHillFront)"/>

				<path d="M196 640 C206 604 236 584 228 556 C222 534 196 522 204 500" stroke="#F7E9CB" stroke-width="26" fill="none" stroke-linecap="round" opacity=".9"/>

				<ellipse cx="316" cy="596" rx="66" ry="20" fill="#9ADCF7"/>
				<ellipse cx="316" cy="592" rx="52" ry="13" fill="#C6F0FF" opacity=".8"/>

				<g>
					<rect x="286" y="470" width="64" height="46" rx="4" fill="#FFF9EC"/>
					<path d="M278 474 L318 444 L358 474 Z" fill="#F2836F"/>
					<rect x="310" y="488" width="16" height="28" rx="2" fill="#C98A55"/>
					<rect x="294" y="484" width="12" height="12" rx="2" fill="#A8E0F8"/>
					<rect x="332" y="484" width="12" height="12" rx="2" fill="#A8E0F8"/>
					<rect x="340" y="454" width="8" height="16" rx="2" fill="#E7B98F"/>
				</g>

				<g>
					<rect x="63" y="516" width="7" height="26" rx="3" fill="#B07A45"/>
					<circle cx="66" cy="506" r="21" fill="#63CB55"/>
					<circle cx="52" cy="512" r="14" fill="#7BD96A"/>
					<circle cx="80" cy="512" r="13" fill="#55BE49"/>
				</g>
				<g>
					<rect x="352" y="536" width="6" height="20" rx="3" fill="#B07A45"/>
					<circle cx="355" cy="528" r="16" fill="#6FD05C"/>
					<circle cx="366" cy="534" r="11" fill="#57C049"/>
				</g>

				<g stroke="#FFF6DD" stroke-width="6" stroke-linecap="round">
					<path d="M18 560 L18 596"/>
					<path d="M44 556 L44 592"/>
					<path d="M70 560 L70 596"/>
					<path d="M12 574 L78 566"/>
					<path d="M12 588 L78 580"/>
				</g>

				<g>
					<circle cx="120" cy="596" r="4" fill="#FF9DB4"/>
					<circle cx="134" cy="606" r="3" fill="#FFD86B"/>
					<circle cx="108" cy="610" r="3" fill="#FFFFFF"/>
					<circle cx="258" cy="600" r="3.5" fill="#FFB3C7"/>
					<circle cx="270" cy="612" r="3" fill="#FFE07A"/>
					<circle cx="246" cy="614" r="2.5" fill="#FFFFFF"/>
				</g>

				<g stroke="#4FAE45" stroke-width="2.4" stroke-linecap="round" opacity=".7">
					<path d="M96 566c0-8 4-12 4-16"/>
					<path d="M102 566c2-6 5-9 7-12"/>
					<path d="M148 584c0-7 3-10 4-13"/>
					<path d="M154 584c2-5 4-8 6-10"/>
				</g>
			</svg>

			<a class="auth-logo-chip" href="<?php echo fubi_url(); ?>" aria-label="<?php echo e( $brand ); ?>">
				<?php if ( '' !== trim( (string) $logo ) ) : ?>
					<img src="<?php echo e( link_url( $logo ) ); ?>" alt="<?php echo e( $brand ); ?>">
				<?php else : ?>
					<span class="auth-logo-chip__mark"><?php echo e( mb_substr( $brand, 0, 1 ) ); ?></span>
					<span class="auth-logo-chip__text"><?php echo e( $brand ); ?></span>
				<?php endif; ?>
			</a>

			<div class="auth-visual__body">
				<p class="auth-visual__eyebrow"><?php echo e( $slogan ); ?></p>
				<h2 class="auth-visual__headline">专业云计算<br>一站式上云新体验</h2>
				<ul class="auth-visual__list">
					<li>
						<svg viewBox="0 0 16 16" width="14" height="14" aria-hidden="true"><path d="M3 8.4 6.2 11.6 13 4.8" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
						云服务器 / 虚拟主机 / 独立服务器，按需开通
					</li>
					<li>
						<svg viewBox="0 0 16 16" width="14" height="14" aria-hidden="true"><path d="M3 8.4 6.2 11.6 13 4.8" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
						余额支付，账单与续费一目了然
					</li>
					<li>
						<svg viewBox="0 0 16 16" width="14" height="14" aria-hidden="true"><path d="M3 8.4 6.2 11.6 13 4.8" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
						7×24 小时技术支持，服务有保障
					</li>
				</ul>
			</div>

			<div class="auth-visual__foot">
				<span class="auth-visual__badge"><i aria-hidden="true"></i>安全加密 · 稳定可靠</span>
			</div>
		</aside>
		<?php else : ?>
		<aside class="auth-visual">
			<div class="auth-visual__deco" aria-hidden="true">
				<span class="auth-visual__orb auth-visual__orb--a"></span>
				<span class="auth-visual__orb auth-visual__orb--b"></span>
				<span class="auth-visual__grid"></span>
			</div>

			<a class="auth-logo-chip" href="<?php echo fubi_url(); ?>" aria-label="<?php echo e( $brand ); ?>">
				<?php if ( '' !== trim( (string) $logo ) ) : ?>
					<img src="<?php echo e( link_url( $logo ) ); ?>" alt="<?php echo e( $brand ); ?>">
				<?php else : ?>
					<span class="auth-logo-chip__mark"><?php echo e( mb_substr( $brand, 0, 1 ) ); ?></span>
					<span class="auth-logo-chip__text"><?php echo e( $brand ); ?></span>
				<?php endif; ?>
			</a>

			<div class="auth-visual__body">
				<p class="auth-visual__eyebrow"><?php echo e( $slogan ); ?></p>
				<h2 class="auth-visual__headline">专业云计算<br>一站式上云新体验</h2>
				<ul class="auth-visual__list">
					<li>
						<svg viewBox="0 0 16 16" width="14" height="14" aria-hidden="true"><path d="M3 8.4 6.2 11.6 13 4.8" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
						云服务器 / 虚拟主机 / 独立服务器，按需开通
					</li>
					<li>
						<svg viewBox="0 0 16 16" width="14" height="14" aria-hidden="true"><path d="M3 8.4 6.2 11.6 13 4.8" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
						余额支付，账单与续费一目了然
					</li>
					<li>
						<svg viewBox="0 0 16 16" width="14" height="14" aria-hidden="true"><path d="M3 8.4 6.2 11.6 13 4.8" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
						7×24 小时技术支持，服务有保障
					</li>
				</ul>
			</div>

			<div class="auth-visual__foot">
				<span class="auth-visual__badge"><i aria-hidden="true"></i>安全加密 · 稳定可靠</span>
			</div>
		</aside>
		<?php endif; ?>

		<div class="auth-form-side">
			<?php if ( ! $isBrand ) : ?>
			<span class="auth-form-deco auth-form-deco--leaf" aria-hidden="true">
				<svg viewBox="0 0 120 120">
					<path d="M18 108 C44 78 66 52 104 22" fill="none" stroke="#8CBF6E" stroke-width="2.4" stroke-linecap="round"/>
					<path d="M44 80 C36 66 40 52 54 44 C62 58 58 72 44 80Z" fill="#B7E39B"/>
					<path d="M64 60 C58 46 62 32 76 26 C84 40 80 54 64 60Z" fill="#A8D88A"/>
					<path d="M82 42 C80 30 88 18 102 16 C104 30 96 40 82 42Z" fill="#B7E39B"/>
					<path d="M36 90 C28 88 22 92 20 100 C30 102 38 98 36 90Z" fill="#CDEBB6"/>
				</svg>
			</span>
			<?php endif; ?>
			<?php if ( ! $dual ) : ?>
				<div class="auth-card__head">
					<h1 class="auth-title"><?php echo e( $page ); ?></h1>
					<p class="auth-subtitle">通过邮箱验证码重置您的账号密码</p>
				</div>
				<div class="auth-mode-panel is-active">
					<?php echo $content; ?>
				</div>
			<?php else : ?>
				<div class="auth-mode<?php echo $is_reg ? ' is-register' : ''; ?>" role="tablist" aria-label="登录或注册">
					<span class="auth-mode__thumb" aria-hidden="true"></span>
					<button class="auth-mode__btn<?php echo $is_reg ? '' : ' is-active'; ?>" type="button" role="tab" aria-selected="<?php echo $is_reg ? 'false' : 'true'; ?>" data-auth-mode-btn="login">登录</button>
					<button class="auth-mode__btn<?php echo $is_reg ? ' is-active' : ''; ?>" type="button" role="tab" aria-selected="<?php echo $is_reg ? 'true' : 'false'; ?>" data-auth-mode-btn="register">注册</button>
				</div>

				<div class="auth-mode-panel<?php echo $is_reg ? '' : ' is-active'; ?>" data-auth-mode-panel="login">
					<?php if ( $isBrand ) : ?>
						<div class="auth-card__head">
							<h1 class="auth-title">欢迎登录</h1>
							<p class="auth-subtitle">登录后继续管理您的云产品与服务</p>
						</div>
					<?php endif; ?>
					<?php echo $content; ?>
				</div>

				<div class="auth-mode-panel<?php echo $is_reg ? ' is-active' : ''; ?>" data-auth-mode-panel="register">
					<?php if ( $isBrand ) : ?>
						<div class="auth-card__head">
							<h1 class="auth-title">创建账号</h1>
							<p class="auth-subtitle">注册后即可购买云产品并管理您的服务</p>
						</div>
					<?php endif; ?>
					<?php echo $registerContent; ?>
				</div>
			<?php endif; ?>

			<?php if ( ! $isBrand ) : ?>
			<span class="auth-form-deco auth-form-deco--grass" aria-hidden="true">
				<svg viewBox="0 0 140 60">
					<path d="M8 58 C10 38 18 26 26 18" stroke="#7FBF5F" stroke-width="3" fill="none" stroke-linecap="round"/>
					<path d="M22 58 C24 40 30 30 40 24" stroke="#96CF78" stroke-width="3" fill="none" stroke-linecap="round"/>
					<path d="M36 58 C38 44 44 34 54 30" stroke="#7FBF5F" stroke-width="3" fill="none" stroke-linecap="round"/>
					<circle cx="62" cy="52" r="4" fill="#FFD86B"/>
					<circle cx="74" cy="56" r="3" fill="#FFB3C7"/>
				</svg>
			</span>
			<?php endif; ?>
		</div>
	</section>

	<footer class="auth-page-foot">
		<div class="auth-page-foot__links">
			<a href="<?php echo fubi_url(); ?>">返回首页</a>
			<i aria-hidden="true"></i>
			<a href="<?php echo fubi_url( 'docs' ); ?>">文档中心</a>
			<i aria-hidden="true"></i>
			<a href="<?php echo fubi_url( 'tutorials' ); ?>">帮助中心</a>
		</div>
		<p class="auth-page-foot__copy"><?php echo e( setting( 'copyright', '© ' . date( 'Y' ) . ' ' . $brand . ' 版权所有' ) ); ?></p>
	</footer>
</main>

<script src="<?php echo asset_v( 'js/auth.js' ); ?>" defer></script>
</body>
</html>
