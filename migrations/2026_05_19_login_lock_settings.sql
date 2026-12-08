INSERT INTO settings (nama_setting, nilai_setting, keterangan, Tanggal_Input, Tanggal_Updata)
VALUES
    ('login_max_failed_attempts', '3', 'Maksimal salah input password sebelum login dikunci sementara', NOW(), NOW()),
    ('login_lock_minutes', '15', 'Durasi tunggu dalam menit setelah salah password melebihi batas', NOW(), NOW())
ON DUPLICATE KEY UPDATE
    keterangan = VALUES(keterangan),
    Tanggal_Updata = NOW();
