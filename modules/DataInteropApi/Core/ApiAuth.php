<?php
require_once dirname(dirname(dirname(__DIR__))) . '/lib/server/class.os.php';
require_once dirname(__FILE__) . '/ApiResponse.php';

class ApiAuth
{
    public static function authenticate($request, $routeKey)
    {
        $token = self::bearerToken($request);
        if ($token === '') {
            return array('ok' => false, 'response' => ApiResponse::error('API key tidak ditemukan', 'AUTH_REQUIRED', 401));
        }

        $os = new Os();
        $hash = hash('sha256', $token);
        $stmt = $os->conn->prepare('SELECT * FROM api_clients WHERE api_key_hash=:hash AND active=1 LIMIT 1');
        $stmt->execute(array(':hash' => $hash));
        $client = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$client) {
            return array('ok' => false, 'response' => ApiResponse::error('API key tidak valid', 'AUTH_INVALID', 401));
        }
        if (!self::ipAllowed($request->ip(), $client['allowed_ips'])) {
            return array('ok' => false, 'client' => $client, 'response' => ApiResponse::error('IP tidak diizinkan untuk client API ini', 'IP_DENIED', 403));
        }
        if (!self::routeAllowed($routeKey, $client['allowed_routes'])) {
            return array('ok' => false, 'client' => $client, 'response' => ApiResponse::error('Endpoint tidak diizinkan untuk client API ini', 'ROUTE_DENIED', 403));
        }
        if (!self::rateAllowed($os->conn, $client)) {
            return array('ok' => false, 'client' => $client, 'response' => ApiResponse::error('Rate limit API terlampaui', 'RATE_LIMIT', 429));
        }

        $upd = $os->conn->prepare('UPDATE api_clients SET last_used_at=NOW() WHERE id=:id');
        $upd->execute(array(':id' => $client['id']));
        return array('ok' => true, 'client' => $client);
    }

    private static function bearerToken($request)
    {
        $authorization = $request->header('Authorization', '');
        if ($authorization === '' && isset($_SERVER['HTTP_AUTHORIZATION'])) {
            $authorization = $_SERVER['HTTP_AUTHORIZATION'];
        }
        if (stripos($authorization, 'Bearer ') === 0) {
            return trim(substr($authorization, 7));
        }
        return '';
    }

    private static function ipAllowed($ip, $allowedIps)
    {
        $allowedIps = trim((string)$allowedIps);
        if ($allowedIps === '' || $allowedIps === '*') {
            return true;
        }
        return in_array($ip, array_map('trim', explode(',', $allowedIps)), true);
    }

    private static function routeAllowed($route, $allowedRoutes)
    {
        $allowedRoutes = trim((string)$allowedRoutes);
        if ($allowedRoutes === '' || $allowedRoutes === '*') {
            return true;
        }
        return in_array($route, array_map('trim', explode(',', $allowedRoutes)), true);
    }

    private static function rateAllowed($pdo, $client)
    {
        $limit = (int)$client['rate_limit_per_minute'];
        if ($limit <= 0) {
            return true;
        }
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM api_access_logs WHERE client_id=:client_id AND created_at >= DATE_SUB(NOW(), INTERVAL 1 MINUTE)');
        $stmt->execute(array(':client_id' => $client['id']));
        return ((int)$stmt->fetchColumn()) < $limit;
    }
}