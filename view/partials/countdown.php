<?php
/**
 * 活动倒计时脚本：更新所有 [data-countdown] 节点。
 */
?>
<script>
(function () {
	var nodes = document.querySelectorAll('[data-countdown]');
	if (!nodes.length) { return; }
	function pad(n) { return n < 10 ? '0' + n : String(n); }
	function format(ms) {
		var total = Math.max(0, Math.floor(ms / 1000));
		var d = Math.floor(total / 86400);
		var h = Math.floor((total % 86400) / 3600);
		var m = Math.floor((total % 3600) / 60);
		var s = total % 60;
		if (d > 0) { return d + ' 天 ' + pad(h) + ':' + pad(m) + ':' + pad(s); }
		return pad(h) + ':' + pad(m) + ':' + pad(s);
	}
	function tick() {
		var now = Date.now();
		Array.prototype.forEach.call(nodes, function (el) {
			var target = Date.parse(el.getAttribute('data-countdown'));
			if (isNaN(target)) { return; }
			var left = target - now;
			var label = el.getAttribute('data-countdown-label') || '倒计时';
			if (left <= 0) {
				el.textContent = '已结束';
				return;
			}
			el.textContent = label + ' ' + format(left);
		});
	}
	tick();
	setInterval(tick, 1000);
})();
</script>
