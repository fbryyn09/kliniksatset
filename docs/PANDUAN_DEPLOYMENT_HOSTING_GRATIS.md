# Panduan Deployment Klinik Laravel ke Hosting Gratis

Proyek: **Sistem Informasi Klinik Umum (Laravel 13)**  
Penyedia rekomendasi: **InfinityFree** (gratis permanen, PHP 8.4, MySQL 8, tidak perlu kartu kredit, tidak ada iklan)  
Alternatif: **ByetHost** (jika butuh cron job)

---

## Daftar Isi

1. [Sebelum Memulai](#sebelum-memulai)
2. [Persiapan di Laptop (Lokal)](#persiapan-di-laptop-lokal)
3. [Pendaftaran InfinityFree](#pendaftaran-infinityfree)
4. [Upload File ke Server](#upload-file-ke-server)
5. [Buat Database MySQL](#buat-database-mysql)
6. [Konfigurasi `.env` Produksi](#konfigurasi-env-produksi)
7. [Set Document Root ke `/public`](#set-document-root-ke-public)
8. [Storage Symlink](#storage-symlink)
9. [Jalankan Migration & Seeder di Server](#jalankan-migration--seeder-di-server)
10. [Uji Aplikasi](#uji-aplikasi)
11. [Checklist Keamanan Produksi](#checklist-keamanan-produksi)
12. [Pemeliharaan Rutin](#pemeliharaan-rutin)
13. [Troubleshooting Cepat](#troubleshooting-cepat)

---

## 1. Sebelum Memulai

Pastikan di laptop Anda sudah tersedia:

- PHP 8.4 (sudah terpasang via Laragon/Herd)
- Composer 2.8.8 (sudah terpasang)
- Git (opsional)
- Akun email untuk pendaftaran hosting

**Catatan penting:** Hosting gratis biasanya **tidak menyediakan SSH** dan **tidak bisa menjalankan `composer install` atau `php artisan migrate` secara langsung di server**. Semua build dilakukan di laptop, lalu di-upload hasilnya.

---

## 2. Persiapan di Laptop (Lokal)

Jalankan perintah berikut di folder proyek `C:\laragon\www\klinik`:

```bash
# Masuk ke folder proyek
cd C:\laragon\www\klinik

# Install dependencies produksi (tanpa dev dependencies)
composer install --no-dev --optimize-autoloader

# Generate APP_KEY jika belum ada
php artisan key:generate --ansi

# Pastikan migrasi berhasil di lokal (database sqlite)
php artisan migrate --force

# Pastikan semua test lulus
vendor/bin/phpunit
```

Buat file `.env.production` sebagai cadangan (jangan langsung overwrite `.env` asli):

```ini
APP_NAME="Klinik Umum"
APP_ENV=production
APP_KEY=base64:...
APP_DEBUG=false
APP_URL=https://klinik-anda.lxi.be
APP_TIMEZONE=Asia/Jakarta
APP_LOCALE=id

LOG_CHANNEL=stack
LOG_LEVEL=error

DB_CONNECTION=mysql
DB_HOST=sqlxxx.infinityfree.com
DB_PORT=3306
DB_DATABASE=if0_xxxxxxxx_nama_db
DB_USERNAME=if0_xxxxxxxx
DB_PASSWORD=password_anda

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax

QUEUE_CONNECTION=sync

CACHE_STORE=database

# SMTP wajib untuk produksi agar OTP dan email konfirmasi benar-benar terkirim.
# Jangan gunakan MAIL_MAILER=log di produksi.
MAIL_MAILER=smtp
MAIL_HOST=smtp.penyedia-email.com
MAIL_PORT=587
MAIL_USERNAME=alamat@domain-anda.com
MAIL_PASSWORD=password_smtp
MAIL_FROM_ADDRESS="no-reply@domain-anda.com"
MAIL_FROM_NAME="${APP_NAME}"

# Email super admin awal harus email asli yang dapat menerima OTP.
SUPERADMIN_EMAIL=email-asli-anda@gmail.com

# Keamanan sistem (sesuaikan)
SECURITY_IDLE_TIMEOUT=300
SECURITY_IDLE_WARNING=60
SECURITY_LOGIN_MAX_ATTEMPTS=5
SECURITY_LOGIN_LOCKOUT_MINUTES=5
SECURITY_LOGIN_IP_MAX_ATTEMPTS=30
SECURITY_2FA_ENFORCED_ROLES=super_admin,admin
SECURITY_PASSWORD_MIN_LENGTH=12
SECURITY_EMAIL_OTP_EXPIRES_MINUTES=5
SECURITY_EMAIL_OTP_MAX_ATTEMPTS=5
SECURITY_EMAIL_OTP_LOCKOUT_MINUTES=5
SECURITY_SESSION_CONFIRMATION_MINUTES=10

# Syarat & Ketentuan
KETENTUAN_VERSI=2026-11-18
KETENTUAN_WAJIB_LOGIN_WEB=true
KETENTUAN_WAJIB_LOGIN_API=true
KETENTUAN_WAJIB_PENDAFTARAN=true
```

**Jangan upload `.env` asli yang berisi `APP_KEY` lokal yang mungkin tidak cocok.** Buat `.env` baru di server sesuai nilai di atas.

---

## 3. Pendaftaran InfinityFree

1. Buka https://infinityfree.com/
2. Klik **Create Free Account**
3. Isi email dan buat password
4. Setelah verifikasi email, login ke panel (client area)
5. Buat akun hosting baru:
   - Pilih **Free Hosting**
   - Pilih subdomain gratis (contoh: `klinik-febrian.lxi.be`) atau bawa domain sendiri
   - Klik **Create Account**
6. Tunggu hingga akun aktif (biasanya beberapa menit)

---

## 4. Upload File ke Server

InfinityFree menyediakan **File Manager** di panel dan juga akses **FTP**.

### Opsi A: File Manager (paling mudah)
1. Masuk ke panel InfinityFree → klik akun hosting → **File Manager**
2. Masuk ke folder `htdocs` (atau `public_html`, tergantung panel)
3. Hapus file default (contoh: `default.html`, `index.html` bawaan)
4. Upload seluruh isi folder proyek Anda:
   - `app/`
   - `bootstrap/`
   - `config/`
   - `database/`
   - `public/`
   - `resources/`
   - `routes/`
   - `storage/`
   - `vendor/` (hasil `composer install --no-dev` di laptop)
   - `artisan`
   - `composer.json`, `composer.lock`
   - `.env` (hasil produksi)
   - `server.php` (jika ada, untuk kompatibilitas shared hosting)

**Catatan:** Jika ukuran `vendor/` terlalu besar untuk upload lewat browser, Anda bisa:
- Compress folder `vendor` menjadi ZIP di laptop, upload, lalu extract di File Manager, atau
- Upload semua kecuali `vendor`, lalu hubungi support InfinityFree apakah mereka bisa mengaktifkan Composer di server (biasanya tidak di gratis).

### Opsi B: FTP (FileZilla)
1. Dapatkan kredensial FTP di panel InfinityFree (FTP Host, Username, Password)
2. Buka FileZilla → Site Manager → New Site
3. Protokol: FTP, Enkripsi: Require explicit FTP over TLS
4. Masukkan host, user, pass, port 21
5. Upload ke folder `htdocs/`

---

## 5. Buat Database MySQL

1. Di panel InfinityFree, cari menu **MySQL Databases** atau **Databases**
2. Buat database baru (nama akan otomatis diawali prefix, contoh: `if0_xxxxxxxx_klinik`)
3. Buat user database baru dan password
4. Tambahkan user ke database dengan semua privileges
5. Catat detail berikut:
   - Database Name
   - Database Username
   - Database Password
   - Database Host (biasanya `sqlxxx.infinityfree.com`, bukan `localhost`)

Buka phpMyAdmin dari panel untuk memverifikasi database kosong telah dibuat.

---

## 6. Konfigurasi `.env` Produksi

Di File Manager server, buat atau edit file `.env` di root proyek (sama level dengan `artisan`):

```ini
APP_NAME="Klinik Umum"
APP_ENV=production
APP_KEY=base64:xxxxxxxxxxxxxxxxxxxxxxxxxxxxxx
APP_DEBUG=false
APP_URL=https://klinik-anda.lxi.be
APP_TIMEZONE=Asia/Jakarta
APP_LOCALE=id
APP_FALLBACK_LOCALE=en

LOG_CHANNEL=stack
LOG_LEVEL=error

DB_CONNECTION=mysql
DB_HOST=sqlxxx.infinityfree.com
DB_PORT=3306
DB_DATABASE=if0_xxxxxxxx_klinik
DB_USERNAME=if0_xxxxxxxx
DB_PASSWORD=password_anda

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax

QUEUE_CONNECTION=sync

CACHE_STORE=database

# SMTP wajib untuk produksi agar OTP dan email konfirmasi benar-benar terkirim.
MAIL_MAILER=smtp
MAIL_HOST=smtp.penyedia-email.com
MAIL_PORT=587
MAIL_USERNAME=alamat@domain-anda.com
MAIL_PASSWORD=password_smtp
MAIL_FROM_ADDRESS="no-reply@domain-anda.com"
MAIL_FROM_NAME="${APP_NAME}"

# Email super admin awal harus email asli yang dapat menerima OTP.
SUPERADMIN_EMAIL=email-asli-anda@gmail.com

SECURITY_IDLE_TIMEOUT=300
SECURITY_IDLE_WARNING=60
SECURITY_LOGIN_MAX_ATTEMPTS=5
SECURITY_LOGIN_LOCKOUT_MINUTES=5
SECURITY_LOGIN_IP_MAX_ATTEMPTS=30
SECURITY_2FA_ENFORCED_ROLES=super_admin,admin
SECURITY_PASSWORD_MIN_LENGTH=12
SECURITY_EMAIL_OTP_EXPIRES_MINUTES=5
SECURITY_EMAIL_OTP_MAX_ATTEMPTS=5
SECURITY_EMAIL_OTP_LOCKOUT_MINUTES=5
SECURITY_SESSION_CONFIRMATION_MINUTES=10

KETENTUAN_VERSI=2026-11-18
KETENTUAN_WAJIB_LOGIN_WEB=true
KETENTUAN_WAJIB_LOGIN_API=true
KETENTUAN_WAJIB_PENDAFTARAN=true
```

**Penting:** `APP_DEBUG=false` di produksi. Jika salah, error detail akan muncul di browser dan berisiko bocorkan informasi sensitif.

---

## 7. Set Document Root ke `/public`

Laravel mengharapkan request web masuk melalui folder `public/` (karena di sana ada `index.php`).

Di panel InfinityFree:
1. Cari menu **Domains** atau **Manage Domain**
2. Pilih domain/subdomain Anda
3. Ubah **Document Root** / **Web Directory** dari `htdocs` menjadi `htdocs/public` (atau sesuai struktur tempat Anda menaruh file Laravel)

**Jika panel tidak menyediakan opsi document root:**
- Pindahkan seluruh isi folder `public/` ke root `htdocs/`
- Dan sesuaikan path di `index.php` jika diperlukan (tidak disarankan, lebih baik pilih panel yang mendukung custom document root)

---

## 8. Storage Symlink

Laravel menyimpan file unggahan di `storage/app/public` yang harus accessible via web di `public/storage`.

Jika panel menyediakan terminal/SSH (jarang di gratis), jalankan:
```bash
php artisan storage:link
```

**Jika tidak ada terminal:**
Buat symlink secara manual lewat File Manager atau PHP. Buat file sementara `link.php` di root:

```php
<?php
$target = __DIR__.'/storage/app/public';
$link = __DIR__.'/public/storage';
if (!file_exists($link)) {
    symlink($target, $link);
    echo "Symlink created: public/storage -> storage/app/public";
} else {
    echo "Symlink already exists.";
}
```
- Upload `link.php`, buka di browser (`https://klinik-anda.lxi.be/link.php`), lalu **hapus segera setelah berhasil**.

---

## 9. Jalankan Migration & Seeder di Server

**Masalah:** Hosting gratis biasanya tidak bisa menjalankan `php artisan migrate` secara langsung.

**Solusi:**
- **Opsi A:** Export database lokal (SQLite) yang sudah di-migrasi dan di-seed, lalu import via phpMyAdmin di server.
- **Opsi B:** Jika panel InfinityFree menyediakan fitur "Run Command" atau terminal, jalankan:
  ```bash
  php artisan migrate --force
  php artisan db:seed --class=DatabaseSeeder --force
  ```

**Rekomendasi untuk tugas kuliah/demo:**
1. Di laptop, pastikan `database/database.sqlite` sudah berisi semua tabel dan data demo.
2. Export struktur + data ke file SQL.
3. Import via phpMyAdmin di panel InfinityFree.
4. Pastikan tabel berikut ada: `pengguna`, `peran`, `pasien`, `dokter`, `jadwal_dokter`, `kunjungan`, `rekam_medis`, `resep`, `detail_resep`, `obat`, `riwayat_stok_obat`, `tagihan`, `pembayaran`, `pendaftaran_online`, `log_aktivitas`, `login_attempts`, `personal_access_tokens`, `persetujuan_ketentuan`, `sessions`, `cache`, `jobs`, `failed_jobs`, `password_reset_tokens`.

---

## 10. Uji Aplikasi

Setelah semuanya siap, buka `https://klinik-anda.lxi.be` dan uji:

| Fitur | Tes |
|---|---|
| Halaman utama / redirect ke login | ✅ |
| Login web (admin / dokter / petugas) | ✅ |
| Syarat & Ketentuan wajib disetujui | ✅ |
| 2FA (aktifkan & verifikasi) | ✅ |
| Lupa / reset kata sandi | ✅ |
| Ganti kata sandi | ✅ |
| Dashboard per role | ✅ |
| CRUD pasien, dokter, obat | ✅ |
| Kunjungan & antrean | ✅ |
| Resep & dispensing | ✅ |
| Tagihan & pembayaran | ✅ |
| Pendaftaran online | ✅ |
| Laporan & log aktivitas | ✅ |
| Logout | ✅ |

Jika ada error `Whoops` atau halaman kosong, periksa:
- `storage/logs/laravel.log` via File Manager
- Pastikan `APP_DEBUG=false` (jika ingin lihat error detail, ubah sementara ke `true`, lalu kembalikan ke `false`)
- Pastikan folder `storage/` dan `bootstrap/cache/` bisa ditulis (permission `755` atau `777` jika diperlukan)

---

## 11. Checklist Keamanan Produksi

| Item | Status |
|---|---|
| `APP_DEBUG=false` | ☐ |
| `APP_KEY` sudah di-generate | ☐ |
| `SESSION_SECURE_COOKIE=true` | ☐ |
| `SESSION_HTTP_ONLY=true` | ☐ |
| Database user hanya punya akses ke DB Klinik saja | ☐ |
| Backup database rutin (manual via phpMyAdmin export) | ☐ |
| Tidak menyimpan `.env` di folder `public/` | ☐ |
| Folder `vendor/` tidak diakses langsung dari browser | ☐ |
| `MAIL_MAILER=smtp` dan email OTP/konfirmasi sudah diuji ke inbox asli | ☐ |
| `SUPERADMIN_EMAIL` memakai email asli yang dapat menerima OTP | ☐ |
| Admin/superadmin minimal 2 akun (hindari lockout total) | ☐ |

---

## 12. Pemeliharaan Rutin

Karena hosting gratis biasanya **tidak ada cron job otomatis** (InfinityFree telah mematikannya sejak 2023), lakukan secara manual:

- **Setiap bulan:** Export database via phpMyAdmin sebagai backup
- **Setiap minggu:** Periksa `storage/logs/laravel.log` apakah ada error berulang
- **Saat ada update kode:** Ulangi langkah `composer install --no-dev` di laptop, upload ulang file yang berubah

Jika Anda butuh cron otomatis untuk command `security:prune-login-attempts`, pertimbangkan pindah ke **ByetHost** (menawarkan cron di gratis) atau gunakan layanan cron eksternal gratis (seperti cron-job.org) yang memanggil URL `https://klinik-anda.lxi.be/cron-security` (jika Anda membuat route khusus untuk itu).

---

## 13. Troubleshooting Cepat

| Masalah | Solusi |
|---|---|
| Halaman putih / 500 Error | Periksa `APP_DEBUG`, lihat `storage/logs/laravel.log`, pastikan `vendor/` terupload lengkap |
| Tidak bisa login | Pastikan `SESSION_DRIVER=database` dan tabel `sessions` sudah ada di DB |
| Gambar / file tidak muncul | Jalankan `storage:link` atau buat symlink manual |
| CSS / JS tidak load | Jalankan `npm run build` di laptop dan upload ulang `public/build/` |
| Database connection error | Periksa `DB_HOST` (bukan `localhost`), coba hubungi support InfinityFree untuk host yang benar |
| Terkunci login (lockout) | Hapus baris terkait di tabel `login_attempts` via phpMyAdmin, atau reset manual `terkunci_sampai` dan `diblokir_pada` di tabel `pengguna` |

---

## Kontak & Sumber

- InfinityFree: https://infinityfree.com/
- ByetHost (alternatif): https://byet.host/
- Dokumentasi Laravel 13: https://laravel.com/docs/13.x

---

> **Peringatan:** Hosting gratis cocok untuk demo, tugas kuliah, dan pengujian. Untuk data pasien yang sensitif dan produksi nyata, pertimbangkan layanan berbayar dengan enkripsi at-rest, backup otomatis, dan dukungan teknis.
