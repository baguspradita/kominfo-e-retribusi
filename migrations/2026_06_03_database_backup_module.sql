CREATE TABLE IF NOT EXISTS backup_database (
    id INT NOT NULL AUTO_INCREMENT,
    backup_type VARCHAR(20) NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    file_size BIGINT NOT NULL DEFAULT 0,
    table_count INT NOT NULL DEFAULT 0,
    tables_json MEDIUMTEXT NULL,
    description VARCHAR(255) NULL,
    user_created VARCHAR(32) NOT NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY backup_database_created_idx (created_at),
    KEY backup_database_user_idx (user_created)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO modules (module_id, module, name, description, menu, iconcls, icon, active, onmenu, onview)
VALUES ('database-backup', 'DatabaseBackup', 'Backup Database', 'Backup, download, dan clean file backup database', '030;Administrator/', 'data', 'data', 1, 1, 'tabpanel')
ON DUPLICATE KEY UPDATE module=VALUES(module), name=VALUES(name), description=VALUES(description), menu=VALUES(menu), iconcls=VALUES(iconcls), icon=VALUES(icon), active=VALUES(active), onmenu=VALUES(onmenu), onview=VALUES(onview);

INSERT INTO actions (module_id, action_id, `option`, `action`, description, log)
VALUES
    ('database-backup', 'backup_list', 'backup', 'list', 'Daftar file backup database', 1),
    ('database-backup', 'table_list', 'table', 'list', 'Daftar table database untuk custom backup', 1),
    ('database-backup', 'backup_run', 'backup', 'run', 'Proses backup database', 1),
    ('database-backup', 'backup_download', 'backup', 'download', 'Download file backup database', 1),
    ('database-backup', 'backup_delete', 'backup', 'delete', 'Hapus file backup database', 1),
    ('database-backup', 'backup_clean', 'backup', 'clean', 'Bersihkan semua file backup database', 1)
ON DUPLICATE KEY UPDATE `option`=VALUES(`option`), `action`=VALUES(`action`), description=VALUES(description), log=VALUES(log);

INSERT INTO group_has_modules (group_id, module_id)
SELECT 'admin', 'database-backup'
WHERE NOT EXISTS (SELECT 1 FROM group_has_modules WHERE group_id='admin' AND module_id='database-backup');

INSERT INTO group_has_actions (group_id, module_id, action_id)
SELECT 'admin', 'database-backup', a.action_id
FROM actions a
WHERE a.module_id='database-backup'
  AND NOT EXISTS (
      SELECT 1 FROM group_has_actions gha
      WHERE gha.group_id='admin' AND gha.module_id='database-backup' AND gha.action_id=a.action_id
  );
