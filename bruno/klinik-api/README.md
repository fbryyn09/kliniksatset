# Koleksi Bruno - Klinik API v1

Koleksi ini berisi seluruh endpoint REST API aplikasi klinik dengan path
`/api/v1`. Autentikasi memakai **personal access token Sanctum** (Bearer
token) yang berlaku **7 hari**.

## Mulai cepat (GUI Bruno)

1. Pastikan aplikasi bisa dibuka di browser, misalnya
   `http://klinik.test` (Laragon) atau `http://localhost:8000`
   (`php artisan serve`).
2. Di Bruno: **Open Collection** → pilih folder `bruno/klinik-api`.
3. Pilih environment **Local** pada dropdown environment (kanan atas).
4. Buka `01 - Autentikasi` → `Login (simpan token)` → klik **Send**.
   Respons `200` berisi `data.token`; script menyimpannya ke variabel
   `token`.
5. Coba `01 - Autentikasi` → `Profil Saya` (harus `200`) atau folder
   `03 - Pasien` → `Daftar Pasien`.

Kalau `base_url` perlu diganti (misalnya memakai `klinik.test`), ubah dua
baris berikut di `environments/Local.bru`:

```
host: http://klinik.test
base_url: http://klinik.test/api/v1
```

## Menjalankan lewat CLI (opsional)

Butuh Node.js. Jalankan dari **dalam** folder koleksi:

```powershell
cd bruno/klinik-api
npx --yes @usebruno/cli run "14-util/01-health-check.bru" --env Local
npx --yes @usebruno/cli run "01-autentikasi/01-login.bru" --env Local
npx --yes @usebruno/cli run "01-autentikasi/02-profil-saya.bru" --env Local
```

Satu file request bisa dipilih langsung; menjalankan satu folder berarti
menjalankan semua request di folder tersebut secara berurutan.

## Prasyarat

1. Dependensi terpasang dan database sudah di-seed.
2. Server berjalan:

   ```bash
   php artisan serve
   ```

   Secara bawaan aplikasi berjalan di `http://localhost:8000`.

3. Bila konfigurasi sempat di-cache dan perilaku API tidak sesuai, jalankan:

   ```bash
   php artisan config:clear
   ```

## Impor koleksi

1. Buka aplikasi Bruno.
2. Pilih **Open Collection** lalu arahkan ke folder `bruno/klinik-api`.
3. Pada pojok kanan atas, pilih environment **Local**.
4. Bila `environments/Local.bru` belum ada (file ini di-gitignore), salin
   dari `Local.example.bru`:

   ```powershell
   Copy-Item bruno/klinik-api/environments/Local.example.bru `
             bruno/klinik-api/environments/Local.bru
   ```

## Alur pemakaian

1. Jalankan request **01 - Autentikasi > Login (simpan token)**.
   Script post-response menyimpan `data.token` ke variabel environment
   `token`, sehingga request lain otomatis memakai header
   `Authorization: Bearer {{token}}`.
2. Untuk endpoint dengan peran berbeda, login ulang memakai kredensial yang
   sesuai (`email`/`password`, `dokter_email`/`dokter_password`, atau
   `petugas_email`/`petugas_password`).
3. Request **Tambah** menyimpan id hasil respons ke variabel seperti
   `pasien_id`, `dokter_id`, `jadwal_id`, `kunjungan_id`, `resep_id`,
   `obat_id`, `tagihan_id`, `pendaftaran_id`, dan `pengguna_id`.
4. Jalankan **Logout** bila selesai; script-nya mengosongkan variabel
   `token`.

## Variabel environment

| Variabel | Keterangan |
| --- | --- |
| `host` | Alamat server tanpa `/api/v1`, dipakai health check. |
| `base_url` | `http://localhost:8000/api/v1`. |
| `token` | Diisi otomatis oleh request Login. |
| `email`, `password` | Akun default (admin demo). |
| `superadmin_email`, `superadmin_password` | Akun super admin untuk pengelolaan penuh. |
| `dokter_email`, `dokter_password` | Akun dokter untuk endpoint pemeriksaan. |
| `petugas_email`, `petugas_password` | Akun petugas untuk farmasi dan tagihan. |
| `ketentuan_versi` | Versi dokumen Syarat & Ketentuan yang berlaku (`KETENTUAN_VERSI`). |
| `tanggal_kunjungan` | Tanggal pendaftaran/kunjungan (format `YYYY-MM-DD`). Bawaan: Senin berikutnya agar jadwal demo tersedia. |
| `tanggal_laporan` | Periode laporan (format `YYYY-MM-DD`). |
| `pasien_id`, `dokter_id`, `jadwal_id`, `kunjungan_id`, `resep_id`, `obat_id`, `tagihan_id`, `pendaftaran_id`, `pengguna_id`, `token_id` | Id acuan request detail/aksi. |

Nilai id bawaan mengikuti data demo (`DemoDataSeeder`). Ganti sesuai data
yang tersedia di database Anda.

## Akun demo

| Peran | Email | Password |
| --- | --- | --- |
| Super Admin | `superadmin@klinik.com` | `SuperAdminKlinik123!` |
| Admin | `admin@klinik.com` | `AdminKlinik123!` |
| Dokter | `dokter@klinik.com` | `DokterKlinik123!` |
| Petugas Klinik | `petugas@klinik.com` | `PetugasKlinik123!` |

Akun dengan peran yang diwajibkan 2FA (`SECURITY_2FA_ENFORCED_ROLES`) harus
mengirim `kode_2fa` atau `recovery_code` saat login. Saat persetujuan ketentuan
diwajibkan (`KETENTUAN_WAJIB_LOGIN_API=true`), request Login juga harus mengirim
`setuju_tos: true` dan `versi_ketentuan` yang sesuai; jika belum disetujui,
respons `422` dapat berisi `data.terms_required=true`. Endpoint
`POST /auth/ketentuan/terima` (Bearer token) dapat dipakai untuk mencatat
persetujuan versi berjalan. Pendaftaran online publik (`POST /pendaftaran-online`)
juga wajib menyertakan `setuju_ketentuan: true` dan `versi_ketentuan` saat
`KETENTUAN_WAJIB_PENDAFTARAN=true`.

## Struktur folder

| Folder | Cakupan |
| --- | --- |
| `01-autentikasi` | Login, profil, token, logout, ganti password, 2FA. |
| `02-dashboard` | Dashboard admin, petugas, dan dokter. |
| `03-pasien` | CRUD pasien (admin). |
| `04-dokter` | CRUD dokter dan jadwal praktik. |
| `05-kunjungan` | Pendaftaran, status antrean, tiket, pembatalan. |
| `06-pemeriksaan-dokter` | Antrean dokter, rekam medis, resep. |
| `07-obat` | CRUD obat, mutasi stok, riwayat stok. |
| `08-farmasi` | Penyiapan, penyerahan, pembatalan resep. |
| `09-tagihan` | Tagihan dan pembayaran. |
| `10-pendaftaran-online` | Endpoint publik dan verifikasi petugas. |
| `11-laporan` | Ringkasan laporan dan ekspor CSV. |
| `12-pengguna` | Manajemen akun dan daftar peran. |
| `13-log-aktivitas` | Audit aktivitas. |
| `14-util` | Health check `/api/tes`. |

## Format respons

Sukses:

```json
{
  "success": true,
  "message": "Pesan bahasa Indonesia.",
  "data": {},
  "meta": {}
}
```

Gagal:

```json
{
  "success": false,
  "message": "Pesan bahasa Indonesia.",
  "errors": {
    "field": ["Penjelasan kesalahan."]
  }
}
```

Kode status yang dipakai: `200`, `201`, `401` (belum login/token tidak
valid), `403` (peran tidak diizinkan), `404` (data tidak ditemukan),
`422` (validasi/aturan bisnis), `423` (akun terkunci), dan `429`
(rate limit).

## Pemecahan masalah

| Gejala | Penyebab & solusi |
| --- | --- |
| `Could not connect` / `ECONNREFUSED` | Server belum jalan. Buka `http://localhost:8000` di browser, atau nyalakan Laragon dan pakai `http://klinik.test`. |
| `401 Unauthenticated` | Token kosong/kedaluwarsa. Jalankan ulang request Login. |
| `403 Anda tidak memiliki akses` | Token milik peran lain. Login ulang dengan `dokter_email` atau `petugas_email`. |
| `422 Data yang dikirim tidak valid` | Body belum sesuai aturan validasi (lihat `errors` pada respons). |
| `429 Too Many Requests` | Kena rate limit (60/menit untuk endpoint terautentikasi). Tunggu satu menit. |
| `Skipping invalid file ... .bru` di CLI | Blok `body:json`/`script:*` kehilangan indentasi. Baris `}` di dalam blok wajib menjorok minimal 2 spasi. |

## Catatan penting

- Login dibatasi rate limiter; endpoint terautentikasi dibatasi 60
  request/menit per pengguna.
- Tanggal kunjungan harus hari ini atau setelahnya, dan dokter harus
  memiliki jadwal aktif pada hari tersebut.
- Menghapus pasien/dokter/obat yang sudah punya riwayat akan ditolak
  dengan `422`; nonaktifkan data tersebut sebagai gantinya.
- Endpoint publik (login, pendaftaran online, health check) memakai
  `auth: none`.
