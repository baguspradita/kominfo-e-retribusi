USE basefw_eretribusi;

-- Fix otoritas master data: group admin & superadmin belum punya akses action
-- ke modul md-pasar/md-rusunawa (sebelumnya hanya user 'admin' personal & group bisnis).
-- Konsisten dengan pola modul lain: admin & superadmin punya akses penuh.

INSERT INTO group_has_modules (group_id, module_id)
SELECT t.group_id, t.module_id FROM (
    SELECT 'admin' AS group_id, 'md-pasar' AS module_id
    UNION SELECT 'admin', 'md-rusunawa'
    UNION SELECT 'superadmin', 'md-pasar'
    UNION SELECT 'superadmin', 'md-rusunawa'
) t
WHERE NOT EXISTS (
    SELECT 1 FROM group_has_modules gm WHERE gm.group_id=t.group_id AND gm.module_id=t.module_id
);

INSERT INTO group_has_actions (group_id, module_id, action_id)
SELECT t.group_id, t.module_id, a.action_id
FROM (
    SELECT 'admin' AS group_id, 'md-pasar' AS module_id
    UNION SELECT 'admin', 'md-rusunawa'
    UNION SELECT 'superadmin', 'md-pasar'
    UNION SELECT 'superadmin', 'md-rusunawa'
) t
JOIN actions a ON a.module_id = t.module_id
WHERE NOT EXISTS (
    SELECT 1 FROM group_has_actions ga
    WHERE ga.group_id=t.group_id AND ga.module_id=t.module_id AND ga.action_id=a.action_id
);
