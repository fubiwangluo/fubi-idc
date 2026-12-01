<?php
/**
 * 后台 · 经典企业首页内容。
 *
 * @var array $config
 */
$c = $config;
$heading = static function ( string $key, string $title ) use ( $c ) : void {
	$section = $c[ $key ] ?? array();
	?>
	<div class="row g-3">
		<div class="col-md-3">
			<label class="form-label">小标题</label>
			<input class="form-control form-control-sm" name="<?php echo e( $key ); ?>[eyebrow]" value="<?php echo e( $section['eyebrow'] ?? '' ); ?>">
		</div>
		<div class="col-md-9">
			<label class="form-label">区块标题</label>
			<input class="form-control form-control-sm" name="<?php echo e( $key ); ?>[title]" value="<?php echo e( $section['title'] ?? '' ); ?>">
		</div>
		<div class="col-12">
			<label class="form-label">区块描述</label>
			<textarea class="form-control form-control-sm" name="<?php echo e( $key ); ?>[description]" rows="2"><?php echo e( $section['description'] ?? '' ); ?></textarea>
		</div>
	</div>
	<?php
};
?>
<?php include __DIR__ . '/partials/site-settings-tabs.php'; ?>

<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
	<div>
		<h2 class="h5 mb-1">经典首页内容</h2>
		<p class="text-muted small mb-0">编辑经典企业首页的轮播、快捷入口、解决方案、基础设施、合作伙伴、资讯标题和底部 CTA。</p>
	</div>
	<a class="btn btn-sm btn-light" href="<?php echo fubi_url(); ?>" target="_blank" rel="noopener">查看首页</a>
</div>

<div class="alert alert-light border py-2 small">
	这里只影响「经典企业首页」；商品和资讯内容仍来自商品库、文章库。切换首页主题不会删除这些内容。
</div>

<form method="post" action="<?php echo fubi_url( 'admin/settings/home-classic' ); ?>">
	<?php echo admin_csrf_field(); ?>

	<details class="admin-card" open>
		<summary class="admin-card__head" style="cursor:pointer;list-style:none">
			<div>
				<h3 class="admin-card__title">Hero 轮播</h3>
				<p class="admin-card__desc">4 张轮播，支持标题、描述、按钮和图片路径。</p>
			</div>
		</summary>
		<div class="p-3">
			<?php for ( $i = 0; $i < 4; $i++ ) : ?>
				<?php $s = $c['hero']['slides'][ $i ] ?? array(); ?>
				<div class="border rounded-3 p-3 mb-3">
					<div class="fw-semibold mb-2">第 <?php echo $i + 1; ?> 张</div>
					<div class="row g-3">
						<div class="col-md-4">
							<label class="form-label">辅助文字</label>
							<input class="form-control form-control-sm" name="hero[slides][<?php echo $i; ?>][content]" value="<?php echo e( $s['content'] ?? '' ); ?>" placeholder="云服务器 · 物理机 · CDN 加速">
						</div>
						<div class="col-md-3">
							<label class="form-label">角标</label>
							<input class="form-control form-control-sm" name="hero[slides][<?php echo $i; ?>][label]" value="<?php echo e( $s['label'] ?? '' ); ?>">
						</div>
						<div class="col-md-5">
							<label class="form-label">标题</label>
							<input class="form-control form-control-sm" name="hero[slides][<?php echo $i; ?>][title]" value="<?php echo e( $s['title'] ?? '' ); ?>">
						</div>
						<div class="col-12">
							<label class="form-label">描述</label>
							<textarea class="form-control form-control-sm" name="hero[slides][<?php echo $i; ?>][description]" rows="2"><?php echo e( $s['description'] ?? '' ); ?></textarea>
						</div>
						<div class="col-md-3">
							<label class="form-label">按钮文字</label>
							<input class="form-control form-control-sm" name="hero[slides][<?php echo $i; ?>][button]" value="<?php echo e( $s['button'] ?? '' ); ?>">
						</div>
						<div class="col-md-5">
							<label class="form-label">按钮链接</label>
							<input class="form-control form-control-sm" name="hero[slides][<?php echo $i; ?>][url]" value="<?php echo e( $s['url'] ?? '' ); ?>" placeholder="product">
						</div>
						<div class="col-md-4">
							<label class="form-label">图片路径</label>
							<input class="form-control form-control-sm" name="hero[slides][<?php echo $i; ?>][image]" value="<?php echo e( $s['image'] ?? '' ); ?>" placeholder="assets/images/sky/hero-1.jpg">
						</div>
					</div>
				</div>
			<?php endfor; ?>
		</div>
	</details>

	<details class="admin-card" open>
		<summary class="admin-card__head" style="cursor:pointer;list-style:none">
			<div>
				<h3 class="admin-card__title">快捷入口</h3>
				<p class="admin-card__desc">Hero 下方 4 个快捷入口，图标使用 Bootstrap Icons 类名。</p>
			</div>
		</summary>
		<div class="p-3">
			<div class="row g-3">
				<?php for ( $i = 0; $i < 4; $i++ ) : ?>
					<?php $q = $c['quick_cards'][ $i ] ?? array(); ?>
					<div class="col-md-6">
						<div class="border rounded-3 p-3 h-100">
							<div class="row g-2">
								<div class="col-4">
									<label class="form-label">图标</label>
									<input class="form-control form-control-sm" name="quick_cards[<?php echo $i; ?>][icon]" value="<?php echo e( $q['icon'] ?? '' ); ?>" placeholder="bi-calendar2-week">
								</div>
								<div class="col-8">
									<label class="form-label">标题</label>
									<input class="form-control form-control-sm" name="quick_cards[<?php echo $i; ?>][title]" value="<?php echo e( $q['title'] ?? '' ); ?>">
								</div>
								<div class="col-12">
									<label class="form-label">描述</label>
									<input class="form-control form-control-sm" name="quick_cards[<?php echo $i; ?>][description]" value="<?php echo e( $q['description'] ?? '' ); ?>">
								</div>
								<div class="col-12">
									<label class="form-label">链接</label>
									<input class="form-control form-control-sm" name="quick_cards[<?php echo $i; ?>][url]" value="<?php echo e( $q['url'] ?? '' ); ?>" placeholder="activity">
								</div>
							</div>
						</div>
					</div>
				<?php endfor; ?>
			</div>
		</div>
	</details>

	<details class="admin-card" open>
		<summary class="admin-card__head" style="cursor:pointer;list-style:none">
			<div>
				<h3 class="admin-card__title">产品与服务区块</h3>
				<p class="admin-card__desc">保留经典首页原版布局和商品列表，商品卡片来自商品库。</p>
			</div>
		</summary>
		<div class="p-3">
			<div class="alert alert-light border py-2 small mb-0">
				这个区块沿用经典首页原版结构，保存本页不会删除或覆盖商品。商品名称、配置、价格和上下架请到
				<a href="<?php echo fubi_url( 'admin/products' ); ?>">商品管理</a> 修改，首页会自动同步。
			</div>
		</div>
	</details>

	<details class="admin-card" open>
		<summary class="admin-card__head" style="cursor:pointer;list-style:none">
			<div>
				<h3 class="admin-card__title">解决方案</h3>
				<p class="admin-card__desc">8 个行业/场景方案，图标使用 Bootstrap Icons。</p>
			</div>
		</summary>
		<div class="p-3">
			<?php $heading( 'solutions', '解决方案' ); ?>
			<div class="row g-3 mt-1">
				<?php for ( $i = 0; $i < 8; $i++ ) : ?>
					<?php $item = $c['solutions']['items'][ $i ] ?? array(); ?>
					<div class="col-md-6">
						<div class="border rounded-3 p-3 h-100">
							<div class="row g-2">
								<div class="col-4">
									<label class="form-label">图标</label>
									<input class="form-control form-control-sm" name="solutions[items][<?php echo $i; ?>][icon]" value="<?php echo e( $item['icon'] ?? '' ); ?>" placeholder="bi-cart3">
								</div>
								<div class="col-8">
									<label class="form-label">标题</label>
									<input class="form-control form-control-sm" name="solutions[items][<?php echo $i; ?>][title]" value="<?php echo e( $item['title'] ?? '' ); ?>">
								</div>
								<div class="col-12">
									<label class="form-label">描述</label>
									<input class="form-control form-control-sm" name="solutions[items][<?php echo $i; ?>][description]" value="<?php echo e( $item['description'] ?? '' ); ?>">
								</div>
								<div class="col-12">
									<label class="form-label">链接</label>
									<input class="form-control form-control-sm" name="solutions[items][<?php echo $i; ?>][url]" value="<?php echo e( $item['url'] ?? '' ); ?>" placeholder="docs">
								</div>
							</div>
						</div>
					</div>
				<?php endfor; ?>
			</div>
		</div>
	</details>

	<details class="admin-card" open>
		<summary class="admin-card__head" style="cursor:pointer;list-style:none">
			<div>
				<h3 class="admin-card__title">为什么选择我们</h3>
				<p class="admin-card__desc">4 个卖点，建议保持简短。</p>
			</div>
		</summary>
		<div class="p-3">
			<?php $heading( 'why', '为什么选择我们' ); ?>
			<div class="row g-3 mt-1">
				<?php for ( $i = 0; $i < 4; $i++ ) : ?>
					<?php $item = $c['why']['items'][ $i ] ?? array(); ?>
					<div class="col-md-6">
						<div class="border rounded-3 p-3 h-100">
							<div class="row g-2">
								<div class="col-4">
									<label class="form-label">图标</label>
									<input class="form-control form-control-sm" name="why[items][<?php echo $i; ?>][icon]" value="<?php echo e( $item['icon'] ?? '' ); ?>" placeholder="bi-lightning-charge">
								</div>
								<div class="col-8">
									<label class="form-label">标题</label>
									<input class="form-control form-control-sm" name="why[items][<?php echo $i; ?>][title]" value="<?php echo e( $item['title'] ?? '' ); ?>">
								</div>
								<div class="col-12">
									<label class="form-label">描述</label>
									<textarea class="form-control form-control-sm" name="why[items][<?php echo $i; ?>][description]" rows="2"><?php echo e( $item['description'] ?? '' ); ?></textarea>
								</div>
							</div>
						</div>
					</div>
				<?php endfor; ?>
			</div>
		</div>
	</details>

	<details class="admin-card" open>
		<summary class="admin-card__head" style="cursor:pointer;list-style:none">
			<div>
				<h3 class="admin-card__title">基础设施与资质</h3>
				<p class="admin-card__desc">深色数据带中的 3 个数字和 4 个资质标签。</p>
			</div>
		</summary>
		<div class="p-3">
			<?php $heading( 'infra', '基础设施' ); ?>
			<div class="row g-3 mt-1">
				<?php for ( $i = 0; $i < 3; $i++ ) : ?>
					<?php $stat = $c['infra']['stats'][ $i ] ?? array(); ?>
					<div class="col-md-4">
						<div class="border rounded-3 p-3">
							<div class="row g-2">
								<div class="col-5">
									<label class="form-label">数值</label>
									<input class="form-control form-control-sm" name="infra[stats][<?php echo $i; ?>][value]" value="<?php echo e( $stat['value'] ?? '' ); ?>">
								</div>
								<div class="col-7">
									<label class="form-label">说明</label>
									<input class="form-control form-control-sm" name="infra[stats][<?php echo $i; ?>][label]" value="<?php echo e( $stat['label'] ?? '' ); ?>">
								</div>
							</div>
						</div>
					</div>
				<?php endfor; ?>
				<?php for ( $i = 0; $i < 4; $i++ ) : ?>
					<?php $cert = $c['infra']['certs'][ $i ] ?? array(); ?>
					<div class="col-md-3">
						<div class="border rounded-3 p-3 h-100">
							<label class="form-label">图标</label>
							<input class="form-control form-control-sm mb-2" name="infra[certs][<?php echo $i; ?>][icon]" value="<?php echo e( $cert['icon'] ?? '' ); ?>" placeholder="bi-patch-check">
							<label class="form-label">名称</label>
							<input class="form-control form-control-sm" name="infra[certs][<?php echo $i; ?>][name]" value="<?php echo e( $cert['name'] ?? '' ); ?>">
						</div>
					</div>
				<?php endfor; ?>
			</div>
		</div>
	</details>

	<details class="admin-card" open>
		<summary class="admin-card__head" style="cursor:pointer;list-style:none">
			<div>
				<h3 class="admin-card__title">生态合作</h3>
				<p class="admin-card__desc">8 个合作方；不填 Logo 时显示文字。</p>
			</div>
		</summary>
		<div class="p-3">
			<?php $heading( 'partners', '生态合作' ); ?>
			<div class="row g-3 mt-1">
				<?php for ( $i = 0; $i < 8; $i++ ) : ?>
					<?php $partner = $c['partners']['items'][ $i ] ?? array(); ?>
					<div class="col-md-6">
						<div class="border rounded-3 p-3">
							<div class="row g-2">
								<div class="col-5">
									<label class="form-label">名称</label>
									<input class="form-control form-control-sm" name="partners[items][<?php echo $i; ?>][name]" value="<?php echo e( $partner['name'] ?? '' ); ?>">
								</div>
								<div class="col-7">
									<label class="form-label">Logo 路径（可选）</label>
									<input class="form-control form-control-sm" name="partners[items][<?php echo $i; ?>][logo]" value="<?php echo e( $partner['logo'] ?? '' ); ?>" placeholder="assets/images/sky/partner-1.svg">
								</div>
							</div>
						</div>
					</div>
				<?php endfor; ?>
			</div>
		</div>
	</details>

	<details class="admin-card" open>
		<summary class="admin-card__head" style="cursor:pointer;list-style:none">
			<div>
				<h3 class="admin-card__title">资讯公告与 CTA</h3>
				<p class="admin-card__desc">资讯区块标题、服务承诺和底部行动区。</p>
			</div>
		</summary>
		<div class="p-3">
			<?php $heading( 'news', '资讯公告' ); ?>

			<div class="row g-3 mt-1">
				<div class="col-12"><div class="fw-semibold small text-muted">服务承诺</div></div>
				<?php for ( $i = 0; $i < 4; $i++ ) : ?>
					<?php $item = $c['support']['items'][ $i ] ?? array(); ?>
					<div class="col-md-3">
						<div class="border rounded-3 p-3">
							<label class="form-label">数值</label>
							<input class="form-control form-control-sm mb-2" name="support[items][<?php echo $i; ?>][value]" value="<?php echo e( $item['value'] ?? '' ); ?>">
							<label class="form-label">说明</label>
							<input class="form-control form-control-sm" name="support[items][<?php echo $i; ?>][label]" value="<?php echo e( $item['label'] ?? '' ); ?>">
						</div>
					</div>
				<?php endfor; ?>
			</div>

			<div class="row g-3 mt-1">
				<div class="col-12"><div class="fw-semibold small text-muted">底部 CTA</div></div>
				<div class="col-md-5">
					<label class="form-label">标题</label>
					<input class="form-control form-control-sm" name="cta[title]" value="<?php echo e( $c['cta']['title'] ?? '' ); ?>">
				</div>
				<div class="col-md-7">
					<label class="form-label">描述</label>
					<input class="form-control form-control-sm" name="cta[description]" value="<?php echo e( $c['cta']['description'] ?? '' ); ?>">
				</div>
				<div class="col-md-4">
					<label class="form-label">按钮文字</label>
					<input class="form-control form-control-sm" name="cta[button]" value="<?php echo e( $c['cta']['button'] ?? '' ); ?>">
				</div>
				<div class="col-md-8">
					<label class="form-label">按钮链接</label>
					<input class="form-control form-control-sm" name="cta[url]" value="<?php echo e( $c['cta']['url'] ?? '' ); ?>" placeholder="product">
				</div>
			</div>
		</div>
	</details>

	<div class="admin-savebar">
		<div class="text-muted small">保存后，切到「经典企业首页」主题即可看到效果。</div>
		<div class="d-flex gap-2">
			<button class="btn btn-outline-danger" type="submit" name="action" value="reset" onclick="return confirm('确认恢复经典首页默认内容吗？');">恢复默认</button>
			<button class="btn btn-primary" type="submit" name="action" value="save">保存经典首页内容</button>
		</div>
	</div>
</form>
