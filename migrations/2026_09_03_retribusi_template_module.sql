-- MODUL REFERENSI FASE 3 — pola standar migrasi modul retribusi (jangan diubah; copy sebagai template Fase 4)
-- Migration: 2026_09_03_retribusi_template_module.sql
-- Description: Register RetribusiTemplate module, actions, and RBAC for admin/superadmin

-- 1. Insert module (ON DUPLICATE KEY UPDATE untuk idempotensi)
INSERT INTO `modules` (
    `module_id`, `module`, `name`, `description`,
    `menu`, `iconcls`, `icon`, `active`, `onmenu`, `onview`
) VALUES (
    'retribusi-template', 'RetribusiTemplate', 'Template Modul Retribusi',
    'Modul referensi pola standar migrasi Fase 3 — gunakan sebagai template copy-paste untuk MDPasar, MDRusunawa, dll',
    '099;Developer/', 'bx bx-grid-alt', 'bx bx-grid-alt', 1, 1, 'tabpanel'
)
ON DUPLICATE KEY UPDATE
    `module` = VALUES(`module`),
    `name` = VALUES(`name`),
    `description` = VALUES(`description`),
    `menu` = VALUES(`menu`),
    `iconcls` = VALUES(`iconcls`),
    `icon` = VALUES(`icon`),
    `active` = VALUES(`active`),
    `onmenu` = VALUES(`onmenu`),
    `onview` = VALUES(`onview`);

-- 2. Insert actions
INSERT INTO `actions` (`module_id`, `action_id`, `option`, `action`, `description`, `log`) VALUES
('retribusi-template', 'template_list', 'template', 'list', 'Daftar data pasar (jsGrid)', 1),
('retribusi-template', 'template_detail', 'template', 'detail', 'Detail pasar (modal)', 1)
ON DUPLICATE KEY UPDATE
    `option` = VALUES(`option`),
    `action` = VALUES(`action`),
    `description` = VALUES(`description`),
    `log` = VALUES(`log`);

-- 3. Grant actions to group 'admin' (NOT EXISTS guard)
INSERT INTO `group_has_actions` (`group_id`, `module_id`, `action_id`)
SELECT 'admin', 'retribusi-template', 'template_list'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM `group_has_actions`
    WHERE `group_id` = 'admin' AND `module_id` = 'retribusi-template' AND `action_id` = 'template_list'
);

INSERT INTO `group_has_actions` (`group_id`, `module_id`, `action_id`)
SELECT 'admin', 'retribusi-template', 'template_detail'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM `group_has_actions`
    WHERE `group_id` = 'admin' AND `module_id` = 'retribusi-template' AND `action_id` = 'template_detail'
);

-- 4. Grant actions to group 'superadmin' (NOT EXISTS guard)
INSERT INTO `group_has_actions` (`group_id`, `module_id`, `action_id`)
SELECT 'superadmin', 'retribusi-template', 'template_list'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM `group_has_actions`
    WHERE `group_id` = 'superadmin' AND `module_id` = 'retribusi-template' AND `action_id` = 'template_list'
);

INSERT INTO `group_has_actions` (`group_id`, `module_id`, `action_id`)
SELECT 'superadmin', 'retribusi-template', 'template_detail'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM `group_has_actions`
    WHERE `group_id` = 'superadmin' AND `module_id` = 'retribusi-template' AND `action_id` = 'template_detail'
);

-- 5. Grant module access to admin & superadmin (NOT EXISTS guard)
INSERT INTO `group_has_modules` (`group_id`, `module_id`)
SELECT 'admin', 'retribusi-template'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM `group_has_modules`
    WHERE `group_id` = 'admin' AND `module_id` = 'retribusi-template'
);

INSERT INTO `group_has_modules` (`group_id`, `module_id`)
SELECT 'superadmin', 'retribusi-template'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM `group_has_modules`
    WHERE `group_id` = 'superadmin' AND `module_id` = 'retribusi-template'
);