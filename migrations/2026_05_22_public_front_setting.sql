INSERT INTO settings (nama_setting, nilai_setting, keterangan)
SELECT 'public_front_enabled', '1', 'Aktifkan halaman depan publik. Isi 0 agar URL utama langsung menampilkan halaman login.'
WHERE NOT EXISTS (
    SELECT 1 FROM settings WHERE nama_setting = 'public_front_enabled'
);
