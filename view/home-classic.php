<?php
/**
 * 经典企业首页。
 *
 * 内容来自 HomeClassicService::get()，商品和资讯来自数据库。
 *
 * @var array $config
 * @var array $products
 * @var array $articles
 */
$config = $config ?? app( \app\service\HomeClassicService::class )->get();
$slides = $config['hero']['slides'] ?? array();
$quickCards = $config['quick_cards'] ?? array();
$solutions = $config['solutions'] ?? array();
$why = $config['why'] ?? array();
$infra = $config['infra'] ?? array();
$partners = $config['partners'] ?? array();
$newsSection = $config['news'] ?? array();
$support = $config['support'] ?? array();
$cta = $config['cta'] ?? array();
$products = $products ?? array();
$articles = $articles ?? array();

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
$featured = $articles[0] ?? null;
$articleList = array_slice( $articles, 1, 5 );
?>
<main class="hc-home">
	<!-- Hero 轮播 -->
	<section class="fubi-hero fubi-hero--slider hc-legacy-hero" data-autoplay="6000">
		<?php foreach ( $slides as $i => $slide ) : ?>
			<div class="fubi-hero__slide<?php echo 0 === $i ? ' is-active' : ''; ?>" style="background-image:url('<?php echo e( link_url( $slide['image'] ?? '' ) ); ?>')">
				<div class="fubi-container fubi-hero__inner">
					<div class="fubi-hero__content">
						<div class="fubi-hero__label">
							<?php if ( '' !== (string) ( $slide['content'] ?? '' ) ) : ?>
								<span class="fubi-hero__label-text"><?php echo e( $slide['content'] ); ?></span>
							<?php endif; ?>
							<?php if ( '' !== (string) ( $slide['label'] ?? '' ) ) : ?>
								<span class="fubi-hero__label-chip"><?php echo e( $slide['label'] ); ?></span>
							<?php endif; ?>
						</div>
						<h1 class="fubi-hero__title"><?php echo e( $slide['title'] ?? '' ); ?></h1>
						<p class="fubi-hero__desc"><?php echo e( $slide['description'] ?? '' ); ?></p>
						<div class="fubi-hero__actions">
							<a class="fubi-btn fubi-btn--primary fubi-btn--lg" href="<?php echo e( link_url( $slide['url'] ?: '#products' ) ); ?>">
								<?php echo e( $slide['button'] ?: '立即选购' ); ?>
							</a>
						</div>
					</div>
				</div>
			</div>
		<?php endforeach; ?>

		<?php if ( count( $slides ) > 1 ) : ?>
			<button class="fubi-hero__arrow fubi-hero__arrow--prev" type="button" aria-label="上一张">&#10094;</button>
			<div class="fubi-hero__dots">
				<?php foreach ( $slides as $i => $slide ) : ?>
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

	<!-- 产品与服务（保留经典首页原版结构与商品列表） -->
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
