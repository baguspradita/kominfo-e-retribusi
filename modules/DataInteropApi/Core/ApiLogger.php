<?php
require_once dirname(dirname(dirname(__DIR__))) . '/lib/server/class.os.php';

class ApiLogger
{
    public static function log($request, $client, $response, $durationMs)
    {
        try {
            $os = new Os();
            $body = isset($response['body']) ? $response['body'] : array();
            $sql = 'INSERT INTO api_access_logs
                (client_id, request_id, route, http_method, ip_address, user_agent, http_status, response_status, duration_ms, request_hash, created_at)
                VALUES (:client_id, :request_id, :route, :http_method, :ip_address, :user_agent, :http_status, :response_status, :duration_ms, :request_hash, NOW())';
            $stmt = $os->conn->prepare($sql);
            $stmt->execute(array(
                ':client_id' => $client ? $client['id'] : null,
                ':request_id' => self::requestId($request),
                ':route' => $request->route(),
                ':http_method' => $request->method(),
                ':ip_address' => $request->ip(),
                ':user_agent' => substr($request->userAgent(), 0, 255),
                ':http_status' => isset($response['http_status']) ? (int)$response['http_status'] : 200,
                ':response_status' => isset($body['status']) ? $body['status'] : '',
                ':duration_ms' => (int)$durationMs,
                ':request_hash' => hash('sha256', $request->rawBody())
            ));
        } catch (Exception $e) {
            return;
        }
    }

    private static function requestId($request)
    {
        $requestId = $request->header('X-Request-Id', '');
        if ($requestId !== '') {
            return substr($requestId, 0, 80);
        }
        return bin2hex(random_bytes(12));
    }
}