<?php

!defined('DEBUG') AND exit('Access Denied.');

if($method == 'GET') {
	$themes = wenyin_themes_list();
	$cfg = wenyin_themes_conf();
	$header['title'] = '多主题风格设置';
	$header['mobile_title'] = '多主题风格设置';
	include _include(APP_PATH.'plugin/wenyin_themes/setting.htm');
} else {
	$default_style = wenyin_themes_normalize(param('default_style', 'purple'));
	$allow_user_switch = param('allow_user_switch', 0) ? 1 : 0;
	setting_set('wenyin_themes', array(
		'default_style' => $default_style,
		'allow_user_switch' => $allow_user_switch,
	));
	message(0, '保存成功');
}

?>
