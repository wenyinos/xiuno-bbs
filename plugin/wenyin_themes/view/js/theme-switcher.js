// wenyinos 论坛 · 多主题风格切换器（全本地无依赖）
(function() {
	var STYLE_KEY = 'wenyin-style';
	var cfg = window.__WENYIN_THEMES_CFG__ || {};
	var list = Array.isArray(cfg.themes) ? cfg.themes : [];
	var map = {};
	for (var i = 0; i < list.length; i++) {
		map[list[i].id] = list[i];
	}
	var defaultStyle = (cfg.defaultStyle && map[cfg.defaultStyle]) ? cfg.defaultStyle : 'purple';
	var allowSwitch = !!cfg.allowUserSwitch;

	function currentThemeMode() {
		return document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
	}

	function getActiveStyle() {
		var attr = document.documentElement.getAttribute('data-style');
		if (attr && map[attr]) return attr;
		return 'purple';
	}

	function updateMetaThemeColor(style) {
		var meta = document.querySelector('meta[name="theme-color"]');
		var t = map[style];
		if (meta && t) {
			meta.setAttribute('content', currentThemeMode() === 'dark' ? t.theme_color_dark : t.theme_color_light);
		}
	}

	function updateUI(style) {
		var t = map[style] || map.purple;
		var isDark = currentThemeMode() === 'dark';
		var dotColor = t ? (isDark ? t.dark_accent : t.light_accent) : '#6f42c1';
		var dots = document.querySelectorAll('.js-style-dot');
		for (var i = 0; i < dots.length; i++) {
			dots[i].style.backgroundColor = dotColor;
		}
		var opts = document.querySelectorAll('.js-style-option');
		for (var j = 0; j < opts.length; j++) {
			var opt = opts[j];
			var oid = opt.getAttribute('data-style-id');
			var active = oid === style;
			if (active) {
				opt.classList.add('is-active');
			} else {
				opt.classList.remove('is-active');
			}
			opt.setAttribute('aria-checked', active ? 'true' : 'false');
			var sw = opt.querySelector('.wy-swatch');
			if (sw) {
				var ring = isDark ? sw.getAttribute('data-dark-bg') : sw.getAttribute('data-light-bg');
				if (ring) {
					sw.style.boxShadow = 'inset 0 0 0 2px ' + ring;
				}
			}
		}
		updateMetaThemeColor(style);
	}

	function applyStyle(style, persist) {
		var next = (style && map[style]) ? style : defaultStyle;
		if (next === 'purple') {
			document.documentElement.removeAttribute('data-style');
		} else {
			document.documentElement.setAttribute('data-style', next);
		}
		if (persist) {
			try {
				localStorage.setItem(STYLE_KEY, next);
			} catch (e) { /* ignore */ }
		}
		updateUI(next);
		return next;
	}

	function resetToDefault() {
		try {
			localStorage.removeItem(STYLE_KEY);
		} catch (e) { /* ignore */ }
		return applyStyle(defaultStyle, false);
	}

	function closeAllPopovers() {
		var pops = document.querySelectorAll('.js-style-popover');
		for (var i = 0; i < pops.length; i++) {
			pops[i].setAttribute('hidden', '');
		}
		var btns = document.querySelectorAll('.js-style-toggle');
		for (var j = 0; j < btns.length; j++) {
			btns[j].setAttribute('aria-expanded', 'false');
		}
	}

	function ensureMobileButton() {
		if (!allowSwitch) return;
		var container = document.querySelector('.wy-mobile-actions');
		if (!container || container.querySelector('.js-style-toggle')) return;
		var desktopPop = document.querySelector('.wy-style-nav-item .js-style-popover');
		if (!desktopPop) return;

		var btn = document.createElement('button');
		btn.type = 'button';
		btn.className = 'btn-style-toggle btn-theme-toggle-mobile js-style-toggle js-style-toggle-mobile';
		btn.setAttribute('aria-haspopup', 'true');
		btn.setAttribute('aria-expanded', 'false');
		btn.setAttribute('aria-label', cfg.isAdmin ? '预览主题风格' : '切换主题风格');
		btn.setAttribute('title', cfg.isAdmin ? '预览主题风格' : '切换主题风格');
		btn.innerHTML = '<i class="icon-paint-brush" aria-hidden="true"></i><span class="wy-style-dot js-style-dot" aria-hidden="true"></span>';

		var mobilePop = desktopPop.cloneNode(true);
		mobilePop.classList.add('is-mobile-popover');
		mobilePop.setAttribute('hidden', '');

		var firstBtn = container.querySelector('.js-theme-toggle');
		if (firstBtn) {
			container.insertBefore(btn, firstBtn);
		} else {
			container.appendChild(btn);
		}
		document.body.appendChild(mobilePop);

		btn.addEventListener('click', function(e) {
			e.stopPropagation();
			var isOpen = !mobilePop.hasAttribute('hidden');
			closeAllPopovers();
			if (!isOpen) {
				mobilePop.removeAttribute('hidden');
				btn.setAttribute('aria-expanded', 'true');
			}
		});
		bindPopoverEvents(mobilePop);
	}

	function bindPopoverEvents(pop) {
		var opts = pop.querySelectorAll('.js-style-option');
		for (var i = 0; i < opts.length; i++) {
			opts[i].addEventListener('click', function(e) {
				e.stopPropagation();
				var sid = this.getAttribute('data-style-id');
				applyStyle(sid, true);
				closeAllPopovers();
			});
		}
		var resetBtn = pop.querySelector('.js-style-reset');
		if (resetBtn) {
			resetBtn.addEventListener('click', function(e) {
				e.stopPropagation();
				resetToDefault();
				closeAllPopovers();
			});
		}
		pop.addEventListener('click', function(e) {
			e.stopPropagation();
		});
	}

	// 初始化桌面端按钮与弹层事件
	if (allowSwitch) {
		var desktopItems = document.querySelectorAll('.wy-style-nav-item');
		for (var k = 0; k < desktopItems.length; k++) {
			(function(item) {
				var btn = item.querySelector('.js-style-toggle');
				var pop = item.querySelector('.js-style-popover');
				if (!btn || !pop) return;
				btn.addEventListener('click', function(e) {
					e.stopPropagation();
					var isOpen = !pop.hasAttribute('hidden');
					closeAllPopovers();
					if (!isOpen) {
						pop.removeAttribute('hidden');
						btn.setAttribute('aria-expanded', 'true');
					}
				});
				bindPopoverEvents(pop);
			})(desktopItems[k]);
		}

		ensureMobileButton();

		document.addEventListener('click', function() {
			closeAllPopovers();
		});
		document.addEventListener('keydown', function(e) {
			if (e.key === 'Escape' || e.keyCode === 27) {
				closeAllPopovers();
			}
		});
	}

	// 监听原有日/夜按钮引发的 data-theme 变更，同步角标色与 theme-color
	if (window.MutationObserver) {
		var obs = new MutationObserver(function(mutations) {
			for (var m = 0; m < mutations.length; m++) {
				if (mutations[m].attributeName === 'data-theme') {
					updateUI(getActiveStyle());
					break;
				}
			}
		});
		obs.observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });
	}

	updateUI(getActiveStyle());

	window.WenYinThemeSwitcher = {
		applyStyle: applyStyle,
		resetToDefault: resetToDefault,
		getActiveStyle: getActiveStyle
	};
})();
