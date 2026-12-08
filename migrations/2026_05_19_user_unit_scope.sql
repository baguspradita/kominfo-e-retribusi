SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sessions' AND COLUMN_NAME = 'id_unit_kerja') = 0,
    'ALTER TABLE sessions ADD COLUMN id_unit_kerja INT NULL AFTER user_id',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sessions' AND COLUMN_NAME = 'kode_unit_kerja') = 0,
    'ALTER TABLE sessions ADD COLUMN kode_unit_kerja VARCHAR(100) NULL AFTER id_unit_kerja',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

INSERT INTO settings (nama_setting, nilai_setting, keterangan, Tanggal_Input, Tanggal_Updata)
VALUES
    ('user_unit_enabled', '0', 'Aktifkan pembatasan data berdasarkan unit user', NOW(), NOW()),
    ('user_unit_field', 'id_unit_kerja', 'Nama kolom default untuk unit scope pada tabel data', NOW(), NOW())
ON DUPLICATE KEY UPDATE
    keterangan = VALUES(keterangan),
    Tanggal_Updata = NOW();

INSERT INTO actions (module_id, action_id, `option`, `action`, description, log)
VALUES ('usermanagement', 'user_unitList', 'user', 'unitList', 'List unit kerja untuk user management', 0)
ON DUPLICATE KEY UPDATE
    `option` = VALUES(`option`),
    `action` = VALUES(`action`),
    description = VALUES(description),
    log = VALUES(log);

INSERT INTO group_has_actions (group_id, module_id, action_id)
SELECT 'admin', 'usermanagement', 'user_unitList'
WHERE NOT EXISTS (
    SELECT 1
    FROM group_has_actions
    WHERE group_id = 'admin'
      AND module_id = 'usermanagement'
      AND action_id = 'user_unitList'
);
