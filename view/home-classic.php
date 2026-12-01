<?php
/**
 * 首页(按原站结构完整还原)。
 *
 * @var array $slides        轮播
 * @var array $products      商品
 * @var array $articles      文章/公告
 */
$cats = product_cats();
$productCats = array_values( array_unique( array_filter( array_map( static function ( $p ) {
	return (string) ( $p['cat'] ?? '' );
}, $products ) ) ) );
if ( $productCats ) {
	$cats = array_intersect_key( $cats, array_flip( $productCats ) );
}
if ( ! $cats ) {
	$cats = product_cats();
}

$bannerbelow = array(
	array( '最新活动', '产品促销、助您降本增效', 1, fubi_url( 'docs' ) ),
	array( '产品特惠、轻松上云', '香港特惠 2C2G 30/月 230/年', 2, fubi_url( '#products' ) ),
	array( '推广赚佣 轻松赚钱', '每笔推荐均可赚钱(现金返佣)', 3, fubi_url( 'login' ) ),
	array( '弹性计算 管理简单', '云控制台、弹性配置,灵活管理', 4, fubi_url( '#products' ) ),
);

$solutions = array(
	array( '电商', '一站式电商解决方案,将业务运营、数据分析、安全防护融为一体,确保电商业务顺畅无阻。' ),
	array( '游戏', '高质量、全方位生态的游戏云服务平台,提供从开发、发布到运营的全流程解决方案。' ),
	array( '安全', '多重安全措施:防火墙、DDoS 防御、安全审计等,保障您的数据和业务安全。' ),
	array( '网站', '稳定、高效、可扩展的网站托管解决方案,为各种规模的网站提供一流性能。' ),
	array( '金融', '专业金融云服务,结合最新金融科技,提供高效、安全、可靠的服务。' ),
	array( '出海', '广泛的全球资源网络,助力业务顺利进入国际市场。' ),
	array( '政府', '全方位数字化解决方案,涵盖数据存储、处理、分析与管理,助力智能化决策。' ),
	array( '通用场景', '面向通用业务场景的标准化云资源与运维方案,开箱即用。' ),
);

$why = array(
	array( '弹性计算', '几分钟内即可根据业务需求弹性创建与释放云服务器,轻松应对业务的快速变化。' ),
	array( '多样化配置', '提供多种类型实例、操作系统与软件包,CPU、内存、硬盘和带宽可灵活调整。' ),
	array( '安全的网络', '通过云控制台保证云上资源安全,完全掌控您的私有网络环境配置。' ),
	array( '管理简单', '使用云控制台进行重启等重要操作,管理实例像管理本地计算机一样简单。' ),
);

$partners = array( 'partner-1.svg', 'partner-2.svg', 'partner-3.svg', 'partner-4.png', 'partner-5.png', 'partner-6.png', 'partner-7.png', 'partner-8.png' );

$news = array_values( array_filter( $articles, function ( $a ) { return 'announcement' !== $a['category']; } ) );
$anns = array_values( array_filter( $articles, function ( $a ) { return 'announcement' === $a['category']; } ) );
?>
<!-- Hero 轮播 -->
<section class="fubi-hero fubi-hero--slider" data-autoplay="6000">
	<?php foreach ( $slides as $i => $s ) : ?>
		<div class="fubi-hero__slide<?php echo 0 === $i ? ' is-active' : ''; ?>" style="background-image:url('<?php echo e( link_url( $s['image'] ) ); ?>')">
			<div class="fubi-container fubi-hero__inner">
				<div class="fubi-hero__content">
					<div class="fubi-hero__label">
						<?php if ( $s['content'] ) : ?><span class="fubi-hero__label-text"><?php echo e( $s['content'] ); ?></span><?php endif; ?>
						<?php if ( $s['label'] ) : ?><span class="fubi-hero__label-chip"><?php echo e( $s['label'] ); ?></span><?php endif; ?>
					</div>
					<h1 class="fubi-hero__title"><?php echo isset( $s['title_html'] ) ? $s['title_html'] : e( $s['title'] ); ?></h1>
					<p class="fubi-hero__desc"><?php echo e( $s['description'] ); ?></p>
					<div class="fubi-hero__actions">
						<a class="fubi-btn fubi-btn--primary fubi-btn--lg" href="<?php echo e( link_url( $s['url'] ? $s['url'] : '#products' ) ); ?>"><?php echo e( $s['btn'] ? $s['btn'] : '立即选购' ); ?></a>
					</div>
				</div>
			</div>
		</div>
	<?php endforeach; ?>

		<?php if ( count( $slides ) > 1 ) : ?>
		<button class="fubi-hero__arrow fubi-hero__arrow--prev" type="button" aria-label="上一张">&#10094;</button>
		<div class="fubi-hero__dots">
			<?php foreach ( $slides as $i => $s ) : ?>
				<button type="button" class="fubi-hero__dot<?php echo 0 === $i ? ' is-active' : ''; ?>" aria-label="第 <?php echo (int) ( $i + 1 ); ?> 张"></button>
			<?php endforeach; ?>
		</div>
		<div class="fubi-hero__counter">
			<b class="fubi-hero__cur">01</b>
			<span class="fubi-hero__sep">/</span>
			<span class="fubi-hero__total"><?php echo e( str_pad( (string) count( $slides ), 2, '0', STR_PAD_LEFT ) ); ?></span>
		</div>
		<button class="fubi-hero__arrow fubi-hero__arrow--next" type="button" aria-label="下一张">&#10095;</button>
		<?php endif; ?>
	</section>

<!-- Hero 下方快捷卡片 -->
<div class="fubi-container">
	<div class="fubi-bannerbelow">
		<div class="fubi-bannerbelow__row">
			<?php foreach ( $bannerbelow as $b ) : ?>
				<a class="fubi-bannerbelow__card" href="<?php echo e( $b[3] ); ?>">
					<span class="fubi-bannerbelow__icon" style="background-image:url('<?php echo e( asset( 'images/sky/quick-' . (int) $b[2] . '.png' ) ); ?>')" aria-hidden="true"></span>
					<span>
						<span class="fubi-bannerbelow__title"><?php echo e( $b[0] ); ?></span>
						<span class="fubi-bannerbelow__desc"><?php echo e( $b[1] ); ?></span>
					</span>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
</div>

<!-- 产品与服务 -->
<section class="fubi-section" id="products" style="padding-top:8px">
	<div class="fubi-container">
		<div class="fubi-sktitle">
			<h2 class="fubi-sktitle__title">提供企业一站式产品与服务</h2>
		</div>

		<div class="fubi-catrow" data-product-tabs>
			<?php $first = true; ?>
			<?php foreach ( $cats as $ck => $cl ) : ?>
				<button type="button" class="fubi-cat<?php echo $first ? ' is-active' : ''; ?>" data-product-group="<?php echo e( $ck ); ?>">
					<span class="fubi-cat__name"><?php echo e( $cl ); ?></span>
				</button>
				<?php $first = false; ?>
			<?php endforeach; ?>
		</div>

		<div class="fubi-grid fubi-grid--3 fubi-prodgrid" data-product-grid>
			<?php foreach ( $products as $p ) : ?>
				<div class="fubi-prodcell" data-group="<?php echo e( $p['cat'] ); ?>">
					<article class="fubi-prod">
						<?php if ( $p['badge'] ) : ?>
							<span class="fubi-prod__ribbon<?php echo $p['badge_type'] ? ' fubi-prod__ribbon--' . e( $p['badge_type'] ) : ''; ?>"><span><?php echo e( $p['badge'] ); ?></span></span>
						<?php endif; ?>
						<div class="fubi-prod__head">
							<?php if ( $p['flag'] ) : ?><span class="fubi-prod__flag"><?php echo e( $p['flag'] ); ?></span><?php endif; ?>
							<span class="fubi-prod__name"><?php echo e( $p['name'] ); ?></span>
							<?php if ( $p['label'] ) : ?><span class="fubi-prod__label"><?php echo e( $p['label'] ); ?></span><?php endif; ?>
						</div>
						<p class="fubi-prod__desc"><?php echo e( $p['description'] ); ?></p>
						<?php $specs = array_filter( array_map( 'trim', explode( ',', (string) $p['specs'] ) ) ); ?>
						<?php if ( $specs ) : ?>
							<div class="fubi-prod__tags"><?php foreach ( $specs as $sp ) : ?><span><?php echo e( $sp ); ?></span><?php endforeach; ?></div>
						<?php endif; ?>
						<div class="fubi-prod__bottom">
							<div class="fubi-prod__price"><span class="fubi-prod__cur">&yen;</span><span class="fubi-prod__num"><?php echo e( '' !== $p['price_label'] ? $p['price_label'] : number_format( (float) $p['price'], 2 ) ); ?></span><span class="fubi-prod__unit"><?php echo e( $p['unit'] ); ?></span></div>
							<a class="fubi-prod__btn" href="<?php echo fubi_url( 'product' ); ?>">立即选购</a>
						</div>
					</article>
				</div>
			<?php endforeach; ?>
		</div>
		<?php if ( empty( $products ) ) : ?>
			<p class="fubi-muted" style="text-align:center;padding:24px 0">暂无可售商品。</p>
		<?php endif; ?>
	</div>
</section>

<!-- 解决方案 -->
<section class="fubi-section fubi-band" id="solutions">
	<div class="fubi-container">
		<div class="fubi-sktitle">
			<h2 class="fubi-sktitle__title">服务千行百业的全栈解决方案</h2>
			<p class="fubi-sktitle__desc">由专业架构师构建,面向各行业 ICT 上云业务的解决方案</p>
			<div class="fubi-subtabs"><span class="is-active">行业解决方案</span><span>通用解决方案</span></div>
		</div>
		<div class="fubi-solutions">
			<?php foreach ( $solutions as $si => $sol ) : ?>
				<div class="fubi-solution">
					<img class="fubi-solution__icon" src="<?php echo e( asset( 'images/sky/solution-' . ( ( $si % 4 ) + 1 ) . '.svg' ) ); ?>" alt="" loading="lazy">
					<h3 class="fubi-solution__title"><?php echo e( $sol[0] ); ?>解决方案</h3>
					<p class="fubi-solution__desc"><?php echo e( $sol[1] ); ?></p>
					<div class="fubi-solution__actions"><a class="fubi-solution__link" href="<?php echo fubi_url( 'docs' ); ?>">咨询</a></div>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>

<!-- 为什么选择我们 -->
<section class="fubi-section">
	<div class="fubi-container">
		<div class="fubi-sktitle"><h2 class="fubi-sktitle__title">为什么选择我们</h2></div>
		<div class="fubi-chooseUs">
			<?php foreach ( $why as $w ) : ?>
				<div class="fubi-chooseUs__item">
					<h3 class="fubi-chooseUs__title"><?php echo e( $w[0] ); ?></h3>
					<p class="fubi-chooseUs__desc"><?php echo e( $w[1] ); ?></p>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>

<!-- 三层资源布局架构 + 资质 -->
<section class="fubi-section fubi-arch">
	<div class="fubi-container">
		<div class="fubi-sktitle"><h2 class="fubi-sktitle__title">全网统一规划 “N+31+X” 三层资源布局架构</h2></div>
		<div class="fubi-arch__row">
			<div class="fubi-arch__item"><span class="fubi-arch__num">N</span><span class="fubi-arch__label">个中心资源池</span></div>
			<div class="fubi-arch__item"><span class="fubi-arch__num">31</span><span class="fubi-arch__label">个省 / 区域节点</span></div>
			<div class="fubi-arch__item"><span class="fubi-arch__num">X</span><span class="fubi-arch__label">边缘 / 海外接入点</span></div>
		</div>
		<div class="fubi-certs" style="margin-top:var(--fubi-space-6)">
			<div class="fubi-cert"><img class="fubi-cert__img" src="<?php echo e( asset( 'images/sky/cert-1.png' ) ); ?>" alt="">云服务安全审查</div>
			<div class="fubi-cert"><img class="fubi-cert__img" src="<?php echo e( asset( 'images/sky/cert-2.png' ) ); ?>" alt="">信息安全管理认证</div>
			<div class="fubi-cert"><span class="fubi-cert__ico" aria-hidden="true">✓</span>云计算服务能力</div>
			<div class="fubi-cert"><span class="fubi-cert__ico" aria-hidden="true">✓</span>可信云服务认证</div>
		</div>
	</div>
</section>

<!-- 生态合作 -->
<section class="fubi-section fubi-band" id="partners">
	<div class="fubi-container">
		<div class="fubi-sktitle">
			<h2 class="fubi-sktitle__title">携手合作伙伴,合作共赢</h2>
			<p class="fubi-sktitle__desc">最高返佣 30%,共建云生态</p>
		</div>
		<div class="fubi-partners">
			<?php foreach ( $partners as $logo ) : ?>
				<div class="fubi-partners__item"><img src="<?php echo e( asset( 'images/sky/' . $logo ) ); ?>" alt="合作伙伴" loading="lazy"></div>
			<?php endforeach; ?>
		</div>
	</div>
</section>

<!-- 资讯 / 公告 -->
<section class="fubi-section fubi-band" id="news">
	<div class="fubi-container">
		<div class="fubi-sktitle"><h2 class="fubi-sktitle__title">了解最新新闻资讯、网站公告</h2></div>

		<div class="fubi-activity">
			<?php for ( $n = 1; $n <= 3; $n++ ) : ?>
				<a class="fubi-activity__card" href="<?php echo fubi_url( 'docs' ); ?>">
					<img src="<?php echo e( asset( 'images/sky/news-' . $n . '.jpg' ) ); ?>" alt="" loading="lazy">
					<span class="fubi-activity__body">
						<span class="fubi-activity__title"><?php echo e( array( '产品特惠 · 轻松上云', '推广赚佣 · 现金返利', '弹性计算 · 管理简单' )[ $n - 1 ] ); ?></span>
						<span class="fubi-activity__desc"><?php echo e( array( '香港特惠 2C2G 30/月 230/年', '每笔推荐均可获得现金返佣', '云控制台弹性配置,灵活管理' )[ $n - 1 ] ); ?></span>
					</span>
				</a>
			<?php endfor; ?>
		</div>

		<div class="fubi-news">
			<div class="fubi-panel" style="margin:0">
				<h3 class="fubi-panel__title">新闻资讯</h3>
				<?php if ( $news ) : ?>
					<ul class="fubi-news__list">
						<?php foreach ( array_slice( $news, 0, 5 ) as $a ) : ?>
							<li>
								<a href="<?php echo fubi_url( 'docs' ); ?>"><span class="fubi-news__title"><?php echo e( $a['title'] ); ?></span></a>
								<span class="fubi-news__date"><?php echo e( substr( (string) $a['published_at'], 0, 10 ) ); ?></span>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php else : ?>
					<p class="fubi-muted">暂无资讯。</p>
				<?php endif; ?>
			</div>
			<div class="fubi-panel" style="margin:0">
				<h3 class="fubi-panel__title">网站公告</h3>
				<ul class="fubi-news__list">
					<?php if ( $anns ) : ?>
						<?php foreach ( $anns as $a ) : ?>
							<?php $is_new = strtotime( (string) $a['published_at'] ) > time() - 7 * 86400; ?>
							<li>
								<a href="<?php echo fubi_url( 'docs' ); ?>">
									<span class="fubi-news__title"><?php echo e( $a['title'] ); ?></span>
									<?php if ( $is_new ) : ?><span class="fubi-news__new">NEW</span><?php endif; ?>
								</a>
								<span class="fubi-news__date"><?php echo e( substr( (string) $a['published_at'], 0, 10 ) ); ?></span>
							</li>
						<?php endforeach; ?>
					<?php else : ?>
						<li><span>暂无公告</span></li>
					<?php endif; ?>
				</ul>
				<div class="fubi-notice">
					<p>在您使用本产品的过程中,严禁将其用于任何涉及 VPN、代理服务、CDN、木马、病毒、色情、赌博、诈骗或其他违反法律法规的用途。</p>
					<a class="fubi-btn fubi-btn--ghost fubi-btn--sm" href="<?php echo fubi_url( 'docs' ); ?>">阅读条款</a>
				</div>
			</div>
		</div>
	</div>
</section>

<!-- 服务保障 -->
<section class="fubi-section">
	<div class="fubi-container">
		<div class="fubi-quality">
			<div><div class="fubi-quality__num">7×24</div><div class="fubi-quality__label">全天候品质服务</div></div>
			<div><div class="fubi-quality__num">秒级</div><div class="fubi-quality__label">极速服务应答</div></div>
			<div><div class="fubi-quality__num">客户</div><div class="fubi-quality__label">价值为先</div></div>
			<div><div class="fubi-quality__num">全方位</div><div class="fubi-quality__label">安全保障</div></div>
		</div>
	</div>
</section>

<!-- CTA -->
<section class="fubi-section">
	<div class="fubi-container">
		<div class="fubi-cta__inner">
			<div>
				<h2 class="fubi-cta__title">准备好开始了吗?</h2>
				<p class="fubi-cta__desc">几分钟即可拥有属于你的云服务器。</p>
			</div>
			<a class="fubi-btn fubi-btn--primary fubi-btn--lg" href="<?php echo fubi_url( '#products' ); ?>">立即开始</a>
		</div>
	</div>
</section>
