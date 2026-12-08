INSERT INTO actions (module_id, action_id, `option`, `action`, description, `log`)
VALUES
    ('settings-aplikasi', 'settings_list', 'settings', 'list', 'Daftar settings aplikasi', 0),
    ('settings-aplikasi', 'settings_add', 'settings', 'add', 'Tambah settings aplikasi', 1),
    ('settings-aplikasi', 'settings_update', 'settings', 'update', 'Update settings aplikasi', 1),
    ('settings-aplikasi', 'settings_listPrint', 'settings', 'listPrint', 'Daftar settings aplikasi untuk export', 0)
ON DUPLICATE KEY UPDATE
    `option` = VALUES(`option`),
    `action` = VALUES(`action`),
    description = VALUES(description),
    `log` = VALUES(`log`);

INSERT INTO group_has_actions (group_id, module_id, action_id)
SELECT 'admin', a.module_id, a.action_id
FROM actions a
WHERE a.module_id = 'settings-aplikasi'
  AND a.action_id IN ('settings_list', 'settings_add', 'settings_update', 'settings_listPrint')
  AND NOT EXISTS (
      SELECT 1
      FROM group_has_actions gha
      WHERE gha.group_id = 'admin'
        AND gha.module_id = a.module_id
        AND gha.action_id = a.action_id
  );
