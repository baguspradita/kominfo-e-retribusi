<?php
require_once dirname(__FILE__) . '/lib/server/class.os.php';
require_once dirname(__FILE__) . '/lib/server/class.database.php';
require_once dirname(__FILE__) . '/lib/SettingsHelper.php';
require_once dirname(__FILE__) . '/public/routes.php';

$os = new Os();

if (!SettingsHelper::isPublicFrontEnabled()) {
    require dirname(__FILE__) . '/login.php';
    exit();
}

$opd = array('kode_unit_kerja' => '', 'unit_kerja' => '');

if ($os->session_exist() && method_exists($os, 'getUserUnit')) {
    $userUnit = $os->getUserUnit();
    if (is_array($userUnit)) {
        $opd = array_merge($opd, $userUnit);
    }
}

function resolve_public_route_from_request()
{
    $requestPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $requestPath = trim(str_replace('\\', '/', $requestPath), '/');
    $scriptDir = trim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
    $scriptName = basename($_SERVER['SCRIPT_NAME']);

    if ($scriptDir !== '' && strpos($requestPath, $scriptDir) === 0) {
        $requestPath = trim(substr($requestPath, strlen($scriptDir)), '/');
    }

    if ($requestPath === $scriptName) {
        $requestPath = '';
    }

    if ($requestPath === '' && isset($_GET['page'])) {
        $requestPath = $_GET['page'];
    }

    return $requestPath;
}

$route = resolve_public_route_from_request();
$routeInfo = public_resolve_route($route);
$page = basename($routeInfo['view'], '.php');
$contentView = dirname(__FILE__) . '/' . $routeInfo['view'];
$pageScript = isset($routeInfo['script']) ? $routeInfo['script'] : '';
$routeParams = isset($routeInfo['params']) ? $routeInfo['params'] : array();
$scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
$publicBasePath = ($scriptDir === '' || $scriptDir === '.') ? '/' : $scriptDir . '/';

include PUBLIC_TEMPLATE . 'template.php';
