<?php
/**
 * 经典企业首页。
 *
 * 内容来自 HomeClassicService::get()，商品和资讯来自数据库。
 *
 * @var array $config
 * @var array $products
 * @var array $articles
 * @var array $groupMap
 */
$config = $config ?? app( \app\service\HomeClassicService::class )->get();
$slides = $config['hero']['slides'] ?? array();
$quickCards = $config['quick_cards'] ?? array();
$productSection = $config['products'] ?? array();
$solutions = $config['solutions'] ?? array();
$why = $config['why'] ?? array();
$infra = $config['infra'] ?? array();
$partners = $config['partners'] ?? array();
$newsSection = $config['news'] ?? array();
$support = $config['support'] ?? array();
$cta = $config['cta'] ?? array();
$products = $products ?? array();
$articles = $articles ?? array();
$groupMap = $groupMap ?? array();

$allCats = product_cats();
$productCats = array_values( array_unique( array_filter( array_map( static function ( $p ) {
	return (string) ( $p['cat'] ?? '' );
}, $products ) ) ) );
$cats = $productCats ? array_intersect_key( $allCats, array_flip( $productCats ) ) : $allCats;
if ( ! $cats ) {
	$cats = $allCats;
}

$catLabels = array( 'news' => '新闻资讯', 'announcement' => '网站公告' );
$coverUrl = static function ( array $article ): string {
	$cover = trim( (string) ( $article['cover'] ?? '' ) );
	return '' !== $cover ? link_url( $cover ) : asset( 'images/sky/news-1.jpg' );
};
$articleExcerpt = static function ( array $article ): string {
	$text = trim( (string) ( $article['excerpt'] ?? '' ) );
	if ( '' === $text ) {
		$text = trim( strip_tags( (string) ( $article['content'] ?? '' ) ) );
	}
	return mb_substr( preg_replace( '/\s+/u', ' ', $text ) ?: '', 0, 100 );
};
$productDesc = static function ( array $product ): string {
	$text = trim( (string) ( $product['description'] ?? '' ) );
	$line = preg_split( '/\r?\n/u', $text )[0] ?? '';
	return mb_substr( trim( $line ), 0, 72 );
};
$productSpecs = static function ( array $product ): array {
	$rows = array();
	foreach ( array_filter( array_map( 'trim', explode( ',', (string) ( $product['specs'] ?? '' ) ) ) ) as $spec ) {
		$parts = preg_split( '/[：:]/u', $spec, 2 );
		$rows[] = count( $parts ) === 2
			? array( 'label' => trim( $parts[0] ), 'value' => trim( $parts[1] ) )
			: array( 'label' => '', 'value' => trim( $spec ) );
	}
	return array_slice( $rows, 0, 6 );
};
$featured = $articles[0] ?? null;
$articleList = array_slice( $articles, 1, 5 );
?>
<main class="hc-home">
	<!-- Hero -->
	<section class="hc-hero" data-hc-hero>
		<div class="hc-container hc-hero__inner">
			<div class="hc-hero__copy">
				<?php foreach ( $slides as $i => $slide ) : ?>
					<div class="hc-hero__slide<?php echo 0 === $i ? ' is-active' : ''; ?>" data-hc-slide>
						<span class="hc-eyebrow"><?php echo e( $slide['label'] ?? '' ); ?></span>
						<h1 class="hc-hero__title"><?php echo e( $slide['title'] ?? '' ); ?></h1>
						<p class="hc-hero__desc"><?php echo e( $slide['description'] ?? '' ); ?></p>
						<div class="hc-hero__actions">
							<a class="hc-btn hc-btn--primary" href="<?php echo e( link_url( $slide['url'] ?? 'product' ) ); ?>">
								<?php echo e( $slide['button'] ?? '立即选购' ); ?>
								<i class="bi bi-arrow-right"></i>
							</a>
							<a class="hc-btn hc-btn--ghost" href="#products">查看产品</a>
						</div>
					</div>
				<?php endforeach; ?>
				<?php if ( count( $slides ) > 1 ) : ?>
					<div class="hc-hero__dots" aria-label="轮播切换">
						<?php foreach ( $slides as $i => $slide ) : ?>
							<button class="hc-hero__dot<?php echo 0 === $i ? ' is-active' : ''; ?>" type="button" data-hc-dot="<?php echo (int) $i; ?>" aria-label="第 <?php echo (int) ( $i + 1 ); ?> 张"></button>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
			<div class="hc-hero__media">
				<?php foreach ( $slides as $i => $slide ) : ?>
					<div class="hc-hero__image<?php echo 0 === $i ? ' is-active' : ''; ?>" data-hc-image>
						<img src="<?php echo e( link_url( $slide['image'] ?? '' ) ); ?>" alt="<?php echo e( $slide['title'] ?? '' ); ?>" loading="<?php echo 0 === $i ? 'eager' : 'lazy'; ?>">
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<!-- 快捷入口 -->
	<section class="hc-quick">
		<div class="hc-container hc-quick__grid">
			<?php foreach ( $quickCards as $card ) : ?>
				<a class="hc-quick__item" href="<?php echo e( link_url( $card['url'] ?? '' ) ); ?>">
					<span class="hc-quick__icon"><i class="bi <?php echo e( $card['icon'] ?? 'bi-circle' ); ?>"></i></span>
					<span class="hc-quick__text">
						<strong><?php echo e( $card['title'] ?? '' ); ?></strong>
						<small><?php echo e( $card['description'] ?? '' ); ?></small>
					</span>
					<i class="bi bi-arrow-up-right hc-quick__arrow"></i>
				</a>
			<?php endforeach; ?>
		</div>
	</section>

	<!-- 产品与服务 -->
	<section class="hc-section" id="products">
		<div class="hc-container">
			<header class="hc-section__head">
				<div>
					<span class="hc-eyebrow"><?php echo e( $productSection['eyebrow'] ?? '' ); ?></span>
					<h2 class="hc-section__title"><?php echo e( $productSection['title'] ?? '' ); ?></h2>
					<p class="hc-section__desc"><?php echo e( $productSection['description'] ?? '' ); ?></p>
				</div>
				<a class="hc-link" href="<?php echo fubi_url( 'product' ); ?>">查看全部产品 <i class="bi bi-arrow-right"></i></a>
			</header>

			<?php if ( $products ) : ?>
				<?php if ( $cats ) : ?>
					<div class="hc-tabs" data-hc-tabs>
						<?php $first = true; ?>
						<?php foreach ( $cats as $ck => $cl ) : ?>
							<button class="hc-tab<?php echo $first ? ' is-active' : ''; ?>" type="button" data-hc-tab="<?php echo e( $ck ); ?>"><?php echo e( $cl ); ?></button>
							<?php $first = false; ?>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>

				<div class="hc-product-grid" data-hc-grid>
					<?php foreach ( $products as $p ) : ?>
						<?php
						$stock = (int) ( $p['stock'] ?? -1 );
						$soldOut = 0 === $stock;
						$groupName = $groupMap[ (int) ( $p['group_id'] ?? 0 ) ] ?? ( $allCats[ $p['cat'] ?? '' ] ?? '' );
						$badge = trim( (string) ( $p['badge'] ?? '' ) );
						$badgeClass = preg_match( '/热销|推荐/u', $badge ) ? ' is-hot' : ( preg_match( '/高防|旗舰/u', $badge ) ? ' is-strong' : '' );
						$price = '' !== (string) ( $p['price_label'] ?? '' ) ? (string) $p['price_label'] : number_format( (float) ( $p['price'] ?? 0 ), 2 );
						?>
						<article class="hc-product<?php echo $soldOut ? ' is-soldout' : ''; ?>" data-hc-group="<?php echo e( $p['cat'] ?? '' ); ?>">
							<div class="hc-product__top">
								<span class="hc-product__group"><?php echo e( $groupName ); ?></span>
								<?php if ( '' !== $badge ) : ?>
									<span class="hc-product__badge<?php echo e( $badgeClass ); ?>"><?php echo e( $badge ); ?></span>
								<?php endif; ?>
							</div>
							<h3 class="hc-product__name"><?php echo e( $p['name'] ?? '' ); ?></h3>
							<p class="hc-product__desc"><?php echo e( $productDesc( $p ) ); ?></p>
							<?php $specs = $productSpecs( $p ); ?>
							<?php if ( $specs ) : ?>
								<dl class="hc-specs">
									<?php foreach ( $specs as $spec ) : ?>
										<div><dt><?php echo e( $spec['label'] ?: '规格' ); ?></dt><dd><?php echo e( $spec['value'] ); ?></dd></div>
									<?php endforeach; ?>
								</dl>
							<?php endif; ?>
							<div class="hc-product__foot">
								<div class="hc-price">
									<small>¥</small><strong><?php echo e( $price ); ?></strong><span><?php echo e( $p['unit'] ?: '元/月起' ); ?></span>
								</div>
								<?php if ( $soldOut ) : ?>
									<span class="hc-btn hc-btn--disabled">已售罄</span>
								<?php else : ?>
									<a class="hc-btn hc-btn--primary hc-btn--sm" href="<?php echo fubi_url( 'product' ); ?>">立即选购</a>
								<?php endif; ?>
							</div>
						</article>
					<?php endforeach; ?>
				</div>
			<?php else : ?>
				<p class="hc-empty">暂无可售商品。</p>
			<?php endif; ?>
		</div>
	</section>

	<!-- 解决方案 -->
	<section class="hc-section hc-section--tint" id="solutions">
		<div class="hc-container">
			<header class="hc-section__head">
				<div>
					<span class="hc-eyebrow"><?php echo e( $solutions['eyebrow'] ?? '' ); ?></span>
					<h2 class="hc-section__title"><?php echo e( $solutions['title'] ?? '' ); ?></h2>
					<p class="hc-section__desc"><?php echo e( $solutions['description'] ?? '' ); ?></p>
				</div>
				<a class="hc-link" href="<?php echo fubi_url( 'docs' ); ?>">了解更多 <i class="bi bi-arrow-right"></i></a>
			</header>
			<div class="hc-solution-grid">
				<?php foreach ( (array) ( $solutions['items'] ?? array() ) as $item ) : ?>
					<a class="hc-solution" href="<?php echo e( link_url( $item['url'] ?? 'docs' ) ); ?>">
						<span class="hc-icon-box"><i class="bi <?php echo e( $item['icon'] ?? 'bi-circle' ); ?>"></i></span>
						<h3><?php echo e( $item['title'] ?? '' ); ?></h3>
						<p><?php echo e( $item['description'] ?? '' ); ?></p>
						<span class="hc-solution__link">了解方案 <i class="bi bi-arrow-right"></i></span>
					</a>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<!-- 为什么选择我们 -->
	<section class="hc-section">
		<div class="hc-container">
			<header class="hc-section__head">
				<div>
					<span class="hc-eyebrow"><?php echo e( $why['eyebrow'] ?? '' ); ?></span>
					<h2 class="hc-section__title"><?php echo e( $why['title'] ?? '' ); ?></h2>
					<p class="hc-section__desc"><?php echo e( $why['description'] ?? '' ); ?></p>
				</div>
			</header>
			<div class="hc-why-grid">
				<?php foreach ( (array) ( $why['items'] ?? array() ) as $i => $item ) : ?>
					<div class="hc-why">
						<div class="hc-why__top">
							<span class="hc-why__num"><?php echo e( str_pad( (string) ( $i + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></span>
							<i class="bi <?php echo e( $item['icon'] ?? 'bi-circle' ); ?>"></i>
						</div>
						<h3><?php echo e( $item['title'] ?? '' ); ?></h3>
						<p><?php echo e( $item['description'] ?? '' ); ?></p>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<!-- 基础设施 -->
	<section class="hc-infra">
		<div class="hc-container">
			<div class="hc-infra__head">
				<div>
					<span class="hc-eyebrow hc-eyebrow--light"><?php echo e( $infra['eyebrow'] ?? '' ); ?></span>
					<h2 class="hc-section__title"><?php echo e( $infra['title'] ?? '' ); ?></h2>
					<p class="hc-section__desc"><?php echo e( $infra['description'] ?? '' ); ?></p>
				</div>
			</div>
			<div class="hc-infra__stats">
				<?php foreach ( (array) ( $infra['stats'] ?? array() ) as $stat ) : ?>
					<div class="hc-infra__stat">
						<strong><?php echo e( $stat['value'] ?? '' ); ?></strong>
						<span><?php echo e( $stat['label'] ?? '' ); ?></span>
					</div>
				<?php endforeach; ?>
			</div>
			<div class="hc-infra__certs">
				<?php foreach ( (array) ( $infra['certs'] ?? array() ) as $cert ) : ?>
					<span class="hc-cert"><i class="bi <?php echo e( $cert['icon'] ?? 'bi-patch-check' ); ?>"></i><?php echo e( $cert['name'] ?? '' ); ?></span>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<!-- 生态合作 -->
	<section class="hc-section hc-section--compact">
		<div class="hc-container">
			<header class="hc-section__head hc-section__head--center">
				<div>
					<span class="hc-eyebrow"><?php echo e( $partners['eyebrow'] ?? '' ); ?></span>
					<h2 class="hc-section__title"><?php echo e( $partners['title'] ?? '' ); ?></h2>
					<p class="hc-section__desc"><?php echo e( $partners['description'] ?? '' ); ?></p>
				</div>
			</header>
			<div class="hc-partners">
				<?php foreach ( (array) ( $partners['items'] ?? array() ) as $partner ) : ?>
					<div class="hc-partner">
						<?php if ( '' !== trim( (string) ( $partner['logo'] ?? '' ) ) ) : ?>
							<img src="<?php echo e( link_url( $partner['logo'] ) ); ?>" alt="<?php echo e( $partner['name'] ?? '' ); ?>" loading="lazy">
						<?php else : ?>
							<span><?php echo e( $partner['name'] ?? '' ); ?></span>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<!-- 资讯公告 -->
	<section class="hc-section hc-section--tint" id="news">
		<div class="hc-container">
			<header class="hc-section__head">
				<div>
					<span class="hc-eyebrow"><?php echo e( $newsSection['eyebrow'] ?? '' ); ?></span>
					<h2 class="hc-section__title"><?php echo e( $newsSection['title'] ?? '' ); ?></h2>
					<p class="hc-section__desc"><?php echo e( $newsSection['description'] ?? '' ); ?></p>
				</div>
				<a class="hc-link" href="<?php echo fubi_url( 'docs' ); ?>">全部资讯 <i class="bi bi-arrow-right"></i></a>
			</header>

			<?php if ( $featured ) : ?>
				<div class="hc-news">
					<a class="hc-news__feature" href="<?php echo fubi_url( 'news/' . (int) $featured['id'] ); ?>">
						<div class="hc-news__cover">
							<img src="<?php echo e( $coverUrl( $featured ) ); ?>" alt="<?php echo e( $featured['title'] ?? '' ); ?>" loading="lazy">
						</div>
						<div class="hc-news__body">
							<span class="hc-news__tag"><?php echo e( $catLabels[ $featured['category'] ?? '' ] ?? '资讯' ); ?></span>
							<h3><?php echo e( $featured['title'] ?? '' ); ?></h3>
							<p><?php echo e( $articleExcerpt( $featured ) ); ?></p>
							<time><?php echo e( substr( (string) ( $featured['published_at'] ?? '' ), 0, 10 ) ); ?></time>
						</div>
					</a>
					<div class="hc-news__side">
						<div class="hc-news__list">
							<?php foreach ( $articleList as $article ) : ?>
								<a class="hc-news__item" href="<?php echo fubi_url( 'news/' . (int) $article['id'] ); ?>">
									<span class="hc-news__tag"><?php echo e( $catLabels[ $article['category'] ?? '' ] ?? '资讯' ); ?></span>
									<strong><?php echo e( $article['title'] ?? '' ); ?></strong>
									<time><?php echo e( substr( (string) ( $article['published_at'] ?? '' ), 0, 10 ) ); ?></time>
								</a>
							<?php endforeach; ?>
						</div>
						<div class="hc-news__more">
							<span class="hc-icon-box"><i class="bi bi-journal-text"></i></span>
							<div>
								<strong>更多产品动态</strong>
								<p>前往文档中心查看产品更新、使用说明与公告。</p>
							</div>
							<a class="hc-link" href="<?php echo fubi_url( 'docs' ); ?>">文档中心 <i class="bi bi-arrow-right"></i></a>
						</div>
					</div>
				</div>
			<?php else : ?>
				<p class="hc-empty">暂无资讯。</p>
			<?php endif; ?>
		</div>
	</section>

	<!-- 服务承诺 -->
	<section class="hc-support">
		<div class="hc-container hc-support__grid">
			<?php foreach ( (array) ( $support['items'] ?? array() ) as $item ) : ?>
				<div class="hc-support__item">
					<strong><?php echo e( $item['value'] ?? '' ); ?></strong>
					<span><?php echo e( $item['label'] ?? '' ); ?></span>
				</div>
			<?php endforeach; ?>
		</div>
	</section>

	<!-- CTA -->
	<section class="hc-cta">
		<div class="hc-container hc-cta__inner">
			<div>
				<h2><?php echo e( $cta['title'] ?? '' ); ?></h2>
				<p><?php echo e( $cta['description'] ?? '' ); ?></p>
			</div>
			<a class="hc-btn hc-btn--light" href="<?php echo e( link_url( $cta['url'] ?? 'product' ) ); ?>">
				<?php echo e( $cta['button'] ?? '立即选购' ); ?>
				<i class="bi bi-arrow-right"></i>
			</a>
		</div>
	</section>
</main>

<script>
(function () {
	var hero = document.querySelector('[data-hc-hero]');
	if (hero) {
		var slides = hero.querySelectorAll('[data-hc-slide]');
		var images = hero.querySelectorAll('[data-hc-image]');
		var dots = hero.querySelectorAll('[data-hc-dot]');
		var index = 0;
		var timer = null;
		function show(n) {
			if (!slides.length) { return; }
			index = (n + slides.length) % slides.length;
			for (var i = 0; i < slides.length; i++) {
				slides[i].classList.toggle('is-active', i === index);
			}
			for (var j = 0; j < images.length; j++) {
				images[j].classList.toggle('is-active', j === index);
			}
			for (var k = 0; k < dots.length; k++) {
				dots[k].classList.toggle('is-active', k === index);
			}
		}
		function play() {
			if (slides.length < 2) { return; }
			timer = setInterval(function () { show(index + 1); }, 6000);
		}
		Array.prototype.forEach.call(dots, function (dot) {
			dot.addEventListener('click', function () {
				show(parseInt(dot.getAttribute('data-hc-dot'), 10) || 0);
				if (timer) { clearInterval(timer); }
				play();
			});
		});
		play();
	}

	var tabs = document.querySelectorAll('[data-hc-tab]');
	var cards = document.querySelectorAll('[data-hc-group]');
	if (tabs.length && cards.length) {
		function filter(group) {
			for (var i = 0; i < cards.length; i++) {
				cards[i].style.display = cards[i].getAttribute('data-hc-group') === group ? '' : 'none';
			}
		}
		Array.prototype.forEach.call(tabs, function (tab) {
			tab.addEventListener('click', function () {
				Array.prototype.forEach.call(tabs, function (t) { t.classList.remove('is-active'); });
				tab.classList.add('is-active');
				filter(tab.getAttribute('data-hc-tab'));
			});
		});
		var active = document.querySelector('[data-hc-tab].is-active');
		if (active) { filter(active.getAttribute('data-hc-tab')); }
	}
})();
</script>
