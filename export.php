<?php

require_once( dirname(__FILE__) . "/lib/server/class.os.php");
require_once( dirname(__FILE__) . "/lib/server/class.database.php");

$os = new Os();

$params = empty($_GET) ? $_POST : $_GET;

function basefw_export_json_error($msg)
{
	die(json_encode(array('success' => false, 'msg' => $msg)));
}

function basefw_export_safe_module_class($module)
{
	$module = (string)$module;
	if (!preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $module)) {
		return '';
	}
	return $module;
}

function basefw_export_module_file($module)
{
	$module = basefw_export_safe_module_class($module);
	if ($module === '') {
		return '';
	}

	$modulesDir = realpath(dirname(__FILE__) . '/modules');
	$candidate = realpath($modulesDir . DIRECTORY_SEPARATOR . $module . DIRECTORY_SEPARATOR . $module . '.php');
	if ($modulesDir === false || $candidate === false) {
		return '';
	}

	$modulesDir = rtrim($modulesDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
	return strpos($candidate, $modulesDir) === 0 ? $candidate : '';
}

function basefw_export_public_action_allowed($action)
{
	return in_array($action, array('list', 'detail', 'listPrint', 'pdf'), true);
}

if(!isset($params['html2pdf'])) {
	$id_export = isset($params['id_export'])? $params['id_export'] : '';
	if($id_export === '') die('Maaf, parameter kosong dilarang masuk');
	$session = $os->getSessionId();

	$sql = "SELECT json_data FROM tm_export where id_export=:id AND session=:session";
	$sth = $os->conn->prepare($sql);
	$sth->bindParam(':id',$id_export,PDO::PARAM_STR);
	$sth->bindParam(':session',$session,PDO::PARAM_STR);
	if($sth->execute()) {
	$json_data = $sth->fetchColumn();
	if(!$json_data) die('Tidak ada object data yang dicari..');
	$params = json_decode($json_data,true);
	$params['output'] = 'tmpfile';
	$_GET = $params;
	} else {
	die('Gagal mengambil export parameter');
	}
} else {
	if (!Security::verifyCsrf()) {
		basefw_export_json_error('Token keamanan tidak valid, silahkan refresh halaman');
	}
	parse_str($_POST['params'],$params);
	$_GET = $params; // $_GET digunakan di class.html2pdf.php
}

$Module = isset($params["Module"]) ? basefw_export_safe_module_class($params["Module"]) : '';
$option = isset($params["option"]) ? (string)$params["option"] : '';
$action = isset($params["action"]) ? (string)$params["action"] : '';
if ($Module === '' || $option === '' || $action === '') {
	basefw_export_json_error('Parameter export tidak valid');
}
if (!preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $option) || !preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $action)) {
	basefw_export_json_error('Parameter export tidak valid');
}

$mod = $os->getModuleId(strtolower($Module));
if (!$mod) {
	basefw_export_json_error('Module export tidak terdaftar');
}
$moduleFile = basefw_export_module_file($Module);
if ($moduleFile === '') {
	basefw_export_json_error('File module export tidak valid atau tidak ditemukan');
}
require_once($moduleFile);

if (class_exists($Module)) {
	$obj = new $Module;
	$method = $option . "_$action";
	if (method_exists($obj, $method)) {
		// cek otoritas
		$skipped = ($option === 'PUBLIC');
		if ($skipped && !basefw_export_public_action_allowed($action)) {
			basefw_export_json_error('Aksi export publik tidak diizinkan');
		}

		$act = $os->getAction($mod, $method);
		if(!$act){
            $act = array();
            $act['log'] = 0;
        }

		if ((count($act) > 0) || $skipped) {
			if ( $os->isAllowed($mod, $method) || $skipped) {
				$obj->$method();
				//Simpan ke log aktivitas
				if ($act['log'] == 1) {
					if (!$skipped) {
						$data_log = "";
						$params = isset($_GET) ? $_GET : $_POST;
						$data_log = json_encode($params);
						$os->logActivity($mod, $method, $data_log);
					}
				}
				//////////////
			} else {
				die('{"success" : false, "msg":"Anda tidak diperbolehkan melakukan akses '.$act['description'].'"}');
			}
		} else {
			die('{"success" : false,"msg":"Aksi '.$method.' di module '.$mod.' belum terdaftar di server"}');
		}
	} else {
		die('{"success" : false,"msg":"The method does not exist."}');
	}
} else {
	die('{"success" : false, "msg":"Module tidak ada"}');
}
