INSERT INTO actions (module_id, action_id, `option`, `action`, description, log) VALUES
('crud-generator', 'generator_getModul', 'generator', 'getModul', 'Ambil daftar modul untuk generator', 0),
('crud-generator', 'generator_getTable', 'generator', 'getTable', 'Ambil daftar tabel untuk generator', 0),
('crud-generator', 'generator_generate', 'generator', 'generate', 'Generate file modul CRUD', 1)
ON DUPLICATE KEY UPDATE `option`=VALUES(`option`), `action`=VALUES(`action`), description=VALUES(description), log=VALUES(log);

INSERT INTO group_has_actions (group_id, module_id, action_id)
SELECT 'admin', a.module_id, a.action_id
FROM actions a
WHERE a.module_id='crud-generator' AND a.action_id IN ('generator_getModul', 'generator_getTable', 'generator_generate')
  AND NOT EXISTS (
    SELECT 1 FROM group_has_actions gha
    WHERE gha.group_id='admin' AND gha.module_id=a.module_id AND gha.action_id=a.action_id
  );