INSERT INTO modules (module_id, module, name, description, menu, iconcls, icon, active, onmenu)
SELECT 'sample-upload', 'SampleUpload', 'Sample Upload', 'Contoh module upload file dengan validasi Settings Aplikasi', '025;Developer/', 'upload', 'upload', 1, 1
WHERE NOT EXISTS (
    SELECT 1 FROM modules WHERE module_id = 'sample-upload'
);

INSERT INTO actions (module_id, action_id, `option`, action, description, log)
SELECT 'sample-upload', 'sampleupload_config', 'sampleupload', 'config', 'Ambil konfigurasi upload sample', 0
WHERE NOT EXISTS (
    SELECT 1 FROM actions WHERE module_id = 'sample-upload' AND action_id = 'sampleupload_config'
);

INSERT INTO actions (module_id, action_id, `option`, action, description, log)
SELECT 'sample-upload', 'sampleupload_list', 'sampleupload', 'list', 'Daftar file upload sample', 0
WHERE NOT EXISTS (
    SELECT 1 FROM actions WHERE module_id = 'sample-upload' AND action_id = 'sampleupload_list'
);

INSERT INTO actions (module_id, action_id, `option`, action, description, log)
SELECT 'sample-upload', 'sampleupload_upload', 'sampleupload', 'upload', 'Upload file sample', 1
WHERE NOT EXISTS (
    SELECT 1 FROM actions WHERE module_id = 'sample-upload' AND action_id = 'sampleupload_upload'
);

INSERT INTO actions (module_id, action_id, `option`, action, description, log)
SELECT 'sample-upload', 'sampleupload_delete', 'sampleupload', 'delete', 'Hapus file upload sample', 1
WHERE NOT EXISTS (
    SELECT 1 FROM actions WHERE module_id = 'sample-upload' AND action_id = 'sampleupload_delete'
);

INSERT INTO group_has_modules (group_id, module_id)
SELECT 'admin', 'sample-upload'
WHERE NOT EXISTS (
    SELECT 1 FROM group_has_modules WHERE group_id = 'admin' AND module_id = 'sample-upload'
);

INSERT INTO group_has_actions (group_id, module_id, action_id)
SELECT 'admin', 'sample-upload', a.action_id
FROM actions a
WHERE a.module_id = 'sample-upload'
AND NOT EXISTS (
    SELECT 1
    FROM group_has_actions gha
    WHERE gha.group_id = 'admin'
      AND gha.module_id = 'sample-upload'
      AND gha.action_id = a.action_id
);
