<?php exit;
if(isset($_POST['wenyin_default_style']) || isset($_POST['wenyin_allow_user_switch'])) {
	$_wy_prev = wenyin_themes_conf();
	$_wy_style = isset($_POST['wenyin_default_style']) ? wenyin_themes_normalize(param('wenyin_default_style', $_wy_prev['default_style'])) : $_wy_prev['default_style'];
	$_wy_allow = isset($_POST['wenyin_allow_user_switch']) ? (param('wenyin_allow_user_switch', 0) ? 1 : 0) : $_wy_prev['allow_user_switch'];
	setting_set('wenyin_themes', array(
		'default_style' => $_wy_style,
		'allow_user_switch' => $_wy_allow,
	));
	unset($_wy_prev, $_wy_style, $_wy_allow);
}
