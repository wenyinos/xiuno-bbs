// wenyinos 论坛 · 日间 / 夜间主题切换（与主站及认证中心共用 wenyin-theme 偏好）
(function() {
	var THEME_KEY = 'wenyin-theme';
	var toggles = document.querySelectorAll('.js-theme-toggle');
	var themeColorMeta = document.querySelector('meta[name="theme-color"]');
	var systemQuery = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;

	function currentTheme() {
		return document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
	}

	function updateUI() {
		var isDark = currentTheme() === 'dark';
		var label = isDark ? '切换亮色模式' : '切换暗色模式';
		if (themeColorMeta) {
			themeColorMeta.setAttribute('content', isDark ? '#120d1d' : '#fcfafd');
		}
		for (var i = 0; i < toggles.length; i++) {
			var btn = toggles[i];
			var icon = btn.querySelector('i');
			if (icon) {
				icon.className = isDark ? 'icon-sun-o' : 'icon-moon-o';
			}
			btn.setAttribute('aria-label', label);
			btn.setAttribute('title', label);
			btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
		}
	}

	function applyTheme(theme, persist) {
		var next = theme === 'dark' ? 'dark' : 'light';
		document.documentElement.setAttribute('data-theme', next);
		if (persist) {
			try {
				localStorage.setItem(THEME_KEY, next);
			} catch (e) { /* ignore */ }
		}
		updateUI();
	}

	var saved = null;
	try {
		saved = localStorage.getItem(THEME_KEY);
	} catch (e) { /* ignore */ }
	var init = saved || (systemQuery && systemQuery.matches ? 'dark' : 'light');
	applyTheme(init, false);

	for (var i = 0; i < toggles.length; i++) {
		toggles[i].addEventListener('click', function() {
			applyTheme(currentTheme() === 'dark' ? 'light' : 'dark', true);
		});
	}

	if (systemQuery && systemQuery.addEventListener) {
		systemQuery.addEventListener('change', function(e) {
			try {
				if (localStorage.getItem(THEME_KEY)) return;
			} catch (err) { /* ignore */ }
			applyTheme(e.matches ? 'dark' : 'light', false);
		});
	}
})();
