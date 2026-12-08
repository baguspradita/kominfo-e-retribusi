INSERT INTO modules (module_id, module, name, description, menu, iconcls, icon, active, onmenu, onview)
VALUES ('login-lock', 'LoginLock', 'Login Lock', 'Manajemen lock login akibat salah password berulang', '030;Administrator/', 'angle-double-right', 'lock', 1, 1, 'tabpanel')
ON DUPLICATE KEY UPDATE
    module = VALUES(module),
    name = VALUES(name),
    description = VALUES(description),
    menu = VALUES(menu),
    iconcls = VALUES(iconcls),
    icon = VALUES(icon),
    active = VALUES(active),
    onmenu = VALUES(onmenu),
    onview = VALUES(onview);

INSERT INTO actions (module_id, action_id, `option`, `action`, description, log)
VALUES
    ('login-lock', 'lock_list', 'lock', 'list', 'Daftar status lock login', 0),
    ('login-lock', 'lock_reset', 'lock', 'reset', 'Reset lock login user', 1),
    ('login-lock', 'lock_clearExpired', 'lock', 'clearExpired', 'Bersihkan log lock login expired', 1)
ON DUPLICATE KEY UPDATE
    `option` = VALUES(`option`),
    `action` = VALUES(`action`),
    description = VALUES(description),
    log = VALUES(log);

INSERT INTO group_has_modules (group_id, module_id)
SELECT 'admin', 'login-lock'
WHERE NOT EXISTS (
    SELECT 1 FROM group_has_modules
    WHERE group_id = 'admin' AND module_id = 'login-lock'
);

INSERT INTO group_has_actions (group_id, module_id, action_id)
SELECT 'admin', 'login-lock', 'lock_list'
WHERE NOT EXISTS (
    SELECT 1 FROM group_has_actions
    WHERE group_id = 'admin' AND module_id = 'login-lock' AND action_id = 'lock_list'
);

INSERT INTO group_has_actions (group_id, module_id, action_id)
SELECT 'admin', 'login-lock', 'lock_reset'
WHERE NOT EXISTS (
    SELECT 1 FROM group_has_actions
    WHERE group_id = 'admin' AND module_id = 'login-lock' AND action_id = 'lock_reset'
);

INSERT INTO group_has_actions (group_id, module_id, action_id)
SELECT 'admin', 'login-lock', 'lock_clearExpired'
WHERE NOT EXISTS (
    SELECT 1 FROM group_has_actions
    WHERE group_id = 'admin' AND module_id = 'login-lock' AND action_id = 'lock_clearExpired'
);
