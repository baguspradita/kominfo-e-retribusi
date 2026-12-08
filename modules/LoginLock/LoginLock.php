<?php

require_once dirname(dirname(__DIR__)) . '/lib/SettingsHelper.php';

class LoginLock extends Database
{
    const DEFAULT_MAX_FAILED = 3;
    const DEFAULT_LOCK_MINUTES = 15;

    public function __construct()
    {
        parent::__construct();
    }

    public function lock_list()
    {
        $config = $this->getLockConfig();
        $sql = "SELECT
                    GROUP_CONCAT(DISTINCT username ORDER BY username SEPARATOR ', ') AS usernames,
                    http_client_ip,
                    http_x_forwarded_for,
                    remote_addr,
                    http_user_agent,
                    COUNT(*) AS attempt_count,
                    MIN(datetime) AS first_failed_at,
                    MAX(datetime) AS last_failed_at,
                    TIMESTAMPDIFF(MINUTE, NOW(), DATE_ADD(MIN(datetime), INTERVAL {$config['lock_minutes']} MINUTE)) AS wait_minutes,
                    CASE WHEN COUNT(*) >= {$config['max_failed']} THEN 1 ELSE 0 END AS locked
                FROM log_login_failed
                WHERE datetime > DATE_SUB(NOW(), INTERVAL {$config['lock_minutes']} MINUTE)
                GROUP BY http_client_ip, http_x_forwarded_for, remote_addr, http_user_agent
                ORDER BY locked DESC, last_failed_at DESC";
        $rows = $this->dbFwSelectAndReturnAll($sql, array(), true);

        echo json_encode(array(
            'success' => true,
            'result' => $rows ?: array(),
            'config' => $config
        ));
    }

    public function lock_reset()
    {
        $params = $this->normalizePayload(!empty($_POST) ? $_POST : $_GET);
        $data = $params['data'] ?? array();
        $keys = array('http_client_ip', 'http_x_forwarded_for', 'remote_addr', 'http_user_agent');

        foreach ($keys as $key) {
            if (!array_key_exists($key, $data)) {
                $data[$key] = '';
            }
        }

        if (trim($data['remote_addr']) === '' && trim($data['http_client_ip']) === '' && trim($data['http_x_forwarded_for']) === '') {
            $this->json(false, 'Alamat IP tidak ditemukan');
            return;
        }

        $sql = 'DELETE FROM log_login_failed
                WHERE COALESCE(http_client_ip, "") = COALESCE(:http_client_ip, "")
                  AND COALESCE(http_x_forwarded_for, "") = COALESCE(:http_x_forwarded_for, "")
                  AND COALESCE(remote_addr, "") = COALESCE(:remote_addr, "")
                  AND COALESCE(http_user_agent, "") = COALESCE(:http_user_agent, "")';
        echo $this->dbFwExecute($sql, $this->filterParams($data, $keys), 'Lock login berhasil direset');
    }

    public function lock_clearExpired()
    {
        $config = $this->getLockConfig();
        $sql = "DELETE FROM log_login_failed
                WHERE datetime <= DATE_SUB(NOW(), INTERVAL {$config['lock_minutes']} MINUTE)";
        echo $this->dbFwExecute($sql, array(), 'Log gagal login yang sudah expired berhasil dibersihkan');
    }

    private function getLockConfig()
    {
        return array(
            'max_failed' => SettingsHelper::getInt('login_max_failed_attempts', self::DEFAULT_MAX_FAILED, 1),
            'lock_minutes' => SettingsHelper::getInt('login_lock_minutes', self::DEFAULT_LOCK_MINUTES, 1)
        );
    }

    private function normalizePayload($params)
    {
        if (isset($params['data']) && is_array($params['data'])) {
            $isSerialized = isset($params['data'][0]) && is_array($params['data'][0]) && isset($params['data'][0]['name']);
            if ($isSerialized) {
                $data = array();
                foreach ($params['data'] as $row) {
                    $data[$row['name']] = $row['value'];
                }
                $params['data'] = $data;
            }
        }
        return $params;
    }

    private function filterParams($params, $keys)
    {
        $result = array();
        foreach ($keys as $key) {
            $result[$key] = $params[$key] ?? '';
        }
        return $result;
    }

    private function json($success, $msg)
    {
        echo json_encode(array('success' => $success, 'msg' => $msg));
    }
}
