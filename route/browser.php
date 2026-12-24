<?php

!defined('DEBUG') AND exit('Access Denied.');

$action = param(1);

if($action == 'download') {
	
	$type = param(2, 'chrome');
	if($type == 'chrome') {
		http_location('https://www.google.com/chrome/');
	} elseif($type == 'firefox') {
		http_location('https://www.mozilla.org/zh-CN/firefox/new/');
	} elseif($type == 'ie') {
		http_location('https://www.microsoft.com/edge');
	}
	
} else {

	include './view/htm/browser.htm';
}

?>