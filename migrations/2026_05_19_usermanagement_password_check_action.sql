INSERT INTO actions (module_id, action_id, `option`, `action`, description, log)
VALUES ('usermanagement', 'user_checkPassword', 'user', 'checkPassword', 'Cek policy password user', 0)
ON DUPLICATE KEY UPDATE
    `option` = VALUES(`option`),
    `action` = VALUES(`action`),
    description = VALUES(description),
    log = VALUES(log);

INSERT INTO group_has_actions (group_id, module_id, action_id)
SELECT 'admin', 'usermanagement', 'user_checkPassword'
WHERE NOT EXISTS (
    SELECT 1
    FROM group_has_actions
    WHERE group_id = 'admin'
      AND module_id = 'usermanagement'
      AND action_id = 'user_checkPassword'
);
