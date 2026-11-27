<?php
/**
 * 后台 · 404 页面设置。
 *
 * @var string $html
 */
?>
<?php include __DIR__ . '/partials/site-settings-tabs.php'; ?>

<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
	<div>
		<h2 class="h5 mb-1">404 页面</h2>
		<p class="text-muted small mb-0">自定义访问不存在页面时显示的内容，支持 HTML、CSS 和 JavaScript。</p>
	</div>
	<a class="btn btn-sm btn-light" href="<?php echo fubi_url( '404-preview' ); ?>" target="_blank" rel="noopener">查看 404 页面</a>
</div>

<div class="alert alert-light border py-2 small">
	填写完整的 <code>&lt;!doctype html&gt;</code> 或 <code>&lt;html&gt;</code> 文档时，会直接作为 404 页面输出；
	否则会嵌入新版 404 模板的内容区。留空使用系统默认 404 页面。
</div>

<form method="post" action="<?php echo fubi_url( 'admin/settings/notfound' ); ?>">
	<?php echo admin_csrf_field(); ?>

	<div class="admin-card">
		<div class="admin-card__head">
			<div>
				<h3 class="admin-card__title">页面内容（HTML）</h3>
				<p class="admin-card__desc">内容会原样输出，请只粘贴可信的 HTML 代码。</p>
			</div>
		</div>
		<textarea class="form-control" id="notfound_html" name="notfound_html" rows="20" style="font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:12px;line-height:1.7" placeholder="例如：&#10;<div style=&quot;text-align:center;padding:60px 20px&quot;>&#10;  <h1>404</h1>&#10;  <p>页面不存在</p>&#10;  <a href=&quot;/&quot;>返回首页</a>&#10;</div>"><?php echo e( $html ); ?></textarea>
		<div class="form-text mt-2">支持完整 HTML 文档、片段、内联样式和 &lt;style&gt; / &lt;script&gt;。</div>
	</div>

	<div class="admin-savebar">
		<div class="text-muted small">保存后立即生效，访问任意不存在的地址即可查看。</div>
		<button class="btn btn-primary" type="submit">保存 404 页面</button>
	</div>
</form>
