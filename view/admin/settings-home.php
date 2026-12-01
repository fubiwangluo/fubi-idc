<?php
/**
 * 后台 · 首页内容设置。
 *
 * @var string $html
 * @var string $style
 */
$style = isset( $style ) ? (string) $style : 'custom';
?>
<?php include __DIR__ . '/partials/site-settings-tabs.php'; ?>

<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
	<div>
		<h2 class="h5 mb-1">首页设置</h2>
		<p class="text-muted small mb-0">选择经典企业首页，或使用自定义 HTML 接管首页。</p>
	</div>
	<a class="btn btn-sm btn-light" href="<?php echo fubi_url(); ?>" target="_blank" rel="noopener">查看首页</a>
</div>

<div class="alert alert-light border py-2 small">
	经典企业首页使用内置模板和当前商品、轮播、资讯数据；自定义 HTML 模式支持完整 HTML、CSS 和 JavaScript。
</div>

<form method="post" action="<?php echo fubi_url( 'admin/settings/home' ); ?>">
	<?php echo admin_csrf_field(); ?>

	<div class="admin-card">
		<div class="admin-card__head">
			<div>
				<h3 class="admin-card__title">首页样式</h3>
				<p class="admin-card__desc">保存后立即生效，前台登录页不受影响。</p>
			</div>
		</div>

		<div class="row g-3">
			<div class="col-md-6">
				<label class="border rounded-3 p-3 d-block h-100" style="cursor:pointer">
					<div class="form-check">
						<input class="form-check-input" type="radio" name="home_style" value="classic" id="home_style_classic" <?php echo 'classic' === $style ? 'checked' : ''; ?>>
						<label class="form-check-label fw-semibold" for="home_style_classic">经典企业首页</label>
					</div>
					<div class="text-muted small mt-2">Hero 轮播、快捷入口、产品与服务、解决方案、合作伙伴、资讯公告等完整企业官网结构。</div>
				</label>
			</div>
			<div class="col-md-6">
				<label class="border rounded-3 p-3 d-block h-100" style="cursor:pointer">
					<div class="form-check">
						<input class="form-check-input" type="radio" name="home_style" value="custom" id="home_style_custom" <?php echo 'classic' !== $style ? 'checked' : ''; ?>>
						<label class="form-check-label fw-semibold" for="home_style_custom">自定义 HTML</label>
					</div>
					<div class="text-muted small mt-2">使用下方 HTML 内容作为首页，可放活动横幅、公告或完全自定义的页面。</div>
				</label>
			</div>
		</div>
	</div>

	<div class="admin-card" id="homeHtmlCard">
		<div class="admin-card__head">
			<div>
				<h3 class="admin-card__title">自定义首页内容（HTML）</h3>
				<p class="admin-card__desc">仅在「自定义 HTML」模式下生效；内容会原样输出，请只粘贴可信代码。</p>
			</div>
		</div>
		<textarea class="form-control" id="home_html" name="home_html" rows="20" style="font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:12px;line-height:1.7" placeholder="例如：&#10;<section style=&quot;padding:40px 20px;background:#eef4ff&quot;>&#10;  <h1>欢迎来到伏笔IDC</h1>&#10;  <p>这里可以放活动横幅、公告或自定义介绍。</p>&#10;</section>"><?php echo e( $html ); ?></textarea>
		<div class="form-text mt-2">支持完整 HTML 文档、片段、内联样式和 &lt;style&gt; / &lt;script&gt;。</div>
	</div>

	<div class="admin-savebar">
		<div class="text-muted small">保存后立即生效。</div>
		<button class="btn btn-primary" type="submit">保存首页设置</button>
	</div>
</form>

<script>
(function () {
	var card = document.getElementById('homeHtmlCard');
	var radios = document.querySelectorAll('input[name="home_style"]');
	if (!card || !radios.length) { return; }
	function sync() {
		var checked = document.querySelector('input[name="home_style"]:checked');
		var custom = !checked || checked.value === 'custom';
		card.style.opacity = custom ? '1' : '.55';
	}
	Array.prototype.forEach.call(radios, function (r) { r.addEventListener('change', sync); });
	sync();
})();
</script>
