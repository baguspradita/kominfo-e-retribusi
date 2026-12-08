-- Backup sebelum restore menu administrator bawaan basefw
-- Dibuat: 2026-09-04 07:25:39

-- modules: login-lock
UPDATE modules SET `module_id` = 'login-lock', `module` = 'LoginLock', `name` = 'Login Lock', `description` = 'Manajemen lock login akibat salah password berulang', `menu` = '030;Administrator/', `iconcls` = 'angle-double-right', `icon` = 'lock', `active` = '1', `onmenu` = '0', `onview` = 'tabpanel' WHERE module_id = 'login-lock';

-- modules: settings-aplikasi
UPDATE modules SET `module_id` = 'settings-aplikasi', `module` = 'settingsAplikasi', `name` = 'Settings Aplikasi', `description` = 'Pengaturan aplikasi berbasis database', `menu` = '030;Administrator/', `iconcls` = 'angle-double-right', `icon` = 'user', `active` = '1', `onmenu` = '0', `onview` = 'tabpanel' WHERE module_id = 'settings-aplikasi';

-- group_has_modules (duplikat admin, akan dihapus)
INSERT INTO group_has_modules (id,group_id,module_id) VALUES ('14794','admin','setting');
INSERT INTO group_has_modules (id,group_id,module_id) VALUES ('14795','admin','login-lock');
INSERT INTO group_has_modules (id,group_id,module_id) VALUES ('14797','admin','sample-upload');
INSERT INTO group_has_modules (id,group_id,module_id) VALUES ('14798','admin','settings-aplikasi');

--Akhir backup
