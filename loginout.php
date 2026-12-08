<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once dirname(__FILE__) . '/lib/server/class.os.php';
require_once dirname(__FILE__) . '/lib/Captcha.php';
require_once dirname(__FILE__) . '/lib/SettingsHelper.php';

const LOGIN_MAX_FAILED_DEFAULT = 3;
const LOGIN_LOCK_MINUTES_DEFAULT = 15;
function login_json_response($payload)
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload);
    exit;
}

function basefw_cookie_options($expire)
{
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);

    return array(
        'expires' => $expire,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    );
}

function basefw_set_cookie($name, $value, $expire)
{
    setcookie($name, $value, basefw_cookie_options($expire));
}

function basefw_clear_cookie($name)
{
    setcookie($name, '', basefw_cookie_options(time() - 3600));
}

if (isset($_GET['logout'])) {
    $os = new Os();
    $cookie_key = defined('COOKIE_KEY') ? COOKIE_KEY : 'PHPSESSID';
    $sessid = $_COOKIE[$cookie_key] ?? '';

    if ($sessid !== '') {
        $sql = "UPDATE sessions SET time_logout=NOW(), logout_status='logout' WHERE session_id=:sessid";
        $stmt = $os->conn->prepare($sql);
        $stmt->bindParam(':sessid', $sessid, PDO::PARAM_STR);
        $stmt->execute();
    }

    basefw_clear_cookie(COOKIE_KEY);
    basefw_clear_cookie(COOKIE_UID);
    basefw_clear_cookie(COOKIE_UNIT);
    login_json_response(array('success' => true, 'msg' => 'Logout Berhasil'));
}

$params = $_POST;
$username = isset($params['username']) ? trim($params['username']) : '';
$password = isset($params['password']) ? $params['password'] : '';

if ($username === '' || $password === '') {
    login_json_response(captcha_failure_response('Login gagal, User atau password masih kosong'));
}

$captchaCheck = validate_login_captcha($params);
if (!$captchaCheck['success']) {
    login_json_response(captcha_failure_response($captchaCheck['msg'] ?? 'Captcha harus diisi dan sesuai'));
}

$login_denied = login_denied(array('username' => $username));
if ($login_denied['denied']) {
    login_json_response(captcha_failure_response('Login denied, cobalah ~' . $login_denied['minute'] . ' menit lagi'));
}

$os = new Os();
$sql = 'SELECT password FROM users WHERE BINARY user_id=:username AND active=1';
$stmt = $os->conn->prepare($sql);
$stmt->bindParam(':username', $username, PDO::PARAM_STR);
$stmt->execute();
$data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$data || !password_matches($password, $data['password'], $username, $os)) {
    login_failed(array('username' => $username, 'password' => '[hidden]'));
    login_json_response(captcha_failure_response('Login Gagal, silahkan periksa Username dan Password'));
}

$ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
$user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
$session_id = bin2hex(random_bytes(32));
$sessionTimeout = SettingsHelper::getSessionIdleTimeoutSqlInterval();
$expire = time() + 60 * 60 * 24;
basefw_set_cookie(COOKIE_KEY, $session_id, $expire);
basefw_set_cookie(COOKIE_UID, $username, $expire);
$unitData = $os->getUserUnitData($username);
$cookieUnit = $unitData['id_unit_kerja'] === null ? '' : (string)$unitData['id_unit_kerja'];
basefw_set_cookie(COOKIE_UNIT, $cookieUnit, $expire);

$sql = "INSERT INTO sessions (username, session_id, user_id, id_unit_kerja, kode_unit_kerja, ip_address, user_agent, time_login, time_updated, time_logout)
        VALUES (:username, :session_id, :user_id, :id_unit_kerja, :kode_unit_kerja, :ip_address, :user_agent, NOW(), NOW(), ADDTIME(NOW(), :session_timeout))";
$stmt = $os->conn->prepare($sql);
$stmt->execute(array(
    ':username' => $username,
    ':session_id' => $session_id,
    ':user_id' => $username,
    ':id_unit_kerja' => $unitData['id_unit_kerja'],
    ':kode_unit_kerja' => $unitData['kode_unit_kerja'],
    ':ip_address' => $ip_address,
    ':user_agent' => $user_agent,
    ':session_timeout' => $sessionTimeout,
));

login_json_response(array('success' => true, 'msg' => 'Login Berhasil'));
function captcha_failure_response($msg) {
    $payload = array('success' => false, 'msg' => $msg);
    $captchaHtml = refresh_local_captcha();
    if ($captchaHtml !== '') {
        $payload['captcha_html'] = $captchaHtml;
    }

    return $payload;
}

function refresh_local_captcha() {
    $config = SettingsHelper::getCaptchaConfig();
    if (empty($config['enabled'])) {
        return '';
    }

    $provider = strtolower($config['provider'] ?? 'text');
    if ($provider === 'recaptcha') {
        return '';
    }

    if ($provider === 'math') {
        Captcha::reset_cek();
        return Captcha::html_math();
    }

    Captcha::reset();
    return Captcha::html();
}

function validate_login_captcha($params) {
    $config = SettingsHelper::getCaptchaConfig();
    if (!$config['enabled']) {
        return array('success' => true);
    }

    $provider = strtolower($config['provider']);
    if ($provider === 'recaptcha') {
        return SettingsHelper::validateRecaptcha($params['g-recaptcha-response'] ?? '');
    }

    $answer = trim($params['chaptcha'] ?? '');
    if ($provider === 'math') {
        $valid = Captcha::check_math($answer);
    } else {
        $valid = Captcha::check($answer);
    }

    if (!$valid) {
        return array('success' => false, 'msg' => 'Captcha harus diisi dan sesuai');
    }

    return array('success' => true);
}
function password_matches($plainPassword, $storedHash, $username, $os) {
    if (password_verify($plainPassword, $storedHash)) {
        if (password_needs_rehash($storedHash, PASSWORD_DEFAULT)) {
            update_password_hash($username, $plainPassword, $os);
        }
        return true;
    }

    if (preg_match('/^[a-f0-9]{32}$/i', $storedHash) && hash_equals(strtolower($storedHash), md5($plainPassword))) {
        update_password_hash($username, $plainPassword, $os);
        return true;
    }

    return false;
}

function update_password_hash($username, $plainPassword, $os) {
    $newHash = password_hash($plainPassword, PASSWORD_DEFAULT);
    $sql = 'UPDATE users SET password=:password WHERE user_id=:username';
    $stmt = $os->conn->prepare($sql);
    $stmt->execute(array(':password' => $newHash, ':username' => $username));
}

function login_denied($data) {
    $os = new Os();
    $maxFailed = SettingsHelper::getInt('login_max_failed_attempts', LOGIN_MAX_FAILED_DEFAULT, 1);
    $lockMinutes = SettingsHelper::getInt('login_lock_minutes', LOGIN_LOCK_MINUTES_DEFAULT, 1);
    $http_client_ip = $_SERVER['HTTP_CLIENT_IP'] ?? '';
    $http_x_forwarded_for = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '';
    $remote_addr = $_SERVER['REMOTE_ADDR'] ?? '';
    $http_user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';

    $query = "SELECT COUNT(*), TIMESTAMPDIFF(MINUTE, NOW(), DATE_ADD(MIN(datetime), INTERVAL " . $lockMinutes . " MINUTE))
        FROM log_login_failed
        WHERE http_client_ip=:http_client_ip
            AND http_x_forwarded_for=:http_x_forwarded_for
            AND remote_addr=:remote_addr
            AND http_user_agent=:http_user_agent
            AND datetime > DATE_SUB(NOW(), INTERVAL " . $lockMinutes . " MINUTE)";

    $stmt = $os->conn->prepare($query);
    $stmt->execute(array(
        ':http_client_ip' => $http_client_ip,
        ':http_x_forwarded_for' => $http_x_forwarded_for,
        ':remote_addr' => $remote_addr,
        ':http_user_agent' => $http_user_agent,
    ));
    $row = $stmt->fetch(PDO::FETCH_BOTH);

    if ($row && $row[0] >= $maxFailed) {
        return array('denied' => true, 'minute' => $row[1]);
    }

    return array('denied' => false);
}

function login_failed($data) {
    $os = new Os();
    $query = "INSERT INTO log_login_failed (id, datetime, username, password, http_client_ip, http_x_forwarded_for, remote_addr, http_user_agent)
        VALUES (NULL, NOW(), :username, :password, :http_client_ip, :http_x_forwarded_for, :remote_addr, :http_user_agent)";

    $stmt = $os->conn->prepare($query);
    $stmt->execute(array(
        ':username' => $data['username'],
        ':password' => $data['password'],
        ':http_client_ip' => $_SERVER['HTTP_CLIENT_IP'] ?? '',
        ':http_x_forwarded_for' => $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '',
        ':remote_addr' => $_SERVER['REMOTE_ADDR'] ?? '',
        ':http_user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
    ));
}


