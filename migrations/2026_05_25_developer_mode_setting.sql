INSERT INTO settings (nama_setting, nilai_setting, keterangan)
SELECT 'developer_mode_enabled', '1', 'Aktifkan menu dan akses module Developer. Isi 0 untuk menyembunyikan tools developer dari sistem.'
WHERE NOT EXISTS (
    SELECT 1 FROM settings WHERE nama_setting = 'developer_mode_enabled'
);
