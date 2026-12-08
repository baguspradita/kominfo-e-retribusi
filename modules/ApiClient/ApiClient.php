<?php
class ApiClient extends Database
{
    public function __construct()
    {
        parent::__construct();
    }

    public function client_list()
    {
        $sql = 'SELECT id, client_name, api_key_prefix, allowed_ips, allowed_routes, rate_limit_per_minute, active, last_used_at, created_at, updated_at
                FROM api_clients ORDER BY id DESC';
        $rows = $this->dbFwSelectAndReturnAll($sql, array(), true);
        echo json_encode(array('success' => true, 'result' => $rows ?: array()));
    }

    public function client_create()
    {
        $params = $this->payload();
        $name = trim($params['client_name'] ?? '');
        if ($name === '') {
            $this->json(false, 'Nama client wajib diisi');
            return;
        }

        $key = $this->generateKey();
        $sql = 'INSERT INTO api_clients (client_name, api_key_prefix, api_key_hash, allowed_ips, allowed_routes, rate_limit_per_minute, active, created_at, updated_at)
                VALUES (:client_name, :api_key_prefix, :api_key_hash, :allowed_ips, :allowed_routes, :rate_limit, :active, NOW(), NOW())';
        $stmt = $this->dbFw->prepare($sql);
        $stmt->execute(array(
            ':client_name' => $name,
            ':api_key_prefix' => substr($key, 0, 18),
            ':api_key_hash' => hash('sha256', $key),
            ':allowed_ips' => trim($params['allowed_ips'] ?? ''),
            ':allowed_routes' => trim($params['allowed_routes'] ?? '*'),
            ':rate_limit' => max(0, (int)($params['rate_limit_per_minute'] ?? 60)),
            ':active' => isset($params['active']) ? (int)$params['active'] : 1
        ));

        echo json_encode(array('success' => true, 'msg' => 'API client berhasil dibuat. Simpan key ini karena hanya ditampilkan sekali.', 'api_key' => $key));
    }

    public function client_update()
    {
        $params = $this->payload();
        $id = (int)($params['id'] ?? 0);
        if ($id <= 0) {
            $this->json(false, 'ID client tidak valid');
            return;
        }

        $sql = 'UPDATE api_clients SET client_name=:client_name, allowed_ips=:allowed_ips, allowed_routes=:allowed_routes,
                    rate_limit_per_minute=:rate_limit, active=:active, updated_at=NOW()
                WHERE id=:id';
        $stmt = $this->dbFw->prepare($sql);
        $stmt->execute(array(
            ':id' => $id,
            ':client_name' => trim($params['client_name'] ?? ''),
            ':allowed_ips' => trim($params['allowed_ips'] ?? ''),
            ':allowed_routes' => trim($params['allowed_routes'] ?? '*'),
            ':rate_limit' => max(0, (int)($params['rate_limit_per_minute'] ?? 60)),
            ':active' => isset($params['active']) ? (int)$params['active'] : 0
        ));
        $this->json(true, 'API client berhasil diupdate');
    }

    public function client_regenerate()
    {
        $params = $this->payload();
        $id = (int)($params['id'] ?? 0);
        if ($id <= 0) {
            $this->json(false, 'ID client tidak valid');
            return;
        }

        $key = $this->generateKey();
        $sql = 'UPDATE api_clients SET api_key_prefix=:prefix, api_key_hash=:hash, updated_at=NOW() WHERE id=:id';
        $stmt = $this->dbFw->prepare($sql);
        $stmt->execute(array(':id' => $id, ':prefix' => substr($key, 0, 18), ':hash' => hash('sha256', $key)));
        echo json_encode(array('success' => true, 'msg' => 'API key baru berhasil dibuat. Simpan key ini karena hanya ditampilkan sekali.', 'api_key' => $key));
    }

    public function log_list()
    {
        $sql = 'SELECT l.id, l.route, l.http_method, l.ip_address, l.http_status, l.response_status, l.duration_ms, l.created_at,
                       c.client_name
                FROM api_access_logs l
                LEFT JOIN api_clients c ON c.id = l.client_id
                ORDER BY l.id DESC LIMIT 100';
        $rows = $this->dbFwSelectAndReturnAll($sql, array(), true);
        echo json_encode(array('success' => true, 'result' => $rows ?: array()));
    }

    private function payload()
    {
        $params = isset($_POST) && !empty($_POST) ? $_POST : $_GET;
        if (isset($params['data']) && is_array($params['data'])) {
            return $params['data'];
        }
        return $params;
    }

    private function generateKey()
    {
        return 'bfw_live_' . bin2hex(random_bytes(24));
    }

    private function json($success, $msg)
    {
        echo json_encode(array('success' => $success, 'msg' => $msg));
    }
}