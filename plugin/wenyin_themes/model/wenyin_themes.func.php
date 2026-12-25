<?php

!defined('DEBUG') AND exit('Access Denied.');

function wenyin_themes_list() {
	return array(
		'purple' => array(
			'id' => 'purple',
			'name' => '紫韵',
			'subtitle' => '默认品牌紫',
			'desc' => 'WenYin 品牌典雅紫调，柔紫白与深暮紫双配色。',
			'light_accent' => '#6f42c1',
			'light_bg' => '#fcfafd',
			'light_nav' => '#5b34a8',
			'dark_accent' => '#a580f2',
			'dark_bg' => '#120d1d',
			'dark_nav' => '#2a194d',
			'theme_color_light' => '#fcfafd',
			'theme_color_dark' => '#120d1d',
		),
		'ocean' => array(
			'id' => 'ocean',
			'name' => '晴空蓝韵',
			'subtitle' => '开源科技蓝',
			'desc' => '通透清冷的现代云原生风格，12px 利落圆角。',
			'light_accent' => '#1d6ce0',
			'light_bg' => '#f5f8fc',
			'light_nav' => '#1554b3',
			'dark_accent' => '#58a6ff',
			'dark_bg' => '#0b1220',
			'dark_nav' => '#102542',
			'theme_color_light' => '#f5f8fc',
			'theme_color_dark' => '#0b1220',
		),
		'forest' => array(
			'id' => 'forest',
			'name' => '竹影青松',
			'subtitle' => '清新护眼绿',
			'desc' => '低疲劳竹林晨雾与松林夜色，舒缓适合长文阅读。',
			'light_accent' => '#1b8a5a',
			'light_bg' => '#f4faf7',
			'light_nav' => '#156f48',
			'dark_accent' => '#4ad295',
			'dark_bg' => '#0c1713',
			'dark_nav' => '#123325',
			'theme_color_light' => '#f4faf7',
			'theme_color_dark' => '#0c1713',
		),
		'amber' => array(
			'id' => 'amber',
			'name' => '素墨暖纸',
			'subtitle' => '书卷编辑风',
			'desc' => '温润羊皮纸配沉稳炭棕顶栏，暖暗模式护眼典雅。',
			'light_accent' => '#c46b1d',
			'light_bg' => '#faf7f2',
			'light_nav' => '#332822',
			'dark_accent' => '#e89c4c',
			'dark_bg' => '#171411',
			'dark_nav' => '#28201a',
			'theme_color_light' => '#faf7f2',
			'theme_color_dark' => '#171411',
		),
	);
}

function wenyin_themes_normalize($style) {
	$themes = wenyin_themes_list();
	$style = is_string($style) ? trim($style) : '';
	return isset($themes[$style]) ? $style : 'purple';
}

function wenyin_themes_conf() {
	$raw = setting_get('wenyin_themes');
	$default_style = 'purple';
	$allow_user_switch = 1;
	if(is_array($raw)) {
		if(isset($raw['default_style'])) {
			$default_style = wenyin_themes_normalize($raw['default_style']);
		}
		if(isset($raw['allow_user_switch'])) {
			$allow_user_switch = $raw['allow_user_switch'] ? 1 : 0;
		}
	}
	return array(
		'default_style' => $default_style,
		'allow_user_switch' => $allow_user_switch,
	);
}

function wenyin_themes_client_config_json($is_admin = FALSE) {
	$cfg = wenyin_themes_conf();
	$payload = array(
		'defaultStyle' => $cfg['default_style'],
		'allowUserSwitch' => $is_admin ? TRUE : ($cfg['allow_user_switch'] === 1),
		'isAdmin' => (bool)$is_admin,
		'themes' => array_values(wenyin_themes_list()),
	);
	return json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
}

function wenyin_themes_render_head_snippet($base_prefix = '', $static_version = '', $is_admin = FALSE) {
	$json = wenyin_themes_client_config_json($is_admin);
	$css_href = htmlspecialchars($base_prefix.'plugin/wenyin_themes/view/css/themes.css'.$static_version, ENT_QUOTES, 'UTF-8');
	$html = "<script>\n";
	$html .= "window.__WENYIN_THEMES_CFG__ = ".$json.";\n";
	$html .= "(function(){\n";
	$html .= "\ttry {\n";
	$html .= "\t\tvar cfg = window.__WENYIN_THEMES_CFG__ || {};\n";
	$html .= "\t\tvar valid = {};\n";
	$html .= "\t\tvar list = cfg.themes || [];\n";
	$html .= "\t\tfor (var i = 0; i < list.length; i++) { valid[list[i].id] = list[i]; }\n";
	$html .= "\t\tvar style = cfg.defaultStyle && valid[cfg.defaultStyle] ? cfg.defaultStyle : 'purple';\n";
	$html .= "\t\tif (cfg.allowUserSwitch) {\n";
	$html .= "\t\t\tvar saved = localStorage.getItem('wenyin-style');\n";
	$html .= "\t\t\tif (saved && valid[saved]) { style = saved; }\n";
	$html .= "\t\t}\n";
	$html .= "\t\tif (style && style !== 'purple') {\n";
	$html .= "\t\t\tdocument.documentElement.setAttribute('data-style', style);\n";
	$html .= "\t\t} else {\n";
	$html .= "\t\t\tdocument.documentElement.removeAttribute('data-style');\n";
	$html .= "\t\t}\n";
	$html .= "\t\tvar isDark = document.documentElement.getAttribute('data-theme') === 'dark';\n";
	$html .= "\t\tvar meta = document.querySelector('meta[name=\"theme-color\"]');\n";
	$html .= "\t\tif (meta && valid[style]) {\n";
	$html .= "\t\t\tmeta.setAttribute('content', isDark ? valid[style].theme_color_dark : valid[style].theme_color_light);\n";
	$html .= "\t\t}\n";
	$html .= "\t} catch (e) {}\n";
	$html .= "})();\n";
	$html .= "</script>\n";
	$html .= "<link rel=\"stylesheet\" href=\"".$css_href."\">\n";
	return $html;
}

function wenyin_themes_render_popover_items($is_admin = FALSE) {
	$themes = wenyin_themes_list();
	$cfg = wenyin_themes_conf();
	$out = '';
	foreach($themes as $t) {
		$id = htmlspecialchars($t['id'], ENT_QUOTES, 'UTF-8');
		$name = htmlspecialchars($t['name'], ENT_QUOTES, 'UTF-8');
		$subtitle = htmlspecialchars($t['subtitle'], ENT_QUOTES, 'UTF-8');
		$la = htmlspecialchars($t['light_accent'], ENT_QUOTES, 'UTF-8');
		$da = htmlspecialchars($t['dark_accent'], ENT_QUOTES, 'UTF-8');
		$lb = htmlspecialchars($t['light_bg'], ENT_QUOTES, 'UTF-8');
		$db = htmlspecialchars($t['dark_bg'], ENT_QUOTES, 'UTF-8');
		$is_def = ($cfg['default_style'] === $t['id']);
		$badge = $is_def ? '<span class="wy-style-default-tag">默认</span>' : '';
		$out .= '<button type="button" class="wy-style-option js-style-option" data-style-id="'.$id.'" role="menuitemradio" aria-checked="false">'
			.'<span class="wy-swatch" style="background:linear-gradient(135deg, '.$la.' 0%, '.$la.' 50%, '.$da.' 50%, '.$da.' 100%); box-shadow: inset 0 0 0 2px '.$lb.';" data-light-bg="'.$lb.'" data-dark-bg="'.$db.'" aria-hidden="true"></span>'
			.'<span class="wy-style-meta"><span class="wy-style-name">'.$name.$badge.'</span><span class="wy-style-sub">'.$subtitle.'</span></span>'
			.'<i class="icon-check wy-style-check" aria-hidden="true"></i>'
			.'</button>';
	}
	return $out;
}

function wenyin_themes_render_switcher($is_admin = FALSE) {
	$cfg = wenyin_themes_conf();
	if(!$is_admin && empty($cfg['allow_user_switch'])) {
		return '';
	}
	$nav_bp = $is_admin ? 'd-md-flex ml-md-2' : 'd-lg-flex ml-lg-2';
	$title = $is_admin ? '预览主题风格' : '切换主题风格';
	$out = '<li class="nav-item d-none '.$nav_bp.' align-items-center wy-style-nav-item">'
		.'<button type="button" class="btn-style-toggle js-style-toggle" aria-haspopup="true" aria-expanded="false" aria-label="'.$title.'" title="'.$title.'">'
		.'<i class="icon-paint-brush" aria-hidden="true"></i>'
		.'<span class="wy-style-dot js-style-dot" aria-hidden="true"></span>'
		.'</button>'
		.'<div class="wy-style-popover js-style-popover" role="menu" aria-label="'.$title.'" hidden>'
		.'<div class="wy-style-popover-head"><span>'.($is_admin ? '预览主题风格' : '选择主题风格').'</span><span class="wy-style-popover-tip">均含明/暗双色</span></div>'
		.'<div class="wy-style-list">'.wenyin_themes_render_popover_items($is_admin).'</div>'
		.'<div class="wy-style-popover-foot"><button type="button" class="wy-style-reset js-style-reset"><i class="icon-refresh" aria-hidden="true"></i> 跟随站点默认</button></div>'
		.'</div>'
		.'</li>';
	return $out;
}

?>
