<?php

/*
	Xiuno BBS 4.0 插件：wenyinos 统一认证 安装
	admin/plugin-install-xn_sso.htm
*/

!defined('DEBUG') AND exit('Forbidden');

$kv = kv_get('xn_sso');
$kv = is_array($kv) ? $kv : array();
$kv += array(
	'api_url' => 'https://wenyinos.com/auth/api.php',
	'app_id'  => 'forum',
	'secret'  => '',
	'timeout' => 3,
);
kv_set('xn_sso', $kv);

// 幂等补建 bbs_user.sso_uid 列与唯一索引
global $db;
$tablepre = isset($db->tablepre) ? $db->tablepre : 'bbs_';
$col = db_sql_find_one("SHOW COLUMNS FROM `{$tablepre}user` LIKE 'sso_uid'");
if(empty($col)) {
	db_exec("ALTER TABLE `{$tablepre}user` ADD COLUMN `sso_uid` int(11) unsigned DEFAULT NULL, ADD UNIQUE KEY `sso_uid` (`sso_uid`)");
}

?>
