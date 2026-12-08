-- Migration: 2026_09_03_md_retribusi_table_module.sql
-- Description: Create md_retribusi table and register MDRertibusi module with actions and RBAC
-- Struktur tabel md_retribusi tidak ada di file SQL sumber maupun DB; dibuat berdasarkan referensi kode MDRertibusi.php (kolom id, retribusi).
-- PERLU VERIFIKASI dengan DB produksi.

USE basefw_eretribusi;

-- 1. Create md_retribusi table (id tanpa auto_increment, konsisten dengan gaya §11; isi manual MAX+1)
CREATE TABLE IF NOT EXISTS `md_retribusi` (
    `id` BIGINT NOT NULL,
    `retribusi` VARCHAR(255) NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Insert module md-retribusi
INSERT INTO `modules` (
    `module_id`, `module`, `name`, `description`,
    `menu`, `iconcls`, `icon`, `active`, `onmenu`, `onview`
) VALUES (
    'md-retribusi', 'MDRertibusi', 'Data Retribusi',
    'Master data jenis retribusi',
    '020;Master Data/', 'bx bx-database', 'bx bx-database', 1, 1, 'tabpanel'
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

-- 3. Insert actions (data_list, save_data, delete_data - nama method lama agar cocok actions yg sudah ada)
INSERT INTO `actions` (`module_id`, `action_id`, `option`, `action`, `description`, `log`) VALUES
('md-retribusi', 'data_list', 'data', 'list', 'Daftar data retribusi (jsGrid)', 1),
('md-retribusi', 'save_data', 'save', 'data', 'Simpan data retribusi (insert/update)', 1),
('md-retribusi', 'delete_data', 'delete', 'data', 'Hapus data retribusi', 1)
ON DUPLICATE KEY UPDATE
    `option` = VALUES(`option`),
    `action` = VALUES(`action`),
    `description` = VALUES(`description`),
    `log` = VALUES(`log`);

-- 4. Grant actions to group 'admin' (NOT EXISTS guard)
INSERT INTO `group_has_actions` (`group_id`, `module_id`, `action_id`)
SELECT 'admin', 'md-retribusi', 'data_list'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM `group_has_actions`
    WHERE `group_id` = 'admin' AND `module_id` = 'md-retribusi' AND `action_id` = 'data_list'
);

INSERT INTO `group_has_actions` (`group_id`, `module_id`, `action_id`)
SELECT 'admin', 'md-retribusi', 'save_data'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM `group_has_actions`
    WHERE `group_id` = 'admin' AND `module_id` = 'md-retribusi' AND `action_id` = 'save_data'
);

INSERT INTO `group_has_actions` (`group_id`, `module_id`, `action_id`)
SELECT 'admin', 'md-retribusi', 'delete_data'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM `group_has_actions`
    WHERE `group_id` = 'admin' AND `module_id` = 'md-retribusi' AND `action_id` = 'delete_data'
);

-- 5. Grant actions to group 'superadmin' (NOT EXISTS guard)
INSERT INTO `group_has_actions` (`group_id`, `module_id`, `action_id`)
SELECT 'superadmin', 'md-retribusi', 'data_list'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM `group_has_actions`
    WHERE `group_id` = 'superadmin' AND `module_id` = 'md-retribusi' AND `action_id` = 'data_list'
);

INSERT INTO `group_has_actions` (`group_id`, `module_id`, `action_id`)
SELECT 'superadmin', 'md-retribusi', 'save_data'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM `group_has_actions`
    WHERE `group_id` = 'superadmin' AND `module_id` = 'md-retribusi' AND `action_id` = 'save_data'
);

INSERT INTO `group_has_actions` (`group_id`, `module_id`, `action_id`)
SELECT 'superadmin', 'md-retribusi', 'delete_data'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM `group_has_actions`
    WHERE `group_id` = 'superadmin' AND `module_id` = 'md-retribusi' AND `action_id` = 'delete_data'
);

-- 6. Grant module access to admin & superadmin (NOT EXISTS guard)
INSERT INTO `group_has_modules` (`group_id`, `module_id`)
SELECT 'admin', 'md-retribusi'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM `group_has_modules`
    WHERE `group_id` = 'admin' AND `module_id` = 'md-retribusi'
);

INSERT INTO `group_has_modules` (`group_id`, `module_id`)
SELECT 'superadmin', 'md-retribusi'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM `group_has_modules`
    WHERE `group_id` = 'superadmin' AND `module_id` = 'md-retribusi'
);