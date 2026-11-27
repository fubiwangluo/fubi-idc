/* 伏笔IDC · 首页交互(原生 JS) */
(function () {
	'use strict';

	// 顶部公告轮播
	var anns = document.querySelectorAll('[data-ann-rotate] .fubi-topbar__ann');
	if (anns.length > 1) {
		var ai = 0;
		setInterval(function () {
			anns[ai].classList.remove('is-active');
			ai = (ai + 1) % anns.length;
			anns[ai].classList.add('is-active');
		}, 4000);
	}

	// 首页导航：滚动后固定
	var homeNav = document.querySelector('.fubi-home-page .tc-nav');
	if (homeNav) {
		var syncNav = function () {
			homeNav.classList.toggle('is-scrolled', window.scrollY > 80);
		};
		window.addEventListener('scroll', syncNav, { passive: true });
		syncNav();
	}

	// Hero 轮播
	var hero = document.querySelector('.fubi-hero--slider');
	if (hero) {
		var slides = hero.querySelectorAll('.fubi-hero__slide');
		var dots = hero.querySelectorAll('.fubi-hero__dot');
		var cur = hero.querySelector('.fubi-hero__cur');
		var idx = 0;
		var timer = null;
		var delay = parseInt(hero.getAttribute('data-autoplay'), 10) || 6000;

		function show(n) {
			if (!slides.length) { return; }
			idx = (n + slides.length) % slides.length;
			for (var i = 0; i < slides.length; i++) {
				slides[i].classList.toggle('is-active', i === idx);
			}
			for (var j = 0; j < dots.length; j++) {
				dots[j].classList.toggle('is-active', j === idx);
			}
			if (cur) { cur.textContent = ('0' + (idx + 1)).slice(-2); }
		}
		function play() {
			if (slides.length < 2) { return; }
			timer = setInterval(function () { show(idx + 1); }, delay);
		}
		function restart() {
			if (timer) { clearInterval(timer); }
			play();
		}

		var prev = hero.querySelector('.fubi-hero__arrow--prev');
		var next = hero.querySelector('.fubi-hero__arrow--next');
		if (prev) { prev.addEventListener('click', function () { show(idx - 1); restart(); }); }
		if (next) { next.addEventListener('click', function () { show(idx + 1); restart(); }); }
		for (var k = 0; k < dots.length; k++) {
			(function (n) {
				dots[n].addEventListener('click', function () { show(n); restart(); });
			})(k);
		}
		// 预加载全部轮播图,避免切换瞬间出现空白
		for (var p = 0; p < slides.length; p++) {
			var bg = slides[p].style.backgroundImage || '';
			var m = bg.match(/url\(["']?(.*?)["']?\)/);
			if (m && m[1]) { var pre = new Image(); pre.src = m[1]; }
		}
		play();
	}

	// 移动端导航
	var burger = document.querySelector('.tc-burger');
	var mobileNav = document.querySelector('.tc-mobile');
	if (burger && mobileNav) {
		function toggleNav() {
			var open = mobileNav.classList.toggle('is-open');
			burger.setAttribute('aria-expanded', open ? 'true' : 'false');
		}
		burger.addEventListener('click', toggleNav);
		burger.addEventListener('keydown', function (e) {
			if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggleNav(); }
		});
	}

	// 搜索框占位词轮换(聚焦或有输入时暂停)
	var searchInput = document.querySelector('.tc-search input[data-search-rotate]');
	if (searchInput) {
		var words = [];
		try { words = JSON.parse(searchInput.getAttribute('data-search-rotate')) || []; } catch (e) { words = []; }
		if (words.length > 1) {
			var wi = 0;
			setInterval(function () {
				if (document.activeElement === searchInput || searchInput.value) { return; }
				wi = (wi + 1) % words.length;
				searchInput.setAttribute('placeholder', words[wi]);
			}, 3000);
		}
	}

	// 产品分组筛选
	var tabs = document.querySelectorAll('[data-product-tabs] .fubi-cat');
	var cells = document.querySelectorAll('[data-product-grid] .fubi-prodcell');
	if (tabs.length && cells.length) {
		function filter(group) {
			for (var i = 0; i < cells.length; i++) {
				var match = (cells[i].getAttribute('data-group') === group);
				cells[i].style.display = match ? '' : 'none';
			}
		}
		for (var t = 0; t < tabs.length; t++) {
			(function (btn) {
				btn.addEventListener('click', function () {
					for (var i = 0; i < tabs.length; i++) { tabs[i].classList.remove('is-active'); }
					btn.classList.add('is-active');
					filter(btn.getAttribute('data-product-group'));
				});
			})(tabs[t]);
		}
		var activeTab = document.querySelector('[data-product-tabs] .fubi-cat.is-active');
		if (activeTab) {
			filter(activeTab.getAttribute('data-product-group'));
		}
	}

	// 站点头部用户菜单：悬停由 CSS 处理，点击用于触屏
	var tcUser = document.querySelector('.tc-user');
	if (tcUser) {
		var tcToggle = tcUser.querySelector('.tc-user__toggle');
		var tcMenu = tcUser.querySelector('.tc-user__menu');
		if (tcToggle && tcMenu) {
			tcToggle.addEventListener('click', function (e) {
				e.stopPropagation();
				tcMenu.classList.toggle('is-open');
			});
			document.addEventListener('click', function () {
				tcMenu.classList.remove('is-open');
			});
			document.addEventListener('keydown', function (e) {
				if (e.key === 'Escape') { tcMenu.classList.remove('is-open'); }
			});
		}
	}

	// 用户菜单
	var toggle = document.querySelector('.fubi-user__toggle');
	if (toggle) {
		toggle.addEventListener('click', function (e) {
			e.stopPropagation();
			var menu = toggle.parentNode.querySelector('.fubi-user__menu');
			if (menu) { menu.classList.toggle('is-open'); }
		});
	}

	// 最新活动页：按状态筛选
	var actBar = document.querySelector('.fubi-tabbar');
	var actGrid = document.querySelector('[data-activity-grid]');
	if (actBar && actGrid) {
		var actBtns = actBar.querySelectorAll('[data-activity-tab]');
		var actItems = actGrid.querySelectorAll('.fubi-act');
		for (var a = 0; a < actBtns.length; a++) {
			(function (btn) {
				btn.addEventListener('click', function () {
					var tab = btn.getAttribute('data-activity-tab');
					for (var i = 0; i < actBtns.length; i++) {
						actBtns[i].classList.toggle('is-active', actBtns[i] === btn);
					}
					for (var j = 0; j < actItems.length; j++) {
						var show = tab === 'all' || actItems[j].getAttribute('data-status') === tab;
						actItems[j].style.display = show ? '' : 'none';
					}
				});
			})(actBtns[a]);
		}
	}
})();
