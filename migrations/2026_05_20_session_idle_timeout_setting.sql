INSERT INTO settings (nama_setting, nilai_setting, keterangan, Tanggal_Input, Tanggal_Updata)
VALUES ('session_idle_timeout_minutes', '90', 'Durasi idle session dalam menit sebelum pengguna otomatis logout', NOW(), NOW())
ON DUPLICATE KEY UPDATE
    keterangan = VALUES(keterangan),
    Tanggal_Updata = NOW();
