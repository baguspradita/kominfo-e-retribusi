# E-Retribusi Daerah (BaseFW)

Sistem informasi manajemen, pelaporan, dan rekonsiliasi retribusi daerah untuk sektor **Pasar**, **Rusunawa**, dan **Sampah** yang dimodernisasi serta dimigrasikan ke atas arsitektur modular **BaseFW** (PHP 8+, PDO Dual-MySQL InnoDB, jQuery AJAX, dan antarmuka SPA Sneat Bootstrap 5).

## Daftar Isi

- [Ringkasan Eksekutif](#ringkasan-eksekutif)
- [Fitur Utama dan Modul](#fitur-utama-dan-modul)
  - [Dashboard Eksekutif](#dashboard-eksekutif)
  - [Modul Domain E-Retribusi](#modul-domain-e-retribusi)
  - [Modul Platform, Keamanan, CMS, dan Interoperabilitas](#modul-platform-keamanan-cms-dan-interoperabilitas)
- [Arsitektur dan Tech Stack](#arsitektur-dan-tech-stack)
  - [Alur Permintaan Sistem](#alur-permintaan-sistem)
  - [Stack Teknologi](#stack-teknologi)
  - [Arsitektur Dual-Database](#arsitektur-dual-database)
- [Struktur Direktori Proyek](#struktur-direktori-proyek)
- [Instalasi dan Setup Lokal](#instalasi-dan-setup-lokal)
  - [Prasyarat Sistem](#prasyarat-sistem)
  - [Langkah Setup Laragon](#langkah-setup-laragon)
  - [URL Akses Lokal dan Akun Awal](#url-akses-lokal-dan-akun-awal)
- [Migrasi Database](#migrasi-database)
- [Kontrol Keamanan](#kontrol-keamanan)
- [Panduan Pengembangan BaseFW](#panduan-pengembangan-basefw)
- [Pengujian dan Verifikasi](#pengujian-dan-verifikasi)

---

## Ringkasan Eksekutif

Proyek `basefw` memigrasikan sistem E-Retribusi Daerah lama (yang sebelumnya bertumpu pada struktur data Oracle dan antarmuka warisan) ke dalam satu platform PHP modular berbasis **MySQL InnoDB** dan **Sneat Bootstrap 5 Single-Page Application (SPA)**.

Pemisahan database antara lapisan platform (`DB_FW_NAME`) dan lapisan transaksi retribusi (`DB_DATA_NAME`) memungkinkan otentikasi, kontrol akses berbasis peran (RBAC), audit log, CMS publik, serta gateway API dikelola secara terpusat tanpa mengubah skema inti data retribusi yang telah ada.

---

## Fitur Utama dan Modul

### Dashboard Eksekutif

- **Ringkasan 3 Sektor (`Dashboard::PUBLIC_dashboard_retribusi`)**: Menampilkan perbandingan total tagihan terhadap tagihan terbayar (pokok) beserta persentase realisasi untuk sektor **Pasar**, **Rusunawa**, dan **Sampah** berdasarkan filter tahun tagihan (`par1`).
- **Grafik Tren 12 Bulan**: Visualisasi total penerimaan bulanan (`JML_BAYAR`) gabungan dari `PEMBAYARAN_PASAR`, `PEMBAYARAN_RUSUNAWA`, dan `PEMBAYARAN_SAMPAH` menggunakan **Highcharts JS** (dengan fallback ApexCharts apabila Highcharts tidak termuat).

### Modul Domain E-Retribusi

Sistem mencakup **15 modul operasional E-Retribusi hasil migrasi** dan **1 modul referensi migrasi** di direktori `modules/`:

| Kelompok | Nama Modul | Fungsi Utama | Sumber Data |
| :--- | :--- | :--- | :--- |
| **Master Data** | `MDPasar` | CRUD data master pasar (`id_pasar`, `kodepasar`, `pasar`, `alamat`) | `DB_FW_NAME` (`pasar`) |
| **Master Data** | `MDRusunawa` | CRUD data master rusunawa (`id_rusunawa`, `koderusun`, `rusunawa`, `alamat`) | `DB_FW_NAME` (`rusunawa`) |
| **Master Data** | `MDRertibusi` | CRUD master jenis retribusi (`id`, `retribusi`) | `DB_FW_NAME` (`md_retribusi`) |
| **Catatan Pembayaran** | `CatatanPembayaran` | Inquiry catatan pembayaran Rusunawa berdasar prefix `KODETAGIHANBANK`, tahun, dan `INVOICE_ID` | `DB_DATA_NAME` (`RETRIBUSI_RUSUNAWA`, `PEMBAYARAN_RUSUNAWA`) |
| **Catatan Pembayaran** | `CatatanPembayaranPasar` | Inquiry catatan pembayaran Pasar berdasar prefix `ID_TEMPAT_USAHA` dan tahun | `DB_DATA_NAME` (`RETRIBUSI_PASAR`, `PEMBAYARAN_PASAR`) |
| **Catatan Pembayaran** | `CatatanPembayaranSampah` | Inquiry catatan pembayaran Sampah lunas (`TGL_BAYAR IS NOT NULL`) berdasar kode `A..I` dan tahun | `DB_DATA_NAME` (`RETRIBUSI_SAMPAH`, `PEMBAYARAN_SAMPAH`) |
| **Pivot Bulanan + Excel** | `PembayaranBulanPasar` | Matriks pivot pembayaran 12 bulan per pedagang Pasar serta export Excel (`.xlsx` via `ExportXls`) | `DB_DATA_NAME` + `pasar` |
| **Pivot Bulanan + Excel** | `PembayaranBulanRusun` | Matriks pivot pembayaran 12 bulan penghuni Rusunawa (`ROW_NUMBER()`) serta export Excel (`.xlsx` via `ExportXls`) | `DB_DATA_NAME` + `rusunawa` |
| **Laporan Pembayaran** | `LapCatatanPembayaran` | Laporan pembayaran Rusunawa terfilter (tanggal, rusun, nama, jenis bayar) + export Excel | `DB_DATA_NAME` + `rusunawa` |
| **Laporan Pembayaran** | `LapPembayaranPasar` | Laporan pembayaran Pasar beserta rincian komponen tagihan + export Excel | `DB_DATA_NAME` + `pasar` |
| **Laporan Pembayaran** | `LapPembayaranSampah` | Laporan pembayaran Sampah terfilter + export Excel | `DB_DATA_NAME` |
| **Laporan Piutang** | `LapPiutangRusunawa` | Laporan tagihan Rusunawa yang belum terbayar (`JML_BAYAR IS NULL`) + export Excel | `DB_DATA_NAME` |
| **Laporan Piutang** | `LapPiutangPasar` | Laporan tagihan Pasar yang belum terbayar + export Excel | `DB_DATA_NAME` |
| **Laporan Piutang** | `LapPiutangSampah` | Laporan tagihan Sampah yang belum terbayar + export Excel | `DB_DATA_NAME` |
| **Import & Referensi** | `RetribusiImport` | Modul import Excel tagihan umum (catatan: tabel `RETRIBUSI_UMUM` dihapus oleh `migrations/2026_09_04_drop_extra_data_tables.sql` agar DB DATA identik 6 tabel dengan sumber, sehingga modul disiapkan nonaktif di menu) | `DB_DATA_NAME` (`RETRIBUSI_UMUM` opsional) |
| **Import & Referensi** | `RetribusiTemplate` | Modul referensi standar Fase 3 sebagai pola acuan migrasi modul retribusi | `DB_FW_NAME` (`pasar`) |

> **Catatan Pencatatan Pembayaran Bank**: Tabel `PEMBAYARAN_PASAR`, `PEMBAYARAN_RUSUNAWA`, dan `PEMBAYARAN_SAMPAH` menyimpan metadata pembayaran dari bank/merchant seperti `KODE_BANK`, `INVOICE_ID` (termasuk kolom tambahan pada `PEMBAYARAN_SAMPAH` via migrasi `2026_09_03_align_ddl_eretribusi.sql`), `NO_STRUK` (pada `PEMBAYARAN_PASAR` dan `PEMBAYARAN_RUSUNAWA`), serta `REKONS` untuk kebutuhan inquiry, rekonsiliasi, dan pelaporan administratif. Sistem tidak memproses webhook transaksi langsung dari payment gateway secara real-time.

### Modul Platform, Keamanan, CMS, dan Interoperabilitas

| Kategori | Modul | Fungsi |
| :--- | :--- | :--- |
| **RBAC & Pengguna** | `UserManagement`, `UserOtoritas`, `UserInfo` | Pengelolaan akun, grup, hak akses per modul/action, profil user, serta pembaruan password |
| **Keamanan & Audit** | `LoginLock`, `LogActivity` | Monitoring kunci akun akibat gagal login (`log_login_failed`), daftar sesi aktif (`sessions`), dan jejak aktivitas (`log_activity`) |
| **Konfigurasi & Dev** | `settingsAplikasi`, `Setting`, `CodeModule`, `CrudGenerator`, `DatabaseBackup` | Pengaturan global aplikasi (`settings`), registrasi modul/action, generator CRUD Sneat private-by-default, serta backup database terkompresi (`backup_database`) |
| **CMS & Layanan Publik** | `Post`, `PublicTamu`, `SampleUpload` | Pengelolaan berita (`posts` & `post_comments`), form kunjungan tamu publik (`tamu` & `kunjungan`), serta modul contoh upload file tervalidasi (plus `SampleModule` dan `SampleWindow`) |
| **API Gateway** | `DataInteropApi`, `ApiClient`, `ApiLog`, `ApiRegistry` | Gateway REST API (`api.php`), manajemen token client, daftar endpoint terdaftar, dan log akses API (`api_access_logs`) |

---

## Arsitektur dan Tech Stack

### Alur Permintaan Sistem

```text
+-----------------------------------------------------------------------+
|                              Client Browser                           |
+-------+--------------------+--------------------+---------------------+
        |                    |                    |
        | Publik             | Login & SPA Admin  | REST Client
        v                    v                    v
+---------------+    +---------------+    +-----------------------------+
|   index.php   |    |   login.php   |    |           api.php           |
| public/routes |    |  loginout.php |    | DataInteropApi/ApiController|
| public-service|    +-------+-------+    +--------------+--------------+
+-------+-------+            |                           |
        |                    v                           |
        |            +---------------+                   |
        |            |   main.php    |                   |
        |            | Mustache Shell|                   |
        |            | Sneat BS5 SPA |                   |
        |            +--+---------+--+                   |
        |               |         |                      |
        |         AJAX  |         | Export Stream        |
        |    X-CSRF-Tok |         | (?id_export=...)     |
        |               v         v                      |
        |        +-----------+ +------------+            |
        |        |service.php| | export.php |            |
        |        +-----+-----+ +-----+------+            |
        |              |             |                   |
        +--------------+-------------+-------------------+
                       |
                       v
      +------------------------------------+
      | lib/server/class.os.php (Session,  |
      |   RBAC, Settings, Audit Log)       |
      | lib/server/class.database.php      |
      +---------+----------------+---------+
                |                |
                v                v
   +-------------------+  +------------------------+
   |    DB_FW_NAME     |  |      DB_DATA_NAME      |
   | basefw_eretribusi |  | basefw_eretribusi_data |
   | RBAC, CMS, Master |  | 6 Tabel Retribusi &   |
   |  Pasar, Rusunawa  |  |   Pembayaran (InnoDB)  |
   +-------------------+  +------------------------+
```

### Stack Teknologi

| Lapisan | Teknologi | Detail Implementasi di `basefw` |
| :--- | :--- | :--- |
| **Backend Runtime** | PHP 8+ | PDO dengan `ATTR_EMULATE_PREPARES => false` dan `ATTR_ERRMODE => ERRMODE_EXCEPTION` |
| **Database** | MySQL 8.0+ / MariaDB (InnoDB) | Dual-database PDO MySQL; query pivot Rusunawa menggunakan `ROW_NUMBER() OVER (...)`; opsi koneksi Oracle tersedia di `lib/server/class.dbora.php` |
| **Template Admin** | Sneat Bootstrap 5 | `template/sneat-1.0.0/` dengan `template/sneat-1.0.0/dashboard.html` dirender melalui `lib/Mustache/` |
| **Frontend JS** | jQuery, jQuery UI, Select2, Mustache.js 2.2.1 | SPA module loader di `app/main.js` & `app/module.js`; grid inline memakai jsGrid |
| **Tabel & Grafik** | DataTables 1.10.19, Highcharts JS v9.0.0 | DataTables Buttons/Responsive/FixedColumns serta grafik dashboard `Highcharts` |
| **Dokumen & Ekspor** | TCPDF, mPDF 5.7 & 7.0.0, PHPExcel | `ExportXls` (`lib/server/class.export.xls.php`), `Html2Pdf`, serta `tm_export` via `export.php` |
| **QR Code** | `lib/QrHelper.php` | Mendukung `phpqrcode` (jika terpasang di `lib/phpqrcode/`) dengan fallback GD PNG, serta modul QR bawaan TCPDF/mPDF |

### Arsitektur Dual-Database

Konfigurasi koneksi dipisahkan melalui dua grup konstanta pada `lib/server/config.localhost.php` (atau `lib/server/config.online.php` di server):

1. **`DB_FW_NAME` (`basefw_eretribusi`)**:
   - Menyimpan tabel kerangka kerja & keamanan: `users`, `groups`, `modules`, `actions`, `group_has_users`, `group_has_modules`, `group_has_actions`, `user_has_modules`, `user_has_actions`, `user_has_unit`, `reff_unit_kerja`, `sessions`, `settings`, `log_activity`, `log_login_failed`, `tm_export`.
   - Menyimpan tabel CMS, API, dan backup: `posts`, `post_comments`, `tamu`, `kunjungan`, `api_clients`, `api_access_logs`, `backup_database`.
   - Menyimpan tabel master domain retribusi: `pasar`, `rusunawa`, `md_retribusi`.
2. **`DB_DATA_NAME` (`basefw_eretribusi_data`)**:
   - Menyimpan **6 tabel inti transaksi retribusi dan pembayaran** hasil konversi skema Oracle:
     - Tagihan: `RETRIBUSI_PASAR`, `RETRIBUSI_RUSUNAWA`, `RETRIBUSI_SAMPAH`
     - Pembayaran: `PEMBAYARAN_PASAR`, `PEMBAYARAN_RUSUNAWA`, `PEMBAYARAN_SAMPAH`

---

## Struktur Direktori Proyek

```text
basefw/
+-- .htaccess                   # Proteksi file sensitif (.sql, .env), blokir akses langsung lib/modules/tools
+-- api.php                     # Entry point Data Interop API Gateway
+-- basefw.sql                  # Dump skema awal database framework (basefw_eretribusi)
+-- export.php                  # Handler stream ekspor PDF/Excel/HTML berbasis tm_export & CSRF
+-- index.php                   # Entry point portal publik (atau redirect ke login jika public_front_enabled=0)
+-- login.php                   # Halaman login admin + captcha
+-- loginout.php                # Proses autentikasi, lazy rehash MD5->bcrypt, lockout, cookie, dan logout
+-- main.php                    # Shell SPA admin (Sneat + Mustache) untuk user terautentikasi
+-- public-service.php          # Endpoint AJAX khusus halaman tamu publik (PublicTamu)
+-- service.php                 # Router utama AJAX SPA (_init template HTML & dispatch {option}_{action})
+-- app/                        # Core JS SPA (main.js, module.js, dashboard.js, datatable-helper.js, util.js)
+-- assets/                     # Aset legacy CSS/JS/img (DataTables, Highcharts, jQuery UI, logo)
+-- lib/                        # Core library server & vendor (Security.php, SettingsHelper.php, Captcha.php,
|   |                             QrHelper.php, Mustache/, phpexcel/, tcpdf/, mpdf-7.0.0/, mpdf57/)
|   +-- server/                 # config.php, config.localhost.php, class.os.php, class.database.php,
|                                 class.module.php, class.export.xls.php, class.html2pdf.php, ApiClient.php
+-- migrations/                 # 30 skrip migrasi SQL kronologis (Mei 2026 - September 2026)
+-- modules/                    # 36 direktori modul (16 modul E-Retribusi, modul platform, CMS, dan API)
+-- plugins/                    # Plugin frontend (select2, mustache, jquery-validate, fullcalendar, dll.)
+-- public/                     # Router dan view portal publik (routes.php, home.php, berita.php, post.php, tamu.php)
+-- reports/                    # Direktori template/output laporan
+-- storage/backups/database/   # Penyimpanan file backup SQL terkompresi (.sql.gz)
+-- template/                   # Template UI: sneat-1.0.0/ (admin aktif), public/ (portal), smartadmin/ (legacy)
+-- tools/                      # Utilitas CLI: migrate.php, regression-crudgenerator.php, test_dashboard_retribusi.php
+-- upload/                     # Direktori file upload (termasuk sample-upload/, dilindungi .htaccess)
```

---

## Instalasi dan Setup Lokal

### Prasyarat Sistem

- **PHP**: versi `8.x` (direkomendasikan 8.1 atau 8.2) dengan ekstensi aktif:
  - `pdo_mysql`
  - `gd` (untuk rendering gambar Captcha lokal dan fallback QR PNG)
  - `fileinfo` (untuk deteksi MIME upload via `finfo_file()`)
  - `mbstring` dan `zip` (untuk pembacaan/penulisan `.xlsx` oleh PHPExcel/mPDF)
- **Database**: MySQL `8.0+` (atau MariaDB yang mendukung fungsi window `ROW_NUMBER() OVER (...)`).
- **Web Server**: Apache (Laragon) dengan `mod_rewrite` aktif agar aturan `.htaccess` berjalan penuh.

### Langkah Setup Laragon

1. **Letakkan kode di webroot Laragon**
   Pastikan folder proyek berada di webroot (contoh: `C:\laragon\www\magang2\basefw` atau virtual host yang mengarah ke `basefw/`).

2. **Buat dan impor database framework (`DB_FW_NAME`)**
   - Jalankan `basefw.sql` ke MySQL untuk membuat database `basefw_eretribusi` beserta tabel inti framework.
   - Jika memakai skema master E-Retribusi (`pasar`, `rusunawa`), sinkronkan dari backup/database sumber sebelum menjalankan migrasi September 2026, atau jalankan migrasi bertahap melalui CLI:

   ```bash
   php tools/migrate.php status
   php tools/migrate.php up
   ```

   > Catatan: Beberapa file migrasi September 2026 (seperti `migrations/2026_09_03_migrate_users_rbac.sql`) mereferensikan database legacy `eretribusi_lama` jika melakukan sinkronisasi dari sistem lama. Pada instalasi baru murni tanpa `eretribusi_lama`, jalankan hanya migrasi yang relevan atau tandai yang tidak dibutuhkan via `schema_migrations`.

3. **Buat dan impor database data (`DB_DATA_NAME`)**
   Dari direktori root `basefw/`, impor skema 6 tabel retribusi dan pembayaran serta data dummy uji coba (opsional):

   ```bash
   mysql -u root < ../retribusi-data-basefw.sql
   mysql -u root < ../retribusi-data-dummy-basefw.sql
   mysql -u root < migrations/2026_09_09_sync_status_pembayaran.sql
   ```

4. **Konfigurasi koneksi lokal (`lib/server/config.localhost.php`)**
   `lib/server/config.php` otomatis memuat `lib/server/config.localhost.php` ketika diakses melalui `localhost`, `127.0.0.1`, atau `::1` (selain host tersebut akan memuat `lib/server/config.online.php`). Pastikan konstanta berikut sesuai lingkungan lokal Anda:

   - `APP_ROOT_FOLDER`: `'basefw'` (sesuaikan dengan path URL lokal jika berada di subdirektori)
   - `DB_FW_HOST`, `DB_FW_DRIVER`, `DB_FW_NAME` (`'basefw_eretribusi'`), `DB_FW_USER`, `DB_FW_PASSWORD`
   - `DB_DATA_USING_MYSQL` (`true`), `DB_DATA_USING_ORACLE` (`false`)
   - `DB_DATA_HOST`, `DB_DATA_NAME` (`'basefw_eretribusi_data'`), `DB_DATA_USER`, `DB_DATA_PASSWORD`
   - Jangan pernah menyimpan atau men-commit kredensial produksi ke file dokumentasi maupun repositori publik.

### URL Akses Lokal dan Akun Awal

Sesuaikan prefix `/basefw/` dengan DocumentRoot atau Virtual Host Laragon Anda:

- **Portal Publik**: `http://localhost/basefw/`
- **Berita CMS**: `http://localhost/basefw/berita`
- **Buku Tamu Publik**: `http://localhost/basefw/tamu`
- **Halaman Login Admin**: `http://localhost/basefw/login.php`
- **API Health Check**: `GET http://localhost/basefw/api.php/data-interop/health`

Akun bawaan pada `basefw.sql`:

- **Username**: `admin`
- **Password awal**: `admin`

> **Peringatan Keamanan**: Segera ganti password bawaan `admin` melalui menu profil (`UserInfo`) atau `UserManagement` segera setelah login pertama, serta nonaktifkan atau hapus akun contoh yang tidak diperlukan sebelum deployment.

---

## Migrasi Database

Direktori `migrations/` berisi **30 file migrasi SQL kronologis** yang dapat dipantau dan dijalankan dengan `php tools/migrate.php [status|up|mark-applied]` (status tercatat pada tabel `schema_migrations`):

| Periode | Jumlah File | Rentang File | Ringkasan Perubahan |
| :--- | :---: | :--- | :--- |
| **Mei - Juni 2026** | 19 | `2026_05_14_user_management_base.sql` s.d. `2026_06_03_database_backup_module.sql` | Menambahkan action `user_available`/`user_addExisting`, tabel CMS `posts` & `post_comments`, tabel `tamu` & `kunjungan`, proteksi private action untuk `CodeModule`/`CrudGenerator`/`settingsAplikasi`, fitur `LoginLock` & kebijakan password, kolom `id_unit_kerja` pada `sessions`, pengaturan `session_idle_timeout_minutes`, `public_front_enabled`, `developer_mode_enabled`, modul `SampleUpload`, skema API Gateway (`api_clients`, `api_access_logs`, `ApiRegistry`, `ApiLog`), default `actions.log = 1`, dan modul `DatabaseBackup`. |
| **September 2026** | 11 | `2026_09_03_align_ddl_eretribusi.sql` s.d. `2026_09_09_sync_status_pembayaran.sql` | Menyelaraskan DDL 6 tabel data E-Retribusi serta `pasar`/`rusunawa` dengan skema sumber (termasuk menambah `INVOICE_ID` pada `pembayaran_sampah`), menggabungkan user & grup dari `eretribusi_lama` secara aman dengan `NOT EXISTS` + pembersihan relasi orphan, mendaftarkan tabel & RBAC `md_retribusi`, `RetribusiTemplate`, `RetribusiImport`, `LapPiutang*`, perbaikan RBAC Master Data & Pivot, menghapus 3 tabel ekstra (`2026_09_04_drop_extra_data_tables.sql`) agar DB DATA tetap tepat 6 tabel, serta sinkronisasi idempotent `STATUS_PEMBAYARAN` & `JML_DIBAYAR` (`2026_09_09_sync_status_pembayaran.sql`). |

---

## Kontrol Keamanan

1. **Hashing Password & Lazy Rehash (`loginout.php`)**:
   - Password baru disimpan dengan `password_hash(..., PASSWORD_DEFAULT)` dan diverifikasi memakai `password_verify()`.
   - Akun migrasi lama yang masih memakai hash MD5 32-karakter otomatis di-upgrade ke `PASSWORD_DEFAULT` (bcrypt) secara transparan pada saat login berhasil pertama kali (`password_matches()`).
2. **Global CSRF Protection (`lib/Security.php`, `app/main.js`, `service.php`, `export.php`)**:
   - Token sesi acak (`basefw_csrf_token`) disisipkan ke `<meta name="csrf-token">` pada `template/sneat-1.0.0/dashboard.html` dan otomatis dikirim melalui header `X-CSRF-Token` pada setiap request AJAX internal jQuery.
   - `service.php` (untuk `_init` dan seluruh endpoint non-`PUBLIC`) serta `export.php` memvalidasi token dengan `hash_equals()` melalui `Security::verifyCsrf()`.
3. **Keamanan Cookie Sesi (`loginout.php`)**:
   - Cookie `COOKIE_KEY`, `COOKIE_UID`, dan `COOKIE_UNIT` diset menggunakan flag `httponly => true`, `samesite => 'Lax'`, serta `secure => true` otomatis saat koneksi HTTPS.
4. **Proteksi Brute-Force Login (`LoginLock` + `log_login_failed`)**:
   - Kegagalan login dicatat ke `log_login_failed` dan dibatasi oleh setting `login_max_failed_attempts` (default `3`) serta durasi kunci `login_lock_minutes` (default `15` menit).
5. **Captcha Login (`lib/Captcha.php`, `lib/SettingsHelper.php`)**:
   - Mendukung Captcha gambar GD PHP lokal (`math` atau `text`) maupun Google reCAPTCHA yang dikendalikan lewat tabel `settings`.
6. **HTTP Security Headers (`Security::sendHeaders()`)**:
   - Mengirim `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy`, `X-XSS-Protection: 0`, dan `Strict-Transport-Security` saat HTTPS aktif.
7. **Pembatasan Akses Langsung (`.htaccess`)**:
   - Mematikan directory listing (`Options -Indexes`), memblokir akses HTTP langsung ke file `.sql`, `.env`, `.bak`, `composer.json`/`lock`, `package.json`, serta menolak akses ke direktori `.git/`, `migrations/`, `reports/`, `tools/`, `logs/`, `cache/`, `tmp/`, `temp/`, `lib/*.php`, `modules/*.php`, dan `upload/upload.php`.
8. **Validasi Upload & Path Traversal (`lib/SettingsHelper.php`, `modules/SampleUpload/SampleUpload.php`, `service.php`)**:
   - Validasi ekstensi, ukuran maksimum, dan pemeriksaan MIME server-side menggunakan `finfo_file(FILEINFO_MIME_TYPE)`.
   - Resolusi nama modul dan penghapusan file melewati sanitasi regex dan verifikasi batas direktori menggunakan `realpath()`.
9. **Keamanan API Gateway (`modules/DataInteropApi/Core/ApiAuth.php`)**:
   - Autentikasi `Authorization: Bearer <api_key>` dicocokkan terhadap hash `SHA-256` (`api_clients.api_key_hash`); token mentah hanya ditampilkan satu kali saat pembuatan/regenerasi di menu `ApiClient`.
   - Mendukung pembatasan `allowed_ips`, `allowed_routes`, `rate_limit_per_minute`, dan pencatatan seluruh request ke `api_access_logs`.

---

## Panduan Pengembangan BaseFW

Setiap penambahan atau modifikasi modul pada `basefw` wajib mengikuti konvensi berikut:

1. **Admin Private by Default**:
   - Modul admin harus diakses melalui `service.php`, melewati pengecekan sesi, terdaftar di tabel `actions`, dan diotorisasi pada `group_has_actions`.
   - Endpoint `PUBLIC_*` hanya boleh dibuat untuk kebutuhan publik/read-only (atau dropdown referensi aman) dan harus masuk allowlist `basefw_public_action_allowed()` di `service.php` / `export.php`. Jangan gunakan `PUBLIC_*` untuk aksi mutasi data admin.
2. **Pola Modul Standar**:
   - Setiap modul ditempatkan di `modules/NamaModule/` dengan berkas minimal: `NamaModule.php`, `NamaModule.js`, `NamaModule.html`, dan `style.css`.
   - Nama class PHP wajib sama dengan nama folder modul dan mewarisi `Database` (`class NamaModule extends Database`).
   - Method aksi backend mengikuti pola `{option}_{action}`, misalnya `data_list`, `save_data`, `delete_data`.
3. **Database dan Primary Key**:
   - Tabel baru dianjurkan memiliki kolom `id` `AUTO_INCREMENT` sebagai primary key.
   - Jika tabel tidak memiliki `auto_increment` (seperti tabel master warisan `pasar`, `rusunawa`, atau `md_retribusi`), gunakan primary key/ID eksplisit (misal `MAX + 1` atau key manual yang dijaga keunikannya dan dibuat `readonly` saat mode edit).
4. **User, Unit, dan Scope Data**:
   - Aktifkan setting `user_unit_enabled` jika isolasi data per unit kerja diperlukan; kolom defaultnya adalah `id_unit_kerja` (`applyUnitScope()` pada `Database`).
   - User pusat/global dapat menggunakan unit `0` atau kosong sesuai kebijakan implementasi.
5. **Keamanan Login dan Password**:
   - Gunakan `password_hash()` dan `password_verify()`. Jangan menyimpan password plaintext atau MD5 baru.
   - Ikuti kebijakan kompleksitas password `basefw` (huruf besar, huruf kecil, angka, karakter khusus) serta aturan lockout (`login_max_failed_attempts`, `login_lock_minutes`).
   - Jangan pernah mengirimkan token atau session ID melalui parameter query URL.
6. **Session dan Audit**:
   - Sesi aktif dikelola pada tabel `sessions` dengan batas idle `session_idle_timeout_minutes`.
   - Pastikan aksi transaksi/mutasi penting mengaktifkan `actions.log = 1` agar terekam di `log_activity`.
7. **Setting Aplikasi**:
   - Simpan parameter operasional yang dinamis pada tabel `settings` dan baca melalui `SettingsHelper` atau `Database::get()`, jangan di-hardcode di kode aplikasi.
8. **Standar Antarmuka Admin (Sneat Bootstrap 5)**:
   - Gunakan komponen Sneat Bootstrap 5 (`card`, `row g-*`, `form-label`, `form-control`, `form-select`, `form-check`, `btn-sm`, serta ikon Boxicons `bx-*`).
   - Hindari pola template lama seperti `box`, `panel`, `jarviswidget`, `form-horizontal`, `pull-right`, `btn-default`, dan ikon `fa-*` pada modul baru.
   - `jsGrid` dapat digunakan untuk inline editing selama styling-nya diselaraskan dengan tema Sneat.
9. **Pemisahan Public View**:
   - Halaman publik dijalankan melalui `index.php`, `public/routes.php`, dan `template/public/`. Pisahkan secara tegas dari modul admin dan pastikan endpoint publik tervalidasi ketat.
10. **Disiplin Seed dan Migration**:
    - Catat setiap perubahan struktur database atau RBAC ke berkas SQL idempotent baru di `migrations/` serta perbarui `basefw.sql` untuk perubahan fondasi. Hindari perubahan skema DB manual tanpa jejak migrasi.
11. **CrudGenerator (Private Default)**:
    - Output default `CrudGenerator` menggunakan `option: 'admin'` dengan method `admin_list`, `admin_add`, `admin_update`, `admin_delete`, dan `admin_pdf` yang otomatis terdaftar pada `actions` dan grup `admin`.
    - Opsi endpoint `PUBLIC_*` hanya dicentang bila data memang ditujukan untuk akses anonymous read-only. Setelah memodifikasi generator, verifikasi ulang menggunakan skrip regresi yang tersedia.
12. **Pengembangan API Gateway (`DataInteropApi`)**:
    - Daftarkan route baru pada `modules/DataInteropApi/Config/routes.php` dan letakkan logika bisnis pada class service di `modules/DataInteropApi/Services/`.
    - Wajib menggunakan prepared statement PDO, mendokumentasikan parameter wajib pada key `required`, serta menghindari parameter JSON pada URL, penyusunan string JSON manual, maupun query string concatenation dari input pengguna.

---

## Pengujian dan Verifikasi

1. **Panduan Uji Fungsional E-Retribusi (`../DATA_TESTING_BASEFW.md`)**:
   Berisi **14 skenario uji terstruktur** berbasis data dummy (`../retribusi-data-dummy-basefw.sql`, periode 2022-2024) yang mencakup:
   - **Rusunawa** (5 skenario): pencarian kode tagihan serta pencarian nama penghuni pada `CatatanPembayaran`, pivot 12 bulan + export Excel pada `PembayaranBulanRusun`, filter `LapCatatanPembayaran`, dan piutang `LapPiutangRusunawa`.
   - **Pasar** (4 skenario): pencarian `CatatanPembayaranPasar`, pivot + export Excel `PembayaranBulanPasar`, `LapPembayaranPasar`, dan `LapPiutangPasar`.
   - **Sampah** (3 skenario): inquiry lunas `CatatanPembayaranSampah`, `LapPembayaranSampah`, dan `LapPiutangSampah`.
   - **Master Data** (2 skenario): CRUD tambah, ubah, dan hapus pada `MDPasar` serta `MDRusunawa`.

2. **Skrip Uji & Utilitas CLI (`tools/`)**:
   Jalankan dari direktori root `basefw/`:

   ```bash
   # Cek status seluruh 30 file migrasi SQL
   php tools/migrate.php status

   # Smoke test ringkasan 3 sektor dan tren 12 bulan dashboard retribusi
   php tools/test_dashboard_retribusi.php 2024

   # Uji regresi CrudGenerator (membuat dan membersihkan tabel/modul sementara di DB_FW_NAME)
   php tools/regression-crudgenerator.php
   ```
