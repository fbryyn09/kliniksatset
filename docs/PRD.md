# PRD — Sistem Informasi Pelayanan Klinik Umum

Dokumen ini memecah kebutuhan PRD menjadi fase implementasi yang dapat
dikerjakan bertahap. Setiap fase harus selesai dan terverifikasi sebelum fase
berikutnya dimulai.

## Ringkasan Fase

| Fase | Fokus | Status |
| --- | --- | --- |
| 0 | Stabilisasi fondasi aplikasi | Selesai |
| 1 | Master data pasien | Selesai |
| 2 | Kunjungan dan antrean | Selesai |
| 3 | Obat dan stok | Selesai |
| 4 | Resep dan dispensing | Selesai |
| 5 | Tagihan dan pembayaran | Selesai |
| 6 | Laporan dan audit | Selesai |
| 7 | Pendaftaran online | Selesai |

---

## Fase 0 — Stabilisasi Fondasi

**Tujuan:** menyiapkan fondasi teknis yang konsisten sebelum menambah modul
bisnis baru.

**Cakupan yang sudah dikerjakan:**

- Enum `App\Enums\StatusKunjungan` sebagai sumber tunggal label, badge, dan
  aturan transisi status kunjungan.
- Pemisahan dashboard admin, dokter, dan petugas ke `DashboardController`
  dengan statistik nyata dari database.
- Penambahan kolom pelacakan kunjungan: `waktu_daftar`, `waktu_dipanggil`,
  `waktu_selesai`, dan `alasan_batal`.
- Index pelaporan untuk tabel `pasien`, `kunjungan`, `obat`, `tagihan`, dan
  `pembayaran`.
- Factory untuk `User`, `Peran`, `Pasien`, `Dokter`, `JadwalDokter`, dan
  `Kunjungan`.
- Feature test untuk autentikasi, master pasien, kunjungan, antrean, dan
  dashboard.
- Konfigurasi nama aplikasi, locale Indonesia, dan timezone `Asia/Jakarta`.
- Build aset Vite untuk memastikan manifest tersedia.

**Kriteria selesai:**

- `php artisan migrate` berhasil.
- `php artisan test --compact` lulus seluruhnya.
- Dashboard setiap peran menampilkan data sesuai hak aksesnya.
- Tidak ada error render Blade pada halaman utama.

---

## Fase 1 — Master Data Pasien

**Tujuan:** memastikan data identitas pasien dapat dicari, dilihat, dan
dikelola dengan aman.

**Cakupan yang sudah dikerjakan:**

- Pencarian pasien berdasarkan nama, NIK, atau nomor rekam medis.
- Pagination dengan mempertahankan parameter pencarian.
- Halaman detail pasien menampilkan riwayat kunjungan dan diagnosis terakhir.
- Tombol daftar kunjungan langsung dari profil pasien dengan NIK terisi
  otomatis.
- Pasien yang sudah memiliki riwayat kunjungan tidak dapat dihapus.
- Prefill NIK dan pencarian otomatis pada formulir pendaftaran kunjungan.

**Kriteria selesai:**

- Pencarian mengembalikan hasil yang tepat untuk nama, NIK, dan nomor RM.
- Riwayat kunjungan tampil terurut dari yang terbaru.
- Penghapusan pasien dengan riwayat kunjungan ditolak dengan pesan yang jelas.

---

## Fase 2 — Kunjungan dan Antrean

**Tujuan:** menyediakan alur pendaftaran, pemanggilan, pemeriksaan, dan
penyelesaian kunjungan yang konsisten.

**Cakupan yang sudah dikerjakan:**

- Pendaftaran kunjungan dengan pasien baru atau pasien lama berdasarkan NIK.
- Validasi jadwal dokter dan kuota pasien pada tanggal kunjungan.
- Penguncian proses pendaftaran dengan `Cache::lock` agar nomor antrean tidak
  duplikat saat ada pendaftaran bersamaan.
- Nomor antrean otomatis per tanggal kunjungan.
- Tiket antrean yang dapat dicetak.
- Filter daftar kunjungan berdasarkan pasien, tanggal, dokter, dan status.
- Alur status: `menunggu` → `dipanggil` → `diperiksa` → `selesai`, dengan
  cabang `batal` dan `tidak_hadir`.
- Pembatalan kunjungan wajib menyertakan alasan.
- Antrean dokter hanya menampilkan pasien milik dokter yang sedang login.
- Pemeriksaan pasien menyimpan rekam medis dan menyelesaikan kunjungan.
- Tombol **Selesai Pemeriksaan** dapat diakses langsung dari dashboard dokter,
  antrean dokter, dan detail kunjungan tanpa harus membuka formulir pemeriksaan.
- Detail kunjungan menampilkan identitas pasien, dokter, rekam medis, resep,
  dan tagihan bila tersedia.

**Kriteria selesai:**

- Pendaftaran pasien baru membuat data pasien dan kunjungan dalam satu
  transaksi.
- Kuota penuh atau dokter tanpa jadwal ditolak dengan pesan validasi.
- Transisi status yang tidak valid ditolak.
- Dokter tidak dapat mengakses kunjungan milik dokter lain.
- Tiket menampilkan nomor antrean, identitas pasien, dokter, dan jadwal.

---

## Fase 3 — Obat dan Stok

**Tujuan:** mengelola master obat, stok masuk/keluar, dan peringatan stok
minimum.

**Cakupan yang sudah dikerjakan:**

- CRUD obat dengan pencarian, filter status aktif/nonaktif, dan filter stok
  menipis.
- Formulir obat mencatat stok awal dan otomatis membuat riwayat stok masuk.
- Mutasi stok masuk dan keluar melalui transaksi database dengan
  `lockForUpdate`, sehingga stok tidak dapat menjadi negatif.
- Setiap mutasi tercatat di `riwayat_stok_obat` beserta stok sebelum, stok
  sesudah, petugas, dan keterangan.
- Detail obat menampilkan informasi harga, tanggal kedaluwarsa, status aktif,
  dan riwayat mutasi stok.
- Tombol aktif/nonaktif obat dan perlindungan agar obat yang sudah dipakai
  resep tidak dapat dihapus.
- Ringkasan total obat, obat aktif, dan stok menipis pada halaman daftar obat.

**Kriteria selesai:**

- Setiap perubahan stok tercatat di `riwayat_stok_obat`.
- Stok akhir selalu sesuai dengan akumulasi riwayat.
- Petugas dapat melihat daftar obat yang perlu ditambah stoknya.
- Mutasi stok keluar melebihi stok tersedia ditolak dengan pesan validasi.

---

## Fase 4 — Resep dan Dispensing

**Tujuan:** menghubungkan hasil pemeriksaan dokter dengan pengambilan obat di
farmasi.

**Cakupan yang sudah dikerjakan:**

- Dokter membuat resep langsung dari detail kunjungan setelah rekam medis
  tersimpan.
- Formulir resep mendukung banyak item obat dengan dosis, aturan pakai, dan
  catatan per item.
- Harga satuan diambil dari harga jual obat saat resep dibuat.
- Validasi ketersediaan dan status aktif obat sebelum resep disimpan.
- Antrean resep di farmasi dengan filter pasien dan status.
- Alur status resep: `menunggu` → `disiapkan` → `diserahkan`, dengan cabang
  `dibatalkan`.
- Pengurangan stok otomatis dan pencatatan riwayat stok keluar saat obat
  diserahkan.
- Pembatalan resep tidak mengubah stok.
- Detail resep menampilkan informasi pasien, dokter, item obat, total biaya, dan
  aksi farmasi.

**Kriteria selesai:**

- Resep hanya dapat dibuat untuk kunjungan yang sudah diperiksa.
- Dispensing mengurangi stok dan mencatat riwayat stok.
- Resep yang dibatalkan tidak mengubah stok.
- Obat tidak dapat diserahkan sebelum resep berstatus disiapkan.

---

## Fase 5 — Tagihan dan Pembayaran

**Tujuan:** menghasilkan tagihan otomatis dari kunjungan dan mencatat
pembayaran pasien.

**Cakupan yang sudah dikerjakan:**

- Pembuatan tagihan dari biaya pemeriksaan, obat, tindakan, dan biaya lain.
- Biaya obat dihitung otomatis dari resep yang tidak dibatalkan.
- Nomor tagihan otomatis dengan format `INV-YYYYMMDDHHMMSS-XXXX`.
- Pencatatan pembayaran sebagian atau penuh beserta metode pembayaran.
- Status tagihan: `belum_bayar`, `sebagian`, `lunas`, dihitung otomatis dari
  total pembayaran.
- Pencegahan tagihan ganda untuk satu kunjungan.
- Pencegahan pembayaran melebihi sisa tagihan.
- Riwayat pembayaran pada halaman detail tagihan.
- Ringkasan nilai tagihan dan jumlah tagihan per status pada halaman daftar.

**Kriteria selesai:**

- Total tagihan sama dengan jumlah komponen biaya.
- Status tagihan berubah otomatis berdasarkan total pembayaran.
- Pembayaran tidak dapat melebihi sisa tagihan.

**Catatan tambahan Fase 0–5:**

- Tombol **Selesai Pemeriksaan** tersedia langsung dari dashboard dokter,
  antrean dokter, dan detail kunjungan.
- Detail kunjungan dokter menampilkan resep dan tagihan bila sudah tersedia.
- Biaya pemeriksaan default dapat diatur melalui `KLINIK_BIAYA_PEMERIKSAAN`
  (default Rp 50.000).

---

## Fase 6 — Laporan dan Audit

**Tujuan:** menyediakan laporan operasional dan jejak aktivitas pengguna.

**Cakupan yang sudah dikerjakan:**

- Halaman laporan admin dengan filter `dari`, `sampai`, dan `dokter_id`.
- Ringkasan total kunjungan, kunjungan efektif, total tagihan, total dibayar,
  sisa tagihan, nilai stok, dan jumlah stok menipis.
- Laporan kunjungan harian beserta rincian status dan rekap per dokter.
- Laporan pendapatan harian dan komposisi per metode pembayaran.
- Laporan obat terlaris berdasarkan resep yang sudah diserahkan serta daftar
  obat dengan stok menipis.
- Ekspor CSV untuk jenis `kunjungan`, `pendapatan`, dan `obat`, mengikuti
  filter periode dan dokter yang sedang aktif.
- Halaman log aktivitas dengan filter pencarian, jenis aktivitas, status, dan
  rentang tanggal, plus ringkasan total, hari ini, berhasil, dan gagal.
- Helper `LogAktivitas::catat()` dipakai pada login/logout, master pasien,
  kunjungan, rekam medis, obat/stok, resep, dispensing, tagihan, pembayaran,
  dan pendaftaran online. Kegagalan pencatatan log tidak menggagalkan aksi
  utama.

**Kriteria selesai:**

- Angka laporan sesuai dengan data transaksi.
- Filter tanggal dan dokter bekerja konsisten.
- Aksi perubahan data penting tercatat di log aktivitas.
- Hanya admin yang dapat mengakses laporan, ekspor, dan log audit.

---

## Fase 7 — Pendaftaran Online

**Tujuan:** memungkinkan pasien mendaftar tanpa harus datang ke loket.

**Cakupan yang sudah dikerjakan:**

- Halaman publik `/pendaftaran-online` dengan formulir pasien baru dan lama.
- Pencarian NIK melalui endpoint `cek-pasien` untuk mengisi otomatis data
  pasien lama.
- Pemilihan tanggal kunjungan dan dokter melalui endpoint `jadwal` yang
  menampilkan sisa kuota secara real-time.
- Kuota online dihitung dari kunjungan aktif ditambah pendaftaran berstatus
  `menunggu_verifikasi` dan `diterima`, sehingga pendaftaran online tidak
  melebihi kuota dokter.
- Status pendaftaran memakai enum `StatusPendaftaranOnline`:
  `menunggu_verifikasi`, `diterima`, `ditolak`, dan `hadir`.
- Halaman cek status publik berdasarkan kombinasi NIK dan tanggal lahir.
- Halaman verifikasi petugas untuk mencari, memfilter, menerima, menolak
  dengan alasan wajib, dan mengonversi pendaftaran menjadi kunjungan.
- Konversi membuat data pasien bila belum ada, membuat `Kunjungan` dengan
  `asal_pendaftaran = online` dan status `menunggu`, serta nomor antrean yang
  tetap diserialisasi dengan `Cache::lock`.
- Setelah konversi, status pendaftaran menjadi `hadir` dan tertaut ke
  `pasien_id`.
- Setiap aksi penting pendaftaran online dicatat di log aktivitas.

**Kriteria selesai:**

- Pendaftaran online tidak melebihi kuota dokter.
- Petugas dapat memverifikasi dan mengubahnya menjadi kunjungan.
- Pasien dapat melihat status pendaftarannya.
- Dokter tidak dapat mengakses halaman verifikasi pendaftaran online.

**Catatan tambahan Fase 6–7:**

- Laporan admin tersedia di `/laporan`, ekspor di `/laporan/export`, dan log
  audit di `/laporan/log-aktivitas`.
- Formulir publik tersedia di `/pendaftaran-online`, cek status di
  `/pendaftaran-online/status`, dan verifikasi petugas di
  `/petugas/pendaftaran-online`.
- Seluruh alur Fase 6–7 tercakup oleh `LaporanTest` dan
  `PendaftaranOnlineTest` (21 test, 100 assertion).

---

## Verifikasi

Jalankan perintah berikut setelah setiap fase:

```bash
php artisan migrate
php artisan test --compact
vendor/bin/pint --format agent
npm run build
```
