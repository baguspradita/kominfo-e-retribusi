<?php

class Security
{
    const CSRF_SESSION_KEY = 'basefw_csrf_token';
    const CSRF_HEADER = 'HTTP_X_CSRF_TOKEN';

    public static function sendHeaders()
    {
        if (headers_sent()) {
            return;
        }

        header('X-Frame-Options: SAMEORIGIN');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
        header('X-XSS-Protection: 0');

        if (self::isHttps()) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }

    public static function ensureSession()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public static function csrfToken()
    {
        self::ensureSession();
        if (empty($_SESSION[self::CSRF_SESSION_KEY])) {
            $_SESSION[self::CSRF_SESSION_KEY] = bin2hex(random_bytes(32));
        }

        return $_SESSION[self::CSRF_SESSION_KEY];
    }

    public static function verifyCsrf()
    {
        self::ensureSession();
        $expected = isset($_SESSION[self::CSRF_SESSION_KEY]) ? $_SESSION[self::CSRF_SESSION_KEY] : '';
        $provided = isset($_SERVER[self::CSRF_HEADER]) ? $_SERVER[self::CSRF_HEADER] : '';
        if ($provided === '' && isset($_POST['_csrf_token'])) {
            $provided = $_POST['_csrf_token'];
        }

        return $expected !== '' && $provided !== '' && hash_equals($expected, $provided);
    }

    public static function isUnsafeMethod()
    {
        $method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper($_SERVER['REQUEST_METHOD']) : 'GET';
        return in_array($method, array('POST', 'PUT', 'PATCH', 'DELETE'), true);
    }

    private static function isHttps()
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);
    }
}
