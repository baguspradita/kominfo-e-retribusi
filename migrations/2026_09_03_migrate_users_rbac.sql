-- ============================================================================
-- MIGRATION: 2026_09_03_migrate_users_rbac.sql
-- Phase 2D: Sinkronisasi User & RBAC dari eretribusi_lama ke basefw_eretribusi
-- Strategi: MERGE/SINKRONISASI (NOT EXISTS) — bukan REPLACE
-- ============================================================================
-- RENCANA:
-- 1. Import user dari sumber yang belum ada di target (password MD5 disalin apa adanya;
--    loginout.php baris 175-191 mendukung LAZY REHASH MD5→bcrypt otomatis saat login pertama)
-- 2. Sinkronisasi groups: group sumber yang belum ada di target → INSERT (superadmin)
-- 3. Sinkronisasi group_has_users: relasi sumber (13) yang valid & belum ada di target → INSERT
-- 4. Bersihkan relasi ORPHAN di group_has_users (user_id/group_id tidak ada)
-- 5. Laporkan modul retribusi yang terdaftar + yang BELUM terdaftar dari §4.2A panduan
-- ============================================================================

USE basefw_eretribusi;

-- -----------------------------------------------------------------------------
-- 1. IMPORT USER DARI SUMBER (eretribusi_lama.users) YANG BELUM ADA DI TARGET
-- -----------------------------------------------------------------------------
-- CATATAN PENTING: Password disalin sebagai MD5 32-char asli dari sumber.
-- Sistem login basefw (loginout.php baris 175-191) mendeteksi hash MD5 (panjang 32)
-- dan melakukan REHASH OTOMATIS ke bcrypt saat user login pertama kali (lazy rehash).
-- JANGAN konversi password di sini — biarkan proses alami.
-- -----------------------------------------------------------------------------

INSERT INTO `users` (
    `user_id`, `username`, `password`, `nama`, `email`,
    `level_id`, `level_name`, `wallPaper`, `theme`, `wpStretch`,
    `active`, `param01`, `param02`, `param03`, `param04`, `param05`,
    `param06`, `param07`, `param08`, `param09`, `param10`, `isadmin`
)
SELECT
    s.`user_id`, s.`username`, s.`password`, s.`nama`, s.`email`,
    s.`level_id`, s.`level_name`, s.`wallPaper`, s.`theme`, s.`wpStretch`,
    s.`active`, s.`param01`, s.`param02`, s.`param03`, s.`param04`, s.`param05`,
    s.`param06`, s.`param07`, s.`param08`, s.`param09`, s.`param10`, s.`isadmin`
FROM `eretribusi_lama`.`users` s
WHERE NOT EXISTS (
    SELECT 1 FROM `basefw_eretribusi`.`users` t WHERE t.`user_id` = s.`user_id`
);

-- -----------------------------------------------------------------------------
-- 2. SINKRONISASI GROUPS: group sumber yang belum ada di target
-- -----------------------------------------------------------------------------
-- Source groups: superadmin, rusunawa, pasar, sampah, bpd
-- Target groups: admin, operator, rusunawa, pasar, sampah, bpd
-- Hanya 'superadmin' yang belum ada di target → INSERT
-- CATATAN: Kolom `id` di target adalah AUTO_INCREMENT PRIMARY KEY, jadi tidak disertakan
-- -----------------------------------------------------------------------------

INSERT INTO `groups` (`group_id`, `description`, `active`, `isi_footer`)
SELECT s.`group_id`, s.`description`, s.`active`, ''
FROM `eretribusi_lama`.`groups` s
WHERE NOT EXISTS (
    SELECT 1 FROM `basefw_eretribusi`.`groups` t WHERE t.`group_id` = s.`group_id`
);

-- -----------------------------------------------------------------------------
-- 3. SINKRONISASI GROUP_HAS_USERS: relasi sumber yang VALID & belum ada di target
-- -----------------------------------------------------------------------------
-- Hanya masukkan relasi di mana:
--   - group_id ADA di target groups (setelah sinkronisasi di atas)
--   - user_id ADA di target users (setelah import di atas)
--   - relasi BELUM ada di target group_has_users
-- Relasi sumber yang TIDAK VALID (user/group tidak ada di sumber ATAU target) DILEWATI:
--   superadmin→ebta, superadmin→wimbo, superadmin→noer, superadmin→199111052011012001
--   member→ncMUFCMU (group 'member' tidak ada di sumber maupun target)
-- -----------------------------------------------------------------------------

INSERT INTO `group_has_users` (`group_id`, `user_id`)
SELECT s.`group_id`, s.`user_id`
FROM `eretribusi_lama`.`group_has_users` s
WHERE EXISTS (SELECT 1 FROM `basefw_eretribusi`.`groups` g WHERE g.`group_id` = s.`group_id`)
  AND EXISTS (SELECT 1 FROM `basefw_eretribusi`.`users` u WHERE u.`user_id` = s.`user_id`)
  AND NOT EXISTS (
      SELECT 1 FROM `basefw_eretribusi`.`group_has_users` t
      WHERE t.`group_id` = s.`group_id` AND t.`user_id` = s.`user_id`
  );

-- -----------------------------------------------------------------------------
-- 4. BERSIHKAN RELASI ORPHAN DI GROUP_HAS_USERS
-- -----------------------------------------------------------------------------
-- Hapus relasi yang merujuk user_id TIDAK ADA di users ATAU group_id TIDAK ADA di groups
-- Ini membersihkan 11 relasi orphan yang sudah terdeteksi:
--   bpd→bpddiy (user bpddiy baru di-import, jadi sekarang VALID — TIDAK dihapus)
--   member→ncMUFCMU (group 'member' tidak ada, user ncMUFCMU baru di-import — DIHAPUS)
--   pasar→197703082005011005 (user baru di-import — VALID, TIDAK dihapus)
--   rusunawa→rusunawa (user baru di-import — VALID, TIDAK dihapus)
--   sampah→196807022007012012 (user baru di-import — VALID, TIDAK dihapus)
--   superadmin→199111052011012001 (user tidak ada di target — DIHAPUS)
--   superadmin→admin (VALID — TIDAK dihapus)
--   superadmin→arkan (user baru di-import — VALID, TIDAK dihapus)
--   superadmin→demo (user baru di-import — VALID, TIDAK dihapus)
--   superadmin→ebta (user tidak ada — DIHAPUS)
--   superadmin→noer (user tidak ada — DIHAPUS)
--   superadmin→superadmin (VALID — TIDAK dihapus)
--   superadmin→wimbo (user tidak ada — DIHAPUS)
-- -----------------------------------------------------------------------------

DELETE ghu
FROM `group_has_users` ghu
LEFT JOIN `users` u ON ghu.`user_id` = u.`user_id`
LEFT JOIN `groups` g ON ghu.`group_id` = g.`group_id`
WHERE u.`user_id` IS NULL OR g.`group_id` IS NULL;

-- -----------------------------------------------------------------------------
-- 5. LAPORAN MODUL RETRIBUSI YANG TERDAFTAR DI TARGET (modules)
-- -----------------------------------------------------------------------------
-- Daftar modul retribusi yang HARUS ada per panduan §4.2A (15 modul):
--   MDPasar              → md-pasar
--   MDRusunawa           → md-rusunawa
--   MDRertibusi          → md-retribusi
--   RetribusiImport      → retribusi-import
--   CatatanPembayaranPasar   → catatan-pembayaran-pasar
--   CatatanPembayaranRusun   → catatan-pembayaran
--   CatatanPembayaranSampah  → catatan-pembayaran-sampah
--   PembayaranBulanPasar     → pembayaran-bulan-pasar
--   PembayaranBulanRusun     → pembayaran-bulan-rusun
--   LapCatatanPembayaran     → lap-catatan-pembayaran
--   LapPembayaranPasar       → lap-pembayaran-pasar
--   LapPembayaranSampah      → lap-pembayaran-sampah
--   LapPiutangPasar          → lap-piutang-pasar
--   LapPiutangRusun          → lap-piutang-rusunawa
--   LapPiutangSampah         → lap-piutang-sampah
--
-- Query berikut menampilkan modul retribusi yang TERDAFTAR di target + status
-- -----------------------------------------------------------------------------

SELECT
    m.`module_id`,
    m.`name`,
    m.`menu`,
    m.`active`,
    m.`onmenu`,
    CASE
        WHEN m.`module_id` IN (
            'md-pasar','md-rusunawa','md-retribusi','retribusi-import',
            'catatan-pembayaran-pasar','catatan-pembayaran','catatan-pembayaran-sampah',
            'pembayaran-bulan-pasar','pembayaran-bulan-rusun',
            'lap-catatan-pembayaran','lap-pembayaran-pasar','lap-pembayaran-sampah',
            'lap-piutang-pasar','lap-piutang-rusunawa','lap-piutang-sampah'
        ) THEN '§4.2A REQUIRED'
        ELSE 'OTHER'
    END AS `category`
FROM `modules` m
WHERE m.`module_id` IN (
    'md-pasar','md-rusunawa','md-retribusi','retribusi-import',
    'catatan-pembayaran-pasar','catatan-pembayaran','catatan-pembayaran-sampah',
    'pembayaran-bulan-pasar','pembayaran-bulan-rusun',
    'lap-catatan-pembayaran','lap-pembayaran-pasar','lap-pembayaran-sampah',
    'lap-piutang-pasar','lap-piutang-rusunawa','lap-piutang-sampah'
)
ORDER BY m.`module_id`;

-- Daftar modul §4.2A yang BELUM terdaftar di target:
SELECT 'MISSING FROM §4.2A' AS `status`, req.`module_id`
FROM (
    SELECT 'md-pasar' AS `module_id` UNION ALL
    SELECT 'md-rusunawa' UNION ALL
    SELECT 'md-retribusi' UNION ALL
    SELECT 'retribusi-import' UNION ALL
    SELECT 'catatan-pembayaran-pasar' UNION ALL
    SELECT 'catatan-pembayaran' UNION ALL
    SELECT 'catatan-pembayaran-sampah' UNION ALL
    SELECT 'pembayaran-bulan-pasar' UNION ALL
    SELECT 'pembayaran-bulan-rusun' UNION ALL
    SELECT 'lap-catatan-pembayaran' UNION ALL
    SELECT 'lap-pembayaran-pasar' UNION ALL
    SELECT 'lap-pembayaran-sampah' UNION ALL
    SELECT 'lap-piutang-pasar' UNION ALL
    SELECT 'lap-piutang-rusunawa' UNION ALL
    SELECT 'lap-piutang-sampah'
) req
LEFT JOIN `modules` m ON m.`module_id` = req.`module_id`
WHERE m.`module_id` IS NULL;

-- -----------------------------------------------------------------------------
-- 6. LAPORAN ORPHAN DI GROUP_HAS_MODULES & GROUP_HAS_ACTIONS (read-only)
-- -----------------------------------------------------------------------------
-- group_has_modules orphan (group_id tidak ada di groups ATAU module_id tidak ada di modules):
SELECT 'group_has_modules ORPHAN' AS `type`, ghm.`id`, ghm.`group_id`, ghm.`module_id`
FROM `group_has_modules` ghm
LEFT JOIN `groups` g ON ghm.`group_id` = g.`group_id`
LEFT JOIN `modules` m ON ghm.`module_id` = m.`module_id`
WHERE g.`group_id` IS NULL OR m.`module_id` IS NULL;

-- group_has_actions orphan (group_id tidak ada di groups ATAU module_id tidak ada di modules):
SELECT 'group_has_actions ORPHAN' AS `type`, gha.`id`, gha.`group_id`, gha.`module_id`, gha.`action_id`
FROM `group_has_actions` gha
LEFT JOIN `groups` g ON gha.`group_id` = g.`group_id`
LEFT JOIN `modules` m ON gha.`module_id` = m.`module_id`
WHERE g.`group_id` IS NULL OR m.`module_id` IS NULL;

-- ============================================================================
-- END OF MIGRATION
-- ============================================================================