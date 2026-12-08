<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once dirname(__FILE__) . '/lib/server/class.os.php';
require_once dirname(__FILE__) . '/lib/server/class.database.php';
require_once dirname(__FILE__) . '/lib/Captcha.php';
require_once dirname(__FILE__) . '/lib/SettingsHelper.php';

$os = new Os();
$db = new Database(true);
$title = 'E-Retribusi';
$captchaConfig = SettingsHelper::getCaptchaConfig();
$captcha_enabled = $captchaConfig['enabled'];
$captcha_type = $captchaConfig['provider'];
$captcha_site_key = $captchaConfig['site_key'];
$captcha_html = '';

if ($captcha_enabled) {
    if ($captcha_type === 'text') {
        Captcha::reset();
        $captcha_html = Captcha::html();
    } elseif ($captcha_type === 'math') {
        Captcha::reset_cek();
        $captcha_html = Captcha::html_math();
    }
}

if ($os->session_exist()) {
    header('location: ' . APP_INDEX);
    exit();
}

include_once PATH_TEMPLATE . 'login.php';