<?php

!defined('DEBUG') AND exit('Access Denied.');

$existing = setting_get('wenyin_themes');
if(!is_array($existing) || empty($existing)) {
	setting_set('wenyin_themes', array(
		'default_style' => 'purple',
		'allow_user_switch' => 1,
	));
}

?>
