INSERT INTO actions (module_id, action_id, `option`, `action`, description, `log`)
VALUES
    ('code-module', 'module_edit', 'module', 'edit', 'Edit data module', 1),
    ('code-module', 'action_edit', 'action', 'edit', 'Edit data action', 1),
    ('code-module', 'module_delete', 'module', 'delete', 'Nonaktif: hapus module dari CodeModule', 1),
    ('code-module', 'action_delete', 'action', 'delete', 'Nonaktif: hapus action dari CodeModule', 1)
ON DUPLICATE KEY UPDATE
    `option` = VALUES(`option`),
    `action` = VALUES(`action`),
    description = VALUES(description),
    `log` = VALUES(`log`);

INSERT INTO group_has_actions (group_id, module_id, action_id)
SELECT 'admin', a.module_id, a.action_id
FROM actions a
WHERE a.module_id = 'code-module'
  AND a.action_id IN ('module_edit', 'action_edit', 'module_delete', 'action_delete')
  AND NOT EXISTS (
      SELECT 1
      FROM group_has_actions gha
      WHERE gha.group_id = 'admin'
        AND gha.module_id = a.module_id
        AND gha.action_id = a.action_id
  );
