<?php exit;
$_wy_themes_cfg = wenyin_themes_conf();
$_wy_themes_opts = array();
foreach(wenyin_themes_list() as $_wy_tid => $_wy_t) {
	$_wy_themes_opts[$_wy_tid] = $_wy_t['name'].'（'.$_wy_t['subtitle'].'）';
}
$input['wenyin_default_style'] = form_select('wenyin_default_style', $_wy_themes_opts, $_wy_themes_cfg['default_style']);
$input['wenyin_allow_user_switch'] = form_radio_yes_no('wenyin_allow_user_switch', $_wy_themes_cfg['allow_user_switch']);
unset($_wy_themes_cfg, $_wy_themes_opts, $_wy_tid, $_wy_t);
