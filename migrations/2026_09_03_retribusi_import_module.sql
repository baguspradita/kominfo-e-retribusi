-- Migration: 2026_09_03_retribusi_import_module.sql
-- Description: Register RetribusiImport module actions and RBAC for admin/superadmin
-- Module 'retribusi-import' already exists in modules table (registered previously)

-- 1. Insert actions for retribusi-import
INSERT INTO `actions` (`module_id`, `action_id`, `option`, `action`, `description`, `log`) VALUES
('retribusi-import', 'data_list', 'data', 'list', 'Daftar data retribusi umum (jsGrid)', 1),
('retribusi-import', 'upload_file', 'upload', 'file', 'Upload & import Excel retribusi', 1),
('retribusi-import', 'export_excel', 'export', 'excel', 'Export excel data retribusi umum', 1)
ON DUPLICATE KEY UPDATE
    `option` = VALUES(`option`),
    `action` = VALUES(`action`),
    `description` = VALUES(`description`),
    `log` = VALUES(`log`);

-- 2. Grant actions to group 'admin' (NOT EXISTS guard)
INSERT INTO `group_has_actions` (`group_id`, `module_id`, `action_id`)
SELECT 'admin', 'retribusi-import', 'data_list'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM `group_has_actions`
    WHERE `group_id` = 'admin' AND `module_id` = 'retribusi-import' AND `action_id` = 'data_list'
);

INSERT INTO `group_has_actions` (`group_id`, `module_id`, `action_id`)
SELECT 'admin', 'retribusi-import', 'upload_file'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM `group_has_actions`
    WHERE `group_id` = 'admin' AND `module_id` = 'retribusi-import' AND `action_id` = 'upload_file'
);

INSERT INTO `group_has_actions` (`group_id`, `module_id`, `action_id`)
SELECT 'admin', 'retribusi-import', 'export_excel'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM `group_has_actions`
    WHERE `group_id` = 'admin' AND `module_id` = 'retribusi-import' AND `action_id` = 'export_excel'
);

-- 3. Grant actions to group 'superadmin' (NOT EXISTS guard)
INSERT INTO `group_has_actions` (`group_id`, `module_id`, `action_id`)
SELECT 'superadmin', 'retribusi-import', 'data_list'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM `group_has_actions`
    WHERE `group_id` = 'superadmin' AND `module_id` = 'retribusi-import' AND `action_id` = 'data_list'
);

INSERT INTO `group_has_actions` (`group_id`, `module_id`, `action_id`)
SELECT 'superadmin', 'retribusi-import', 'upload_file'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM `group_has_actions`
    WHERE `group_id` = 'superadmin' AND `module_id` = 'retribusi-import' AND `action_id` = 'upload_file'
);

INSERT INTO `group_has_actions` (`group_id`, `module_id`, `action_id`)
SELECT 'superadmin', 'retribusi-import', 'export_excel'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM `group_has_actions`
    WHERE `group_id` = 'superadmin' AND `module_id` = 'retribusi-import' AND `action_id` = 'export_excel'
);

-- 4. Grant module access to admin & superadmin (NOT EXISTS guard) - already exists but safe to re-run
INSERT INTO `group_has_modules` (`group_id`, `module_id`)
SELECT 'admin', 'retribusi-import'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM `group_has_modules`
    WHERE `group_id` = 'admin' AND `module_id` = 'retribusi-import'
);

INSERT INTO `group_has_modules` (`group_id`, `module_id`)
SELECT 'superadmin', 'retribusi-import'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM `group_has_modules`
    WHERE `group_id` = 'superadmin' AND `module_id` = 'retribusi-import'
);