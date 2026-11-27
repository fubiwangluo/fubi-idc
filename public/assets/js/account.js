/*
 * 客户中心:移动端导航、操作确认。
 */
(function () {
	'use strict';

	var nav = document.querySelector('[data-account-nav]');
	if (nav) {
		nav.addEventListener('change', function () {
			if (this.value) {
				window.location.href = this.value;
			}
		});
	}

})();
