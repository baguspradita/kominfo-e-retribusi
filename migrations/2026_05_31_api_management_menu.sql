INSERT INTO modules (module_id, module, name, description, menu, iconcls, icon, active, onmenu, onview)
VALUES
    ('api-registry', 'ApiRegistry', 'API Registry', 'Daftar endpoint API yang terdaftar pada basefw', '030;API Management/', 'network-chart', 'network-chart', 1, 1, 'tabpanel'),
    ('api-log', 'ApiLog', 'API Log', 'Monitoring akses dan response endpoint API', '030;API Management/', 'list-ul', 'list-ul', 1, 1, 'tabpanel')
ON DUPLICATE KEY UPDATE module = VALUES(module), name = VALUES(name), description = VALUES(description), menu = VALUES(menu), iconcls = VALUES(iconcls), icon = VALUES(icon), active = VALUES(active), onmenu = VALUES(onmenu), onview = VALUES(onview);

UPDATE modules
SET menu = '030;API Management/', name = 'API Client', description = 'Manajemen API key dan client API', iconcls = 'key', icon = 'key', active = 1, onmenu = 1, onview = 'tabpanel'
WHERE module_id = 'api-client';

INSERT INTO actions (module_id, action_id, `option`, `action`, description, log)
VALUES
    ('api-registry', 'registry_list', 'registry', 'list', 'Daftar endpoint API', 0),
    ('api-log', 'log_list', 'log', 'list', 'Daftar log akses API', 0),
    ('api-log', 'log_summary', 'log', 'summary', 'Ringkasan log akses API', 0)
ON DUPLICATE KEY UPDATE `option` = VALUES(`option`), `action` = VALUES(`action`), description = VALUES(description), log = VALUES(log);

INSERT INTO group_has_modules (group_id, module_id)
SELECT 'admin', 'api-registry'
WHERE NOT EXISTS (SELECT 1 FROM group_has_modules WHERE group_id = 'admin' AND module_id = 'api-registry');

INSERT INTO group_has_modules (group_id, module_id)
SELECT 'admin', 'api-log'
WHERE NOT EXISTS (SELECT 1 FROM group_has_modules WHERE group_id = 'admin' AND module_id = 'api-log');

INSERT INTO group_has_actions (group_id, module_id, action_id)
SELECT 'admin', a.module_id, a.action_id
FROM actions a
WHERE a.module_id IN ('api-registry', 'api-log')
  AND NOT EXISTS (
      SELECT 1 FROM group_has_actions gha
      WHERE gha.group_id = 'admin' AND gha.module_id = a.module_id AND gha.action_id = a.action_id
  );
