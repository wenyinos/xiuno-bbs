<?php

/*
* Copyright (C) 2015 xiuno.com
*/

function form_radio_yes_no($name, $checked = 0) {
	$checked = intval($checked);
	return form_radio($name, array(1=>lang('yes'), 0=>lang('no')), $checked);
}

function form_radio($name, $arr, $checked = 0) {
	empty($arr) && $arr = array(lang('no'), lang('yes'));
	$s = '';
	$name_esc = htmlspecialchars((string)$name, ENT_QUOTES, 'UTF-8');

	foreach((array)$arr as $k=>$v) {
		$k_esc = htmlspecialchars((string)$k, ENT_QUOTES, 'UTF-8');
		$add = $k == $checked ? ' checked="checked"' : '';
		$s .= "<label class=\"custom-input custom-radio\"><input type=\"radio\" name=\"$name_esc\" value=\"$k_esc\"$add /> $v</label> &nbsp; \r\n";
	}
	return $s;
}

function form_checkbox($name, $checked = 0, $txt = '') {
	$name_esc = htmlspecialchars((string)$name, ENT_QUOTES, 'UTF-8');
	$add = $checked ? ' checked="checked"' : '';
	$s = "<label class=\"custom-input custom-checkbox\"><input type=\"checkbox\" name=\"$name_esc\" value=\"1\" $add /> $txt</label>";
	return $s;
}

/*
function form_multi_checkbox($name, $arr, $checked = array()) {
	$s = '';
	foreach($arr as $k=>$v) {
		$ischecked = in_array($k, $checked);
		$s .= form_checkbox($name, $ischecked, $v).' ';
	}
	return $s;
}
*/

function form_select($name, $arr, $checked = 0, $id = TRUE) {
	if(empty($arr)) return '';
	$name_esc = htmlspecialchars((string)$name, ENT_QUOTES, 'UTF-8');
	$id_esc = $id === TRUE ? $name_esc : ($id ? htmlspecialchars((string)$id, ENT_QUOTES, 'UTF-8') : '');
	$idadd = $id_esc !== '' ? "id=\"$id_esc\"" : '';
	$s = "<select name=\"$name_esc\" class=\"custom-select\" $idadd> \r\n";
	$s .= form_options($arr, $checked);
	$s .= "</select> \r\n";
	return $s;
}

function form_options($arr, $checked = 0) {
	$s = '';
	foreach((array)$arr as $k=>$v) {
		$k_esc = htmlspecialchars((string)$k, ENT_QUOTES, 'UTF-8');
		$add = $k == $checked ? ' selected="selected"' : '';
		$s .= "<option value=\"$k_esc\"$add>$v</option> \r\n";
	}
	return $s;
}

function form_text($name, $value, $width = FALSE, $holdplacer = '') {
	$style = '';
	if($width !== FALSE) {
		is_numeric($width) AND $width .= 'px';
		$width_esc = htmlspecialchars((string)$width, ENT_QUOTES, 'UTF-8');
		$style = " style=\"width: $width_esc\"";
	}
	$name_esc = htmlspecialchars((string)$name, ENT_QUOTES, 'UTF-8');
	$value_esc = htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
	$holdplacer_esc = htmlspecialchars((string)$holdplacer, ENT_QUOTES, 'UTF-8');
	$s = "<input type=\"text\" name=\"$name_esc\" id=\"$name_esc\" placeholder=\"$holdplacer_esc\" value=\"$value_esc\" class=\"form-control\"$style />";
	return $s;
}

function form_hidden($name, $value) {
	$name_esc = htmlspecialchars((string)$name, ENT_QUOTES, 'UTF-8');
	$value_esc = htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
	$s = "<input type=\"hidden\" name=\"$name_esc\" id=\"$name_esc\" value=\"$value_esc\" />";
	return $s;
}

function form_textarea($name, $value, $width = FALSE,  $height = FALSE) {
	$style = '';
	if($width !== FALSE) {
		is_numeric($width) AND $width .= 'px';
		is_numeric($height) AND $height .= 'px';
		$width_esc = htmlspecialchars((string)$width, ENT_QUOTES, 'UTF-8');
		$height_esc = htmlspecialchars((string)$height, ENT_QUOTES, 'UTF-8');
		$style = " style=\"width: $width_esc; height: $height_esc; \"";
	}
	$name_esc = htmlspecialchars((string)$name, ENT_QUOTES, 'UTF-8');
	$value_esc = htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
	$s = "<textarea name=\"$name_esc\" id=\"$name_esc\" class=\"form-control\" $style>$value_esc</textarea>";
	return $s;
}

function form_password($name, $value, $width = FALSE) {
	$style = '';
	if($width !== FALSE) {
		is_numeric($width) AND $width .= 'px';
		$width_esc = htmlspecialchars((string)$width, ENT_QUOTES, 'UTF-8');
		$style = " style=\"width: $width_esc\"";
	}
	$name_esc = htmlspecialchars((string)$name, ENT_QUOTES, 'UTF-8');
	$value_esc = htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
	$s = "<input type=\"password\" name=\"$name_esc\" id=\"$name_esc\" class=\"form-control\" value=\"$value_esc\" $style />";
	return $s;
}

function form_time($name, $value, $width = FALSE) {
	$style = '';
	if($width !== FALSE) {
		is_numeric($width) AND $width .= 'px';
		$width_esc = htmlspecialchars((string)$width, ENT_QUOTES, 'UTF-8');
		$style = " style=\"width: $width_esc\"";
	}
	$name_esc = htmlspecialchars((string)$name, ENT_QUOTES, 'UTF-8');
	$value_esc = htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
	$s = "<input type=\"text\" name=\"$name_esc\" id=\"$name_esc\" class=\"form-control\" value=\"$value_esc\" $style />";
	return $s;
}



/**用法

echo form_radio_yes_no('radio1', 0);
echo form_checkbox('aaa', array('无', '有'), 0);

echo form_radio_yes_no('aaa', 0);
echo form_radio('aaa', array('无', '有'), 0);
echo form_radio('aaa', array('a'=>'aaa', 'b'=>'bbb', 'c'=>'ccc', ), 'b');

echo form_select('aaa', array('a'=>'aaa', 'b'=>'bbb', 'c'=>'ccc', ), 'a');

*/

?>