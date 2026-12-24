<?php

/*
	Xiuno BBS 4.0 插件：wenyinos 统一认证 设置
	admin/plugin-setting-xn_sso.htm
*/

!defined('DEBUG') AND exit('Access Denied.');

if($method == 'GET') {

	$kv = kv_get('xn_sso');

	$input = array();
	$input['enabled'] = form_radio('enabled', array(1 => '启用', 0 => '停用（恢复 BBS 原生登录/注册）'), isset($kv['enabled']) ? $kv['enabled'] : 1);
	$input['api_url'] = form_text('api_url', isset($kv['api_url']) ? $kv['api_url'] : '');
	$input['app_id'] = form_text('app_id', isset($kv['app_id']) ? $kv['app_id'] : 'forum');
	$input['secret'] = form_password('secret', '');
	$input['timeout'] = form_text('timeout', isset($kv['timeout']) ? $kv['timeout'] : 3);
	$input['login_url'] = form_text('login_url', isset($kv['login_url']) ? $kv['login_url'] : '');
	$input['logout_url'] = form_text('logout_url', isset($kv['logout_url']) ? $kv['logout_url'] : '');

	include _include(APP_PATH.'plugin/xn_sso/setting.htm');

} else {

	$old_kv = kv_get('xn_sso');
	$old_kv = is_array($old_kv) ? $old_kv : array();

	$kv = array();
	$kv['enabled'] = param('enabled', 0) ? 1 : 0;
	$kv['api_url'] = trim(param('api_url'));
	$kv['app_id'] = trim(param('app_id', 'forum'));
	$secret = param('secret');
	$kv['secret'] = $secret !== '' ? $secret : (isset($old_kv['secret']) ? $old_kv['secret'] : '');
	$kv['timeout'] = max(1, intval(param('timeout', 3)));
	$kv['login_url'] = trim(param('login_url'));
	$kv['logout_url'] = trim(param('logout_url'));

	foreach(array('api_url' => '中心 API 地址', 'login_url' => '中心登录页地址', 'logout_url' => '中心登出页地址') as $field => $label) {
		$u = $kv[$field];
		if($u !== '') {
			$scheme = strtolower((string)parse_url($u, PHP_URL_SCHEME));
			if(filter_var($u, FILTER_VALIDATE_URL) === FALSE || ($scheme !== 'http' && $scheme !== 'https')) {
				message(-1, $label . '必须是合法的 http/https URL');
			}
		}
	}

	kv_set('xn_sso', $kv);

	message(0, '保存成功');
}

?>
