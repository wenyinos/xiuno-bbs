<?php

// hook model_misc_start.php


/*
	url("thread-create-1.htm");
	根据 $conf['url_rewrite_on'] 设置，返回以下四种格式：
	?thread-create-1.htm
	thread-create-1.htm
	?/thread/create/1
	/thread/create/1
*/
function url($url, $extra = array()) {
	$conf = _SERVER('conf');
	!isset($conf['url_rewrite_on']) AND $conf['url_rewrite_on'] = 0;
	
	// hook model_url_start.php
	
	$r = $path = $query = '';
	if(strpos($url, '/') !== FALSE) {
		$path = substr($url, 0, strrpos($url, '/') + 1);
		$query = substr($url, strrpos($url, '/') + 1);
	} else {
		$path = '';
		$query = $url;
	}
	
	if($conf['url_rewrite_on'] == 0) {
		$r = $path . '?' . $query . '.htm';
	} elseif($conf['url_rewrite_on'] == 1) {
		$r = $path . $query . '.htm';
	} elseif($conf['url_rewrite_on'] == 2) {
		$r = $path . '?' . str_replace('-', '/', $query);
	} elseif($conf['url_rewrite_on'] == 3) {
		$r = $path . str_replace('-', '/', $query);
	}
	// 附加参数
	if($extra) {
		$args = http_build_query($extra);
		$sep = strpos($r, '?') === FALSE ? '?' : '&';
		$r .= $sep.$args;
	}
	
	// hook model_url_end.php
	
	return $r;
}


// 检测站点的运行级别
function check_runlevel() {
	global $conf, $method, $gid;
	// hook model_check_runlevel_start.php
	
	if($gid == 1) return;
	$param0 = param(0);
	$param1 = param(1);
	if($param0 == 'user' && in_array($param1, array('login', 'create', 'logout', 'sendinitpw', 'resetpw', 'resetpw_sendcode', 'resetpw_complete', 'synlogin'))) return;
	switch ($conf['runlevel']) {
		case 0: message(-1, $conf['runlevel_reason']); break;
		case 1: message(-1, lang('runlevel_reson_1')); break;
		case 2: ($gid == 0 || $method != 'GET') AND message(-1, lang('runlevel_reson_2')); break;
		case 3: $gid == 0 AND message(-1, lang('runlevel_reson_3')); break;
		case 4: $method != 'GET' AND message(-1, lang('runlevel_reson_4')); break;
		//case 5: break;
	}
	// hook model_check_runlevel_end.php
}

/*
	message(0, '登录成功');
	message(1, '密码错误');
	message(-1, '数据库连接失败');
	
	code:
		< 0 全局错误，比如：系统错误：数据库丢失连接/文件不可读写
		= 0 正确
		> 0 一般业务逻辑错误，可以定位到具体控件，比如：用户名为空/密码为空
*/
function message($code, $message, $extra = array()) {
	global $ajax, $header, $conf;
	
	$arr = $extra;
	$arr['code'] = $code.'';
	$arr['message'] = $message;
	$header['title'] = $conf['sitename'];
	
	// hook model_message_start.php
	
	// 防止 message 本身出现错误死循环
	static $called = FALSE;
	$called ? exit(xn_json_encode($arr)) : $called = TRUE;
	if($ajax) {
		echo xn_json_encode($arr);
	} else {
		if(IN_CMD) {
			if(is_array($message) || is_object($message)) {
				print_r($message);
			} else {
				echo $message;
			}
			exit;
		} else {
			if(defined('MESSAGE_HTM_PATH')) {
				include _include(MESSAGE_HTM_PATH);
			} else {
				include _include(APP_PATH."view/htm/message.htm");
			}
		}
	}
	// hook model_message_end.php
	exit;
}

// 上锁
function xn_lock_start($lockname = '', $life = 10) {
	global $conf, $time;
	$lockname = preg_replace('/[^a-zA-Z0-9_-]/', '', $lockname);
	$lockfile = $conf['tmp_path'].'lock_'.$lockname.'.lock';
	$fp = @fopen($lockfile, 'x');
	if($fp === FALSE && is_file($lockfile)) {
		// 大于 $life 秒，删除过期锁后重试一次
		if($time - @filemtime($lockfile) > $life) {
			xn_unlink($lockfile);
			$fp = @fopen($lockfile, 'x');
		}
	}
	if($fp === FALSE) return FALSE;
	fwrite($fp, (string)$time);
	fclose($fp);
	return TRUE;
}

// 删除锁
function xn_lock_end($lockname = '') {
	global $conf, $time;
	$lockname = preg_replace('/[^a-zA-Z0-9_-]/', '', $lockname);
	$lockfile = $conf['tmp_path'].'lock_'.$lockname.'.lock';
	xn_unlink($lockfile);
}

// 站点简介/版块公告等富文本白名单净化（无 DOMDocument 扩展时的正则降级）
function xn_sitebrief_safe_fallback($html) {
	$html = (string)$html;
	$html = preg_replace('#<(script|style|iframe|object|embed|svg|math)\b[^>]*>.*?</\1>#is', '', $html);
	$html = preg_replace('#<(script|style|iframe|object|embed|svg|math)\b[^>]*>#is', '', $html);
	$html = strip_tags($html, '<br><b><strong><i><em><u><p><a><span>');
	$html = preg_replace_callback('#<(/?)([a-z]+)(\s[^>]*)?>#i', function($m) {
		$closing = $m[1];
		$tag = strtolower($m[2]);
		$attrs = isset($m[3]) ? $m[3] : '';
		if($closing === '/') {
			return $tag === 'br' ? '' : '</'.$tag.'>';
		}
		if($tag !== 'a') {
			return '<'.$tag.'>';
		}
		$out_attrs = '';
		if($attrs !== '' && preg_match('#\bhref\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))#i', $attrs, $hm)) {
			$raw_href = $hm[1] !== '' ? $hm[1] : (isset($hm[2]) && $hm[2] !== '' ? $hm[2] : (isset($hm[3]) ? $hm[3] : ''));
			$decoded = html_entity_decode($raw_href, ENT_QUOTES | ENT_HTML5, 'UTF-8');
			$cleaned = preg_replace('/[\x00-\x20\x7f]+/', '', $decoded);
			if($cleaned !== '' && preg_match('~^(https?://|/|#|\./|\.\./)~i', $cleaned)) {
				$out_attrs .= ' href="'.htmlspecialchars($decoded, ENT_QUOTES, 'UTF-8').'"';
			}
		}
		if($attrs !== '' && preg_match('#\btarget\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))#i', $attrs, $tm)) {
			$raw_target = strtolower(trim($tm[1] !== '' ? $tm[1] : (isset($tm[2]) && $tm[2] !== '' ? $tm[2] : (isset($tm[3]) ? $tm[3] : ''))));
			if($raw_target === '_blank') {
				$out_attrs .= ' target="_blank" rel="noopener noreferrer"';
			} elseif($raw_target === '_self') {
				$out_attrs .= ' target="_self"';
			}
		}
		return '<a'.$out_attrs.'>';
	}, $html);
	return $html;
}

// 站点简介/版块公告等富文本白名单净化
function xn_sitebrief_safe($html) {
	if($html === '' || $html === NULL) return '';
	$html = (string)$html;
	$allowed_tags = array('br', 'b', 'strong', 'i', 'em', 'u', 'p', 'a', 'span');
	$drop_tags = array('script', 'style', 'iframe', 'object', 'embed', 'svg', 'math');

	if(!class_exists('DOMDocument') || !function_exists('libxml_use_internal_errors')) {
		return xn_sitebrief_safe_fallback($html);
	}

	$prev_errors = libxml_use_internal_errors(true);
	$dom = new DOMDocument('1.0', 'UTF-8');
	$wrapped = '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body><div id="__xn_safe_root__">'.$html.'</div></body></html>';
	$dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
	libxml_clear_errors();
	libxml_use_internal_errors($prev_errors);

	$root = $dom->getElementById('__xn_safe_root__');
	if(!$root) {
		return htmlspecialchars(strip_tags($html), ENT_QUOTES, 'UTF-8');
	}

	// 收集所有子孙元素节点，倒序处理避免 live NodeList 偏移
	$elements = array();
	$nodelist = $root->getElementsByTagName('*');
	foreach($nodelist as $el) {
		$elements[] = $el;
	}
	for($i = count($elements) - 1; $i >= 0; $i--) {
		$el = $elements[$i];
		$parent = $el->parentNode;
		if(!$parent) continue;
		$tag = strtolower($el->nodeName);

		if(in_array($tag, $drop_tags, true)) {
			$parent->removeChild($el);
			continue;
		}
		if(!in_array($tag, $allowed_tags, true)) {
			while($el->firstChild) {
				$parent->insertBefore($el->firstChild, $el);
			}
			$parent->removeChild($el);
			continue;
		}

		// 移除所有属性，仅 <a> 允许白名单 href 与 target
		$href = NULL;
		$target = NULL;
		if($tag === 'a') {
			if($el->hasAttribute('href')) {
				$raw_href = $el->getAttribute('href');
				$decoded = html_entity_decode($raw_href, ENT_QUOTES | ENT_HTML5, 'UTF-8');
				$cleaned = preg_replace('/[\x00-\x20\x7f]+/', '', $decoded);
				if($cleaned !== '' && preg_match('~^(https?://|/|#|\./|\.\./)~i', $cleaned)) {
					$href = $raw_href;
				}
			}
			if($el->hasAttribute('target')) {
				$raw_target = strtolower(trim($el->getAttribute('target')));
				if($raw_target === '_blank' || $raw_target === '_self') {
					$target = $raw_target;
				}
			}
		}

		while($el->attributes && $el->attributes->length > 0) {
			$el->removeAttributeNode($el->attributes->item(0));
		}

		if($tag === 'a') {
			if($href !== NULL) $el->setAttribute('href', $href);
			if($target !== NULL) {
				$el->setAttribute('target', $target);
				if($target === '_blank') {
					$el->setAttribute('rel', 'noopener noreferrer');
				}
			}
		}
	}

	$out = '';
	foreach($root->childNodes as $child) {
		$out .= $dom->saveHTML($child);
	}
	return $out;
}

// hook model_misc_end.php

?>