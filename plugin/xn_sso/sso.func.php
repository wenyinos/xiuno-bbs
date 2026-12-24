<?php
!defined('DEBUG') AND exit('Access Denied.');
// wenyinos 认证中心接入 · 函数库（由 hook/model_inc_end.php 载入）

// 插件配置（kv 存储；后台插件设置页维护）
function sso_config()
{
	static $conf = NULL;
	if($conf === NULL)
	{
		$kv = kv_get('xn_sso');
		$conf = array(
			'enabled' => isset($kv['enabled']) ? intval($kv['enabled']) : 1,
			'api_url' => isset($kv['api_url']) ? $kv['api_url'] : '',
			'app_id'  => isset($kv['app_id']) ? $kv['app_id'] : 'forum',
			'secret'  => isset($kv['secret']) ? $kv['secret'] : '',
			'timeout' => isset($kv['timeout']) ? intval($kv['timeout']) : 3,
			'login_url'  => isset($kv['login_url']) ? $kv['login_url'] : '',
			'logout_url' => isset($kv['logout_url']) ? $kv['logout_url'] : '',
		);
	}
	return $conf;
}

// 统一认证总开关：启用时登录/注册/退出/票据兑换全部走中心；禁用时恢复 BBS 原生行为
function sso_enabled()
{
	$conf = sso_config();
	return !empty($conf['enabled']);
}

// 安全重定向：仅允许非空且无换行符的 http/https URL
function sso_safe_redirect($url)
{
	$url = trim((string)$url);
	if($url === '' || strpos($url, "\r") !== FALSE || strpos($url, "\n") !== FALSE) return FALSE;
	if(filter_var($url, FILTER_VALIDATE_URL) === FALSE) return FALSE;
	$scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
	if($scheme !== 'http' && $scheme !== 'https') return FALSE;
	header('Location: ' . $url);
	exit;
}

// 调用中心 API；返回响应数组；不可达/异常返回 NULL（降级语义）
function sso_api($action, $data)
{
	$conf = sso_config();
	if(empty($conf['api_url']) || empty($conf['secret'])) return NULL;

	$body = json_encode(array('action' => $action, 'data' => $data), JSON_UNESCAPED_UNICODE);
	if($body === FALSE) return NULL;

	$timestamp = time();
	$nonce = bin2hex(random_bytes(16));
	$sign = hash_hmac('sha256', $conf['app_id'] . '|' . $action . '|' . md5($body) . '|' . $timestamp . '|' . $nonce, $conf['secret']);

	$headers = array(
		'Content-Type: application/json',
		'X-Wy-App: ' . $conf['app_id'],
		'X-Wy-Timestamp: ' . $timestamp,
		'X-Wy-Nonce: ' . $nonce,
		'X-Wy-Sign: ' . $sign,
	);

	$response = FALSE;
	if(function_exists('curl_init'))
	{
		$ch = curl_init($conf['api_url']);
		curl_setopt($ch, CURLOPT_POST, TRUE);
		curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
		curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
		curl_setopt($ch, CURLOPT_TIMEOUT, $conf['timeout']);
		curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $conf['timeout']);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, TRUE);
		curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
		curl_setopt($ch, CURLOPT_FOLLOWLOCATION, FALSE);
		curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTP | CURLPROTO_HTTPS);
		$response = curl_exec($ch);
		$errno = curl_errno($ch);
		PHP_VERSION_ID < 80000 AND curl_close($ch);
		if($errno !== 0 || $response === FALSE) return NULL;
	}
	else
	{
		$ctx = stream_context_create(array(
			'http' => array(
				'method' => 'POST',
				'header' => implode("\r\n", $headers),
				'content' => $body,
				'timeout' => $conf['timeout'],
				'ignore_errors' => TRUE,
				'follow_location' => 0,
			),
			'ssl' => array(
				'verify_peer' => true,
				'verify_peer_name' => true,
			),
		));
		$response = @file_get_contents($conf['api_url'], FALSE, $ctx);
		if($response === FALSE) return NULL;
	}

	$result = xn_json_decode($response);
	if(empty($result)) return NULL;
	return $result;
}

// 中心用户 → 本地 upsert；返回本地 uid 或 0
// $password_md5：本次登录的 md5(明文)（仅 verify 场景携带；ticket 场景为空）
function sso_upsert_user($data, $password_md5 = '')
{
	global $longip, $time;

	$username = isset($data['username']) ? trim($data['username']) : '';
	if($username === '') return 0;

	$sso_uid = isset($data['uid']) ? intval($data['uid']) : 0;
	$bbs_gid = isset($data['bbs_gid']) ? intval($data['bbs_gid']) : 0;
	$email = isset($data['email']) ? trim($data['email']) : '';
	$realname = isset($data['realname']) ? trim($data['realname']) : '';

	$user = $sso_uid > 0 ? db_find_one('user', array('sso_uid' => $sso_uid)) : NULL;
	if(empty($user)) $user = user_read_by_username($username);

	if(empty($user))
	{
		// 邮箱防御：为空或已被占用则不写入
		if($email === '' || user_read_by_email($email)) $email = '';

		$salt = xn_rand(16);
		// ticket 场景无密码：生成不可猜测占位（本地密码路径不可用，须依赖中心）
		$password = $password_md5 !== '' ? md5($password_md5 . $salt) : md5(bin2hex(random_bytes(32)) . $salt);

		$arr = array(
			'sso_uid' => ($sso_uid > 0 ? $sso_uid : NULL),
			'username' => $username,
			'email' => $email,
			'password' => $password,
			'salt' => $salt,
			'gid' => $bbs_gid > 0 ? $bbs_gid : 101,
			'realname' => $realname,
			'create_ip' => $longip,
			'create_date' => $time,
			'logins' => 0,
			'login_date' => $time,
			'login_ip' => $longip,
		);
		$uid = user_create($arr);
		return $uid === FALSE ? 0 : intval($uid);
	}

	$uid = intval($user['uid']);
	$update = array();

	// 历史账号按 username 命中时回填 sso_uid
	if($sso_uid > 0 && empty($user['sso_uid'])) $update['sso_uid'] = $sso_uid;

	// 密码同步（仅 verify 场景携带 md5(明文) 时）
	if($password_md5 !== '') $update['password'] = md5($password_md5 . $user['salt']);

	// gid 下发：管理类组（<100）由中心权威；本地管理组在中心降级为普通组（>=100）时强制回收
	$local_gid = intval($user['gid']);
	if($bbs_gid > 0 && $bbs_gid < 100 && $local_gid != $bbs_gid)
	{
		$update['gid'] = $bbs_gid;
	}
	elseif($local_gid > 0 && $local_gid < 100 && $bbs_gid >= 100)
	{
		$update['gid'] = $bbs_gid;
	}

	// 中心权威回传：昵称/邮箱以中心为准同步到本地（邮箱查重防撞唯一键；realname 列宽 16 截断）
	$user_realname = isset($user['realname']) ? $user['realname'] : '';
	$user_email = isset($user['email']) ? $user['email'] : '';
	if($realname !== '' && $realname !== $user_realname) $update['realname'] = mb_substr($realname, 0, 16);
	if($email !== '' && $email !== $user_email)
	{
		$occupied = user_read_by_email($email);
		if(empty($occupied) || intval($occupied['uid']) === $uid) $update['email'] = $email;
	}

	// 基本资料回传（手机号/QQ 非空才覆盖；列宽截断）
	$mobile = isset($data['mobile']) ? trim($data['mobile']) : '';
	$qq = isset($data['qq']) ? trim($data['qq']) : '';
	$user_mobile = isset($user['mobile']) ? $user['mobile'] : '';
	$user_qq = isset($user['qq']) ? $user['qq'] : '';
	if($mobile !== '' && $mobile !== $user_mobile) $update['mobile'] = substr($mobile, 0, 11);
	if($qq !== '' && $qq !== $user_qq) $update['qq'] = substr($qq, 0, 15);

	if($update)
	{
		user_update($uid, $update);
		if(isset($update['gid'])) user_read_cache_delete($uid);
	}
	return $uid;
}
