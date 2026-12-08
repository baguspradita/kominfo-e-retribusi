CREATE TABLE IF NOT EXISTS api_clients (
    id INT NOT NULL AUTO_INCREMENT,
    client_name VARCHAR(150) NOT NULL,
    api_key_prefix VARCHAR(40) NOT NULL,
    api_key_hash CHAR(64) NOT NULL,
    allowed_ips TEXT NULL,
    allowed_routes TEXT NULL,
    rate_limit_per_minute INT NOT NULL DEFAULT 60,
    active TINYINT(1) NOT NULL DEFAULT 1,
    last_used_at DATETIME NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY api_clients_key_hash_unique (api_key_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS api_access_logs (
    id BIGINT NOT NULL AUTO_INCREMENT,
    client_id INT NULL,
    request_id VARCHAR(80) NULL,
    route VARCHAR(190) NOT NULL,
    http_method VARCHAR(10) NOT NULL,
    ip_address VARCHAR(80) NULL,
    user_agent VARCHAR(255) NULL,
    http_status INT NULL,
    response_status VARCHAR(40) NULL,
    duration_ms INT NULL,
    request_hash CHAR(64) NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY api_access_logs_client_created_idx (client_id, created_at),
    KEY api_access_logs_route_created_idx (route, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO modules (module_id, module, name, description, menu, iconcls, icon, active, onmenu, onview)
VALUES ('api-client', 'ApiClient', 'API Client', 'Manajemen API key dan log akses API', '025;Developer/', 'key', 'key', 1, 1, 'tabpanel')
ON DUPLICATE KEY UPDATE module = VALUES(module), name = VALUES(name), description = VALUES(description), menu = VALUES(menu), iconcls = VALUES(iconcls), icon = VALUES(icon), active = VALUES(active), onmenu = VALUES(onmenu), onview = VALUES(onview);

INSERT INTO actions (module_id, action_id, `option`, `action`, description, log)
VALUES
    ('api-client', 'client_list', 'client', 'list', 'Daftar API client', 0),
    ('api-client', 'client_create', 'client', 'create', 'Tambah API client dan generate key', 1),
    ('api-client', 'client_update', 'client', 'update', 'Update API client', 1),
    ('api-client', 'client_regenerate', 'client', 'regenerate', 'Regenerate API key client', 1),
    ('api-client', 'log_list', 'log', 'list', 'Daftar log akses API', 0)
ON DUPLICATE KEY UPDATE `option` = VALUES(`option`), `action` = VALUES(`action`), description = VALUES(description), log = VALUES(log);

INSERT INTO group_has_modules (group_id, module_id)
SELECT 'admin', 'api-client'
WHERE NOT EXISTS (SELECT 1 FROM group_has_modules WHERE group_id = 'admin' AND module_id = 'api-client');

INSERT INTO group_has_actions (group_id, module_id, action_id)
SELECT 'admin', 'api-client', a.action_id
FROM actions a
WHERE a.module_id = 'api-client'
  AND NOT EXISTS (
      SELECT 1 FROM group_has_actions gha
      WHERE gha.group_id = 'admin' AND gha.module_id = 'api-client' AND gha.action_id = a.action_id
  );