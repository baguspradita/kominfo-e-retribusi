<?php
class ApiLog extends Database
{
    public function __construct()
    {
        parent::__construct();
    }

    public function log_list()
    {
        $sql = 'SELECT l.id, l.route, l.http_method, l.ip_address, l.user_agent, l.http_status, l.response_status,
                       l.duration_ms, l.request_hash, l.created_at, c.client_name
                FROM api_access_logs l
                LEFT JOIN api_clients c ON c.id = l.client_id
                ORDER BY l.id DESC LIMIT 300';
        $rows = $this->dbFwSelectAndReturnAll($sql, array(), true);
        echo json_encode(array('success' => true, 'result' => $rows ?: array()));
    }

    public function log_summary()
    {
        $sql = 'SELECT
                    COUNT(*) AS total_request,
                    SUM(CASE WHEN http_status BETWEEN 200 AND 299 THEN 1 ELSE 0 END) AS total_success,
                    SUM(CASE WHEN http_status < 200 OR http_status >= 300 OR http_status IS NULL THEN 1 ELSE 0 END) AS total_error,
                    ROUND(AVG(duration_ms), 0) AS avg_duration
                FROM api_access_logs
                WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)';
        $rows = $this->dbFwSelectAndReturnAll($sql, array(), true);
        echo json_encode(array('success' => true, 'result' => isset($rows[0]) ? $rows[0] : array()));
    }
}
