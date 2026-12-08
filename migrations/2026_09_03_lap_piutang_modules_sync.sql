USE basefw_eretribusi;

-- Gap RBAC ditemukan saat verifikasi Fase 4D:
-- group_has_actions sudah lengkap (bpd + group bisnis + superadmin) untuk 3 modul piutang,
-- tetapi group_has_modules hanya punya superadmin.
-- checkOtoritas() basefw (lib/server/class.module.php:64-96) MEWAJIBKAN entri group_has_modules
-- agar modul dapat dimuat & menu muncul, sehingga group bisnis tidak bisa mengakses laporan piutang.
-- Fix: sinkronisasi group_has_modules dari group_has_actions (NOT EXISTS guard).

INSERT INTO group_has_modules (group_id, module_id)
SELECT g.group_id, a.module_id
FROM (SELECT DISTINCT module_id, group_id FROM group_has_actions WHERE module_id LIKE 'lap-piutang%') a
JOIN (SELECT DISTINCT group_id FROM groups) g ON g.group_id = a.group_id
WHERE NOT EXISTS (
    SELECT 1 FROM group_has_modules gm
    WHERE gm.group_id = a.group_id AND gm.module_id = a.module_id
);
