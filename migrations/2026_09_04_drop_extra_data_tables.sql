-- Menyelaraskan DB DATA dengan database sumber /eretribusi (eretribusi_lama_data = 6 tabel).
-- 3 tabel di bawah dibuat sebelumnya (migrasi 2026_09_03_align_ddl_eretribusi.sql)
-- berdasarkan referensi kode, namun dihapus kembali sesuai keputusan final:
-- DB DATA target harus identik dengan sumber (6 tabel, tanpa tabel ekstra).
-- Dampak yang diketahui (sama dengan perilaku sumber):
--  - Modul RetribusiImport (tersembunyi dari menu) akan error saat upload/export
--    karena RETRIBUSI_UMUM tidak ada.
--  - isBolehSimpanData() di framework tidak dipanggil modul manapun.
-- Catatan: tanpa USE — gunakan nama tabel fully-qualified agar runner
-- (yang terhubung ke DB FW) tetap bisa mencatat migrasi.

DROP TABLE IF EXISTS basefw_eretribusi_data.retribusi_umum;
DROP TABLE IF EXISTS basefw_eretribusi_data.periode_aktif;
DROP TABLE IF EXISTS basefw_eretribusi_data.periode_aktif_user;
