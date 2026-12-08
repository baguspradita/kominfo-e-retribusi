# BASEFW

Base framework PHP + MySQL + jQuery AJAX yang diturunkan dari sistem existing `subdomain`.

## Isi Base

- Login/logout berbasis tabel `users` dan `sessions`
- Loader SPA via `main.php`, `service.php`, `app/main.js`, dan `app/module.js`
- Modul base: `Dashboard`, `UserManagement`, `UserOtoritas`, `UserInfo`, `LogActivity`, `CodeModule`, `CrudGenerator`, `SampleModule`, `SampleWindow`, `settingsAplikasi`
- Template admin Sneat dan library pendukung existing
- Seed database: `basefw.sql`

## Aturan Main Pengembangan Basefw

Basefw dipakai sebagai fondasi sistem baru, jadi setiap pengembangan sebaiknya mengikuti aturan berikut:

1. **Admin private by default**
   - Module admin harus lewat `service.php`, session login, tabel `actions`, dan otorisasi `group_has_actions`.
   - Endpoint public/anonymous hanya dibuat jika memang dibutuhkan, misalnya halaman berita atau form tamu.
   - Hindari memakai method `PUBLIC_*` untuk aksi yang mengubah data admin.

2. **Pola module standar**
   - Satu module memakai folder `modules/NamaModule/`.
   - File minimal: `NamaModule.php`, `NamaModule.js`, `NamaModule.html`, dan `style.css`.
   - Class PHP harus mengikuti nama module, misalnya `class UserInfo extends Database`.
   - Action backend memakai pola `option_action`, misalnya `user_list`, `user_save`, `post_list`.

3. **Database dan primary key**
   - Tabel baru dianjurkan memiliki kolom `id` auto increment sebagai primary key.
   - Jika tabel tidak memiliki `id`, CrudGenerator akan memakai primary key asli/manual; saat edit primary key dibuat readonly.
   - Untuk tabel master atau setting yang memakai key manual, pastikan primary key unik di database.

4. **User, unit, dan scope data**
   - Jika sistem memakai fitur unit user, aktifkan setting `user_unit_enabled`.
   - Module yang datanya harus dibatasi unit wajib memiliki kolom unit sesuai setting, defaultnya `id_unit_kerja`.
   - User super/global atau admin pusat dapat memakai unit `0`/kosong sesuai kebutuhan implementasi.

5. **Keamanan login dan password**
   - Password wajib disimpan dengan `password_hash`, bukan `md5` atau plaintext.
   - Verifikasi password memakai `password_verify`.
   - Policy password minimal mengikuti aturan basefw: huruf besar, huruf kecil, angka, karakter khusus, dan menolak password mudah.
   - Batas gagal login dikendalikan setting `login_max_failed_attempts` dan `login_lock_minutes`.
   - Token/session tidak boleh dikirim lewat parameter URL.

6. **Session dan audit**
   - Session aktif disimpan di tabel `sessions`.
   - Timeout idle dikendalikan setting `session_idle_timeout_minutes`.
   - Action penting sebaiknya mengaktifkan log melalui kolom `actions.log`.
   - Jika ada menu transaksi penting, pastikan aksesnya tercatat di `log_activity`.

7. **Setting aplikasi**
   - Konfigurasi yang mungkin berubah antar sistem disimpan di tabel `settings`.
   - Jangan hardcode nilai yang seharusnya bisa dikontrol admin, kecuali memang keputusan sementara dan dicatat.
   - Contoh setting: captcha, login lock, session timeout, user unit, komentar post.

8. **Tampilan admin**
   - UI admin mengikuti template Sneat.
   - Gunakan `card`, `row g-*`, `form-label`, `form-control`, `form-select`, `form-check`, `btn-sm`, dan ikon Boxicons.
   - Hindari pola lama seperti `box`, `panel`, `jarviswidget`, `form-horizontal`, `pull-right`, `btn-default`, dan ikon `fa-*` untuk module baru.
   - jsGrid boleh dipakai jika butuh inline editing, tetapi styling harus disesuaikan dengan Sneat.

9. **Public view**
   - Area public memakai `index.php`, `public/routes.php`, dan template public.
   - Public module harus dipisah jelas dari admin module.
   - Endpoint public hanya read-only atau menerima input yang memang aman dan tervalidasi.

10. **Seed dan migration**
   - Setelah perubahan database penting, update `basefw.sql`.
   - Jika perubahan perlu diterapkan ke database existing, buat file migration di folder `migrations/`.
   - Hindari perubahan manual DB tanpa catatan migration jika fitur tersebut akan dipakai ulang di sistem baru.

11. **CrudGenerator**
   - Hasil generate default adalah CRUD admin/private.
   - Opsi public read-only hanya dicentang untuk data yang memang boleh dibaca anonymous.
   - Opsi export dan unit scope dipilih sesuai kebutuhan module.
   - Setelah generator diubah, uji dengan generate ulang satu module contoh.

## Setup Lokal Laragon

1. Buat/import database dari `basefw.sql` ke MySQL.
2. Pastikan konfigurasi lokal ada di `lib/server/config.localhost.php`:
   - database: `basefw`
   - user: `root`
   - password: kosong
3. Akses aplikasi dari Laragon: `http://localhost/basefw/`
4. Login awal:
   - username: `admin`
   - password: `admin`

## Membuat Modul Baru

Modul mengikuti pola folder:

```text
modules/NamaModule/
  NamaModule.php
  NamaModule.js
  NamaModule.html
  style.css
```

Daftarkan modul dan action melalui menu developer atau isi tabel `modules`, `actions`, `group_has_modules`, dan `group_has_actions`.
## Migration tambahan

Jika database `basefw` sudah pernah di-import sebelum update User Management, jalankan file berikut di MySQL/phpMyAdmin:

```sql
migrations/2026_05_14_user_management_base.sql
```

Update ini menambahkan action `user_available`, `user_addExisting`, dan unique key `group_user_unique` pada `group_has_users`.
## Public View

Basefw menyediakan area publik tanpa login melalui `index.php`:

- `http://localhost/basefw/` untuk halaman publik
- `http://localhost/basefw/tamu` untuk contoh form publik
- `http://localhost/basefw/login.php` untuk login admin

File penting:

```text
public/routes.php
template/public/template.php
modules/PublicTamu/PublicTamu.php
migrations/2026_05_16_public_view.sql
```

Jika database sudah ada sebelumnya, jalankan migration public view agar tabel contoh `tamu` dan `kunjungan` tersedia.
## Post / Berita

Basefw sekarang memiliki konsep konten seperti CMS ringan:

- Admin mengelola berita melalui menu `Konten > Post / Berita`.
- Public melihat daftar berita di `http://localhost/basefw/berita`.
- Detail berita memakai route `http://localhost/basefw/berita/{slug}`.
- Komentar public dapat dimoderasi di tab `Komentar` pada modul Post.
- Komentar bisa dimatikan secara global dari tab `Setting`, dan bisa dimatikan per post dari editor post.

Jika database sudah ada sebelum fitur ini, jalankan migration:

```sql
migrations/2026_05_16_post_module.sql
```
## CrudGenerator Private Default

CrudGenerator sekarang menghasilkan CRUD admin/private secara default:

- JS hasil generate memakai `option: 'admin'`.
- PHP hasil generate memakai method `admin_list`, `admin_add`, `admin_update`, `admin_delete`, `admin_pdf`.
- Action admin otomatis didaftarkan ke tabel `actions` dan group `admin`.
- Endpoint `PUBLIC_*` hanya dibuat jika opsi `Buat endpoint public read-only` dicentang.

Dengan pola ini, hasil generate masuk mekanisme otorisasi basefw. PUBLIC hanya dipakai untuk endpoint yang memang anonymous.

## API Gateway / Data Interop

Basefw menyediakan entry point API terpisah melalui `api.php`:

```text
GET  /basefw/api.php/data-interop/health
POST /basefw/api.php/data-interop/example-inquiry
```

Route API didaftarkan di:

```text
modules/DataInteropApi/Config/routes.php
```

Service API diletakkan di:

```text
modules/DataInteropApi/Services/
```

Endpoint yang memakai `auth => true` membutuhkan header:

```http
Authorization: Bearer <api_key>
Content-Type: application/json
```

API key dikelola dari menu `Developer > API Client`. Key asli hanya ditampilkan sekali saat create/regenerate; database hanya menyimpan hash. Fitur awal yang tersedia: whitelist route, whitelist IP, rate limit per menit, dan log akses API.

Saat menambah endpoint baru, gunakan service class dan prepared statement. Hindari parameter JSON di URL, string JSON manual, dan query concat dari input user.
