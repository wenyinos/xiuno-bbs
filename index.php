<?php
/*
 * Copyright (C) xiuno.com
 */

//xhprof_enable();

//$_SERVER['REQUEST_URI'] = '/?user-login.htm';
//$_SERVER['REQUEST_METHOD'] = 'POST';
//$_SERVER['HTTP_X_REQUESTED_WITH'] = 'xmlhttprequest';
//$_COOKIE['bbs_sid'] = 'e1d8c2790b9dd08267e6ea2595c3bc82';
//$postdata = 'email=admin&password=c4ca4238a0b923820dcc509a6f75849b';
//parse_str($postdata, $_POST);

// 0: Production mode; 1: Developer mode; 2: Plugin developement mode;
// 0: 线上模式; 1: 调试模式; 2: 插件开发模式;
!defined('DEBUG') AND define('DEBUG', 0);
define('APP_PATH', dirname(__FILE__).'/'); // __DIR__
!defined('ADMIN_PATH') AND define('ADMIN_PATH', APP_PATH.'admin/');
!defined('XIUNOPHP_PATH') AND define('XIUNOPHP_PATH', APP_PATH.'xiunophp/');

// !ini_get('zlib.output_compression') AND ob_start('ob_gzhandler');

//ob_start('ob_gzhandler');
$_SERVER['conf'] = $conf = (@include APP_PATH.'conf/conf.php') OR exit('<script>window.location="install/"</script>');

// 转换为绝对路径，防止被包含时出错。
substr($conf['log_path'], 0, 2) == './' AND $conf['log_path'] = APP_PATH.$conf['log_path']; 
substr($conf['tmp_path'], 0, 2) == './' AND $conf['tmp_path'] = APP_PATH.$conf['tmp_path']; 
substr($conf['upload_path'], 0, 2) == './' AND $conf['upload_path'] = APP_PATH.$conf['upload_path']; 

if(DEBUG > 1) {
	include XIUNOPHP_PATH.'xiunophp.php';
} else {
	include XIUNOPHP_PATH.'xiunophp.min.php';
}

// 测试数据库连接 / try to connect database
//db_connect() OR exit($errstr);

include APP_PATH.'model/plugin.func.php';

// 源码版本变更时自动同步版本号并清理旧 tmp 编译缓存，避免覆盖升级后版本滞后或旧缓存不匹配
!defined('XIUNO_CODE_VER') AND define('XIUNO_CODE_VER', '4.1.1');
$_xn_conf_ver = isset($conf['version']) ? (string)$conf['version'] : '';
$_xn_conf_sver = isset($conf['static_version']) ? (string)$conf['static_version'] : '';
$conf['version'] = XIUNO_CODE_VER;
$conf['static_version'] = '?'.XIUNO_CODE_VER;
$_SERVER['conf']['version'] = $conf['version'];
$_SERVER['conf']['static_version'] = $conf['static_version'];

$_xn_build_flag = $conf['tmp_path'].'build_'.XIUNO_CODE_VER.'.flag';
if(is_dir($conf['tmp_path']) && !is_file($_xn_build_flag)) {
	$_xn_lock_fp = @fopen($conf['tmp_path'].'upgrade.lock', 'c');
	$_xn_locked = ($_xn_lock_fp !== FALSE && @flock($_xn_lock_fp, LOCK_EX | LOCK_NB));
	if($_xn_locked || $_xn_lock_fp === FALSE) {
		foreach(array('*.php', '*.htm', 'build_*.flag') as $_xn_pat) {
			$_xn_old = glob($conf['tmp_path'].$_xn_pat);
			if(is_array($_xn_old)) {
				foreach($_xn_old as $_xn_f) {
					is_file($_xn_f) AND @unlink($_xn_f);
				}
			}
		}
		if(($_xn_conf_ver !== XIUNO_CODE_VER || $_xn_conf_sver !== '?'.XIUNO_CODE_VER) && is_writable(APP_PATH.'conf/conf.php')) {
			@file_replace_var(APP_PATH.'conf/conf.php', array(
				'version' => XIUNO_CODE_VER,
				'static_version' => '?'.XIUNO_CODE_VER,
			));
		}
		@file_put_contents($_xn_build_flag, XIUNO_CODE_VER);
	}
	if($_xn_lock_fp !== FALSE) {
		$_xn_locked AND @flock($_xn_lock_fp, LOCK_UN);
		@fclose($_xn_lock_fp);
	}
}
unset($_xn_conf_ver, $_xn_conf_sver, $_xn_build_flag, $_xn_lock_fp, $_xn_locked, $_xn_pat, $_xn_old, $_xn_f);

include _include(APP_PATH.'model.inc.php');
include _include(APP_PATH.'index.inc.php');

//file_put_contents((ini_get('xhprof.output_dir') ? : '/tmp') . '/' . uniqid() . '.xhprof.xhprof', serialize(xhprof_disable()));

?>
