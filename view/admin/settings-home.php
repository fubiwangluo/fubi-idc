<?php
/**
 * 后台 · 首页内容设置。
 *
 * @var string $html
 */
?>
<?php include __DIR__ . '/partials/site-settings-tabs.php'; ?>

<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
	<div>
		<h2 class="h5 mb-1">首页设置</h2>
		<p class="text-muted small mb-0">自定义首页内容，支持 HTML、CSS 和 JavaScript。</p>
	</div>
	<a class="btn btn-sm btn-light" href="<?php echo fubi_url(); ?>" target="_blank" rel="noopener">查看首页</a>
</div>

<div class="alert alert-light border py-2 small">
	填写完整的 <code>&lt;!doctype html&gt;</code> 或 <code>&lt;html&gt;</code> 文档时，会直接作为首页输出；
	否则会显示在产品目录上方。留空则只显示默认产品目录。
</div>

<form method="post" action="<?php echo fubi_url( 'admin/settings/home' ); ?>">
	<?php echo admin_csrf_field(); ?>

	<div class="admin-card">
		<div class="admin-card__head">
			<div>
				<h3 class="admin-card__title">首页内容（HTML）</h3>
				<p class="admin-card__desc">内容会原样输出，请只粘贴可信的 HTML 代码。</p>
			</div>
		</div>
		<textarea class="form-control" id="home_html" name="home_html" rows="20" style="font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:12px;line-height:1.7" placeholder="例如：&#10;<section style=&quot;padding:40px 20px;background:#eef4ff&quot;>&#10;  <h1>欢迎来到伏笔IDC</h1>&#10;  <p>这里可以放活动横幅、公告或自定义介绍。</p>&#10;</section>"><?php echo e( $html ); ?></textarea>
		<div class="form-text mt-2">支持完整 HTML 文档、片段、内联样式和 &lt;style&gt; / &lt;script&gt;。</div>
	</div>

	<div class="admin-savebar">
		<div class="text-muted small">保存后立即生效。</div>
		<button class="btn btn-primary" type="submit">保存首页内容</button>
	</div>
</form>
