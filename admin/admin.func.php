<?php

// hook admin_func_start.php

// 有部分用户
define('XN_ADMIN_BIND_IP', array_value($conf, 'admin_bind_ip'));

function admin_token_check() {
	global $longip, $time, $useragent, $conf;
	$useragent_md5 = md5($useragent);
	
	//$key = md5($longip.$useragent_md5.$conf['auth_key']); // 有些环境是动态 IP
	$key = md5((XN_ADMIN_BIND_IP ? $longip : '').$useragent_md5.xn_key());
	
	// hook admin_token_check_start.php
	
	$admin_token = param('bbs_admin_token');
	if(empty($admin_token)) {
		$_REQUEST[0] = 'index';
		$_REQUEST[1] = 'login';
	} else {
		$s = xn_decrypt($admin_token, $key);
		if(empty($s)) {
			setcookie('bbs_admin_token', '', array('expires' => 0, 'path' => $conf['cookie_path'], 'httponly' => true, 'samesite' => 'Lax', 'secure' => user_is_https()));
			//message(-1, lang('admin_token_error'));
			message(-1, lang('admin_token_expiry'));
		}
		list($_ip, $_time) = explode("\t", $s);
		
		// 后台超过 3600 自动退出。
		// Background / more than 3600 automatic withdrawal.
		//if($_ip != $longip || $time - $_time > 3600) {
		if((XN_ADMIN_BIND_IP && $_ip != $longip) || ($time - $_time > 3600)) {
			setcookie('bbs_admin_token', '', array('expires' => 0, 'path' => $conf['cookie_path'], 'httponly' => true, 'samesite' => 'Lax', 'secure' => user_is_https()));
			message(-1, lang('admin_token_expiry'));
		}
		
		// 超过半小时，重新发新令牌，防止过期
		// More than half an hour, reset a new token, prevent expired
		if($time - $_time > 1800) {
			admin_token_set();
		}
	}
	// hook admin_token_check_end.php
}

function admin_token_set() {
	global $longip, $time, $useragent, $conf;
	$useragent_md5 = md5($useragent);
	//$key = md5($longip.$useragent_md5.$conf['auth_key']);
	$key = md5((XN_ADMIN_BIND_IP ? $longip : '').$useragent_md5.xn_key());
	
	// hook admin_token_set_start.php
	
	$admin_token = param('bbs_admin_token');
	$s = "$longip	$time";
	
	$admin_token = xn_encrypt($s, $key);
	setcookie('bbs_admin_token', $admin_token, array('expires' => $time + 3600, 'path' => $conf['cookie_path'], 'httponly' => true, 'samesite' => 'Lax', 'secure' => user_is_https()));
	
	// hook admin_token_set_end.php
}

function admin_token_clean() {
	global $time, $conf;
	setcookie('bbs_admin_token', '', array('expires' => $time - 86400, 'path' => $conf['cookie_path'], 'httponly' => true, 'samesite' => 'Lax', 'secure' => user_is_https()));
	
	// hook admin_token_clean_start.php
}

// 后台同源 CSRF 校验（支持非标准端口，Origin/Referer 均缺失时默认拒绝）
function admin_check_same_origin() {
	$origin = _SERVER('HTTP_ORIGIN');
	$referer = _SERVER('HTTP_REFERER');
	$host = strtolower((string)_SERVER('HTTP_HOST'));
	$source = $origin !== NULL && $origin !== '' ? $origin : ($referer !== NULL && $referer !== '' ? $referer : '');
	if($source === '' || $host === '') {
		return FALSE;
	}
	$parsed_host = parse_url($source, PHP_URL_HOST);
	if(!is_string($parsed_host) || $parsed_host === '') {
		return FALSE;
	}
	$parsed_port = parse_url($source, PHP_URL_PORT);
	$normalized = strtolower($parsed_host);
	if($parsed_port !== NULL && $parsed_port != 80 && $parsed_port != 443) {
		$normalized .= ':'.$parsed_port;
	}
	return $normalized === $host;
}

// bootstrap style
function admin_tab_active($arr, $active) {
	// hook admin_tab_active_start.php
	$s = '';
	foreach ($arr as $k=>$v) {
		$s .= '<a role="button" class="btn btn-secondary'.($active == $k ? ' active' : '').'" href="'.$v['url'].'">'.$v['text'].'</a>';
	}
	// hook admin_tab_active_end.php
	return $s;
}

// hook admin_func_end.php

?>