<?php
/**
 * 新版前台公共脚本。
 */
?>
<script src="<?php echo asset_v( 'vendor/bootstrap/5.3.3/bootstrap.bundle.min.js' ); ?>" defer></script>
<script src="<?php echo asset_v( 'vendor/gsap/3.12.5/gsap.min.js' ); ?>" defer></script>
<script src="<?php echo asset_v( 'vendor/gsap/3.12.5/ScrollTrigger.min.js' ); ?>" defer></script>
<script>
window.addEventListener('DOMContentLoaded', function () {
	Array.prototype.forEach.call(document.querySelectorAll('.docs-tabs'), function (box) {
		var active = box.querySelector('.c-tab.active');
		if (!active || box.scrollWidth <= box.clientWidth) { return; }
		box.scrollLeft = Math.max(0, active.offsetLeft - 16);
	});
});
</script>
<script>
window.addEventListener('DOMContentLoaded', function () {
	var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var isMobile = window.matchMedia && window.matchMedia('(max-width: 991px)').matches;
	if (!window.gsap || !window.ScrollTrigger || reduceMotion || isMobile) { return; }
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
});
</script>
<?php if ( ! empty( $classic_home ) ) : ?>
<script src="<?php echo asset_v( 'js/main.js' ); ?>" defer></script>
<?php endif; ?>
