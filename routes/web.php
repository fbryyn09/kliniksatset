<?php

use App\Http\Controllers\Auth\ForcePasswordChangeController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Auth\TwoFactorChallengeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DispensingController;
use App\Http\Controllers\DokterController;
use App\Http\Controllers\JadwalDokterController;
use App\Http\Controllers\KeamananController;
use App\Http\Controllers\KetentuanController;
use App\Http\Controllers\KunjunganController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\LogAktivitasController;
use App\Http\Controllers\ObatController;
use App\Http\Controllers\PasienController;
use App\Http\Controllers\PendaftaranOnlineController;
use App\Http\Controllers\PenggunaController;
use App\Http\Controllers\ResepController;
use App\Http\Controllers\TagihanController;
use App\Http\Controllers\VerifikasiPendaftaranController;
use Illuminate\Support\Facades\Route;

// ==================================================
// HALAMAN UTAMA
// ==================================================

Route::get('/', function () {
    return redirect()->route('pendaftaran-online.store');
});

// ==================================================
// LOGIN
// ==================================================

Route::get('/login', [LoginController::class, 'showLogin'])
    ->name('login');

Route::post('/login', [LoginController::class, 'login'])
    ->middleware('throttle:login');

// ==================================================
// LUPA & RESET KATA SANDI
// ==================================================

Route::middleware('guest')->group(function () {
    Route::get('/lupa-kata-sandi', [ForgotPasswordController::class, 'showLinkRequestForm'])
        ->name('password.request');

    Route::post('/lupa-kata-sandi', [ForgotPasswordController::class, 'sendResetLinkEmail'])
        ->middleware('throttle:5,1')
        ->name('password.email');

    Route::get('/reset-kata-sandi/{token}', [ResetPasswordController::class, 'showResetForm'])
        ->name('password.reset');

    Route::post('/reset-kata-sandi', [ResetPasswordController::class, 'reset'])
        ->middleware('throttle:5,1')
        ->name('password.update');
});

// ==================================================
// AUTENTIKASI DUA FAKTOR
// ==================================================

Route::get('/dua-faktor', [TwoFactorChallengeController::class, 'create'])
    ->name('two-factor.challenge');

Route::post('/dua-faktor', [LoginController::class, 'verifikasiOtpEmail'])
    ->middleware('throttle:otp-verification')
    ->name('two-factor.verify');

Route::get('/dua-faktor/konfirmasi-email', [LoginController::class, 'konfirmasiEmail'])
    ->middleware('throttle:session-confirmation')
    ->name('two-factor.konfirmasi-email');

Route::get('/dua-faktor/konfirmasi-sesi/{token}', [LoginController::class, 'konfirmasiSesi'])
    ->name('two-factor.konfirmasi-sesi');

Route::post('/dua-faktor/proses-konfirmasi-sesi', [LoginController::class, 'prosesKonfirmasiSesi'])
    ->middleware('throttle:session-confirmation')
    ->name('two-factor.proses-konfirmasi-sesi');

Route::get('/dua-faktor/otp', [LoginController::class, 'otpEmail'])
    ->name('two-factor.otp');

Route::post('/dua-faktor/kirim-ulang-otp', [LoginController::class, 'kirimUlangOtp'])
    ->middleware('throttle:otp-resend')
    ->name('two-factor.kirim-ulang-otp');

Route::post('/dua-faktor/verifikasi-otp', [LoginController::class, 'verifikasiOtpEmail'])
    ->middleware('throttle:otp-verification')
    ->name('two-factor.verifikasi-otp');

Route::get('/password/wajib-diubah/{token}', [ForcePasswordChangeController::class, 'show'])
    ->name('password.wajib-diubah');

Route::post('/password/wajib-diubah/{token}', [ForcePasswordChangeController::class, 'update'])
    ->middleware('throttle:password-change')
    ->name('password.wajib-diubah.update');

// ==================================================
// SYARAT & KETENTUAN (PUBLIK)
// ==================================================

Route::get('/ketentuan', [KetentuanController::class, 'show'])
    ->name('ketentuan.show');

// ==================================================
// PENDAFTARAN ONLINE (PUBLIK)
// ==================================================

Route::get('/pendaftaran-online', [PendaftaranOnlineController::class, 'create'])
    ->name('pendaftaran-online.create');

Route::get('/pendaftaran-online/jadwal', [PendaftaranOnlineController::class, 'jadwal'])
    ->name('pendaftaran-online.jadwal');

Route::get('/pendaftaran-online/cek-pasien', [PendaftaranOnlineController::class, 'cekPasien'])
    ->name('pendaftaran-online.cek-pasien');

Route::post('/pendaftaran-online', [PendaftaranOnlineController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('pendaftaran-online.store');

Route::get('/pendaftaran-online/status', [PendaftaranOnlineController::class, 'status'])
    ->name('pendaftaran-online.status');

// ==================================================
// KEAMANAN AKUN (SEMUA PERAN)
// ==================================================

Route::middleware('auth')->group(function () {
    Route::get('/keamanan', [KeamananController::class, 'index'])
        ->name('keamanan.index');

    Route::get('/keamanan/password', [KeamananController::class, 'formPassword'])
        ->name('keamanan.password');

    Route::put('/keamanan/password', [KeamananController::class, 'perbaruiPassword'])
        ->name('keamanan.password.update');

    Route::post('/keamanan/dua-faktor', [KeamananController::class, 'mulaiDuaFaktor'])
        ->name('keamanan.dua-faktor.mulai');

    Route::post('/keamanan/dua-faktor/kirim-otp', [KeamananController::class, 'kirimOtpNonaktif'])
        ->name('keamanan.dua-faktor.kirim-otp');

    Route::get('/keamanan/dua-faktor/konfirmasi', [KeamananController::class, 'formKonfirmasiDuaFaktor'])
        ->name('keamanan.dua-faktor.konfirmasi');

    Route::post('/keamanan/dua-faktor/konfirmasi', [KeamananController::class, 'simpanDuaFaktor'])
        ->name('keamanan.dua-faktor.simpan');

    Route::delete('/keamanan/dua-faktor', [KeamananController::class, 'nonaktifkanDuaFaktor'])
        ->name('keamanan.dua-faktor.nonaktifkan');

    Route::post('/sesi/aktivitas', [KeamananController::class, 'aktivitas'])
        ->name('sesi.aktivitas');
});

// ==================================================
// DASHBOARD ADMIN
// ==================================================

Route::get('/dashboard', [DashboardController::class, 'admin'])
    ->middleware(['auth', 'role:admin,super_admin'])
    ->name('dashboard');

// ==================================================
// MANAJEMEN PENGGUNA (ADMIN & SUPER ADMIN)
// ==================================================

Route::middleware(['auth', 'role:admin,super_admin'])
    ->prefix('pengguna')
    ->name('pengguna.')
    ->group(function () {
        Route::get('/', [PenggunaController::class, 'index'])
            ->name('index');

        Route::get('/tambah', [PenggunaController::class, 'create'])
            ->name('create');

        Route::post('/', [PenggunaController::class, 'store'])
            ->name('store');

        Route::patch('/{pengguna}/buka-blokir', [PenggunaController::class, 'bukaBlokir'])
            ->name('buka-blokir');

        Route::patch('/{pengguna}/status', [PenggunaController::class, 'updateStatus'])
            ->name('status');

        Route::post('/{pengguna}/reset-password', [PenggunaController::class, 'resetPassword'])
            ->name('reset-password');

        Route::post('/{pengguna}/reset-2fa', [PenggunaController::class, 'resetDuaFaktor'])
            ->name('reset-2fa');

        Route::patch('/{pengguna}/peran', [PenggunaController::class, 'gantiRole'])
            ->name('peran');
    });

// ==================================================
// DASHBOARD DOKTER
// ==================================================

Route::get('/dokter/dashboard', [DashboardController::class, 'dokter'])
    ->middleware(['auth', 'role:dokter'])
    ->name('dokter.dashboard');

Route::get('/dokter/antrean', [KunjunganController::class, 'antreanDokter'])
    ->middleware(['auth', 'role:dokter'])
    ->name('dokter.antrean');

Route::get('/dokter/kunjungan/{id}', [KunjunganController::class, 'detailKunjunganDokter'])
    ->middleware(['auth', 'role:dokter'])
    ->name('dokter.kunjungan.show');

Route::patch('/dokter/kunjungan/{id}/selesai', [KunjunganController::class, 'selesaikanPemeriksaan'])
    ->middleware(['auth', 'role:dokter'])
    ->name('dokter.kunjungan.selesai');

Route::get('/dokter/kunjungan/{id}/pemeriksaan', [KunjunganController::class, 'formPemeriksaan'])
    ->middleware(['auth', 'role:dokter'])
    ->name('dokter.pemeriksaan.create');

Route::post('/dokter/kunjungan/{id}/pemeriksaan', [KunjunganController::class, 'simpanPemeriksaan'])
    ->middleware(['auth', 'role:dokter'])
    ->name('dokter.pemeriksaan.store');

Route::get('/dokter/kunjungan/{id}/resep', [ResepController::class, 'create'])
    ->middleware(['auth', 'role:dokter'])
    ->name('dokter.resep.create');

Route::post('/dokter/kunjungan/{id}/resep', [ResepController::class, 'store'])
    ->middleware(['auth', 'role:dokter'])
    ->name('dokter.resep.store');

// ==================================================
// DASHBOARD PETUGAS KLINIK
// ==================================================

Route::get('/petugas/dashboard', [DashboardController::class, 'petugas'])
    ->middleware(['auth', 'role:petugas_klinik'])
    ->name('petugas.dashboard');

// ==================================================
// ROUTE KHUSUS ADMIN
// ==================================================

Route::middleware(['auth', 'role:admin,super_admin'])->group(function () {

    // ------------------------------
    // DATA PASIEN
    // ------------------------------

    // Menampilkan daftar pasien
    Route::get('/pasien', [PasienController::class, 'index'])
        ->name('pasien.index');

    // Form tambah pasien
    Route::get('/pasien/tambah', [PasienController::class, 'create'])
        ->name('pasien.create');

    // Menyimpan data pasien
    Route::post('/pasien', [PasienController::class, 'store'])
        ->name('pasien.store');

    // Form edit pasien
    Route::get('/pasien/{id}/edit', [PasienController::class, 'edit'])
        ->name('pasien.edit');

    // Memperbarui data pasien
    Route::put('/pasien/{id}', [PasienController::class, 'update'])
        ->name('pasien.update');

    // Menghapus data pasien
    Route::delete('/pasien/{id}', [PasienController::class, 'destroy'])
        ->name('pasien.destroy');

    // Detail pasien
    Route::get('/pasien/{id}', [PasienController::class, 'show'])
        ->name('pasien.show');

    // ------------------------------
    // DATA DOKTER
    // ------------------------------

    // Menampilkan daftar dokter
    Route::get('/dokter', [DokterController::class, 'index'])
        ->name('dokter.index');

    // Form tambah dokter
    Route::get('/dokter/tambah', [DokterController::class, 'create'])
        ->name('dokter.create');

    // Menyimpan data dokter
    Route::post('/dokter', [DokterController::class, 'store'])
        ->name('dokter.store');

    // Form edit dokter
    Route::get('/dokter/{id}/edit', [DokterController::class, 'edit'])
        ->name('dokter.edit');

    // Memperbarui data dokter
    Route::put('/dokter/{id}', [DokterController::class, 'update'])
        ->name('dokter.update');

    // Mengubah status akun dokter
    Route::patch('/dokter/{id}/status', [DokterController::class, 'updateStatus'])
        ->name('dokter.status');

    // Detail dokter
    Route::get('/dokter/{id}', [DokterController::class, 'show'])
        ->name('dokter.show');

    // Jadwal Dokter
    Route::get('/jadwal-dokter', [JadwalDokterController::class, 'index'])
        ->name('jadwal-dokter.index');

    Route::get('/jadwal-dokter/tambah', [JadwalDokterController::class, 'create'])
        ->name('jadwal-dokter.create');

    Route::post('/jadwal-dokter', [JadwalDokterController::class, 'store'])
        ->name('jadwal-dokter.store');

    Route::get('/jadwal-dokter/{id}/edit', [JadwalDokterController::class, 'edit'])
        ->name('jadwal-dokter.edit');

    Route::put('/jadwal-dokter/{id}', [JadwalDokterController::class, 'update'])
        ->name('jadwal-dokter.update');

    Route::delete('/jadwal-dokter/{id}', [JadwalDokterController::class, 'destroy'])
        ->name('jadwal-dokter.destroy');

    Route::patch('/jadwal-dokter/{id}/status', [JadwalDokterController::class, 'updateStatus'])
        ->name('jadwal-dokter.status');

    // Kunjungan Pasien
    Route::get('/kunjungan', [KunjunganController::class, 'index'])
        ->name('kunjungan.index');

    Route::get('/kunjungan/tambah', [KunjunganController::class, 'create'])
        ->name('kunjungan.create');

    Route::post('/kunjungan', [KunjunganController::class, 'store'])
        ->name('kunjungan.store');

    Route::get('/kunjungan/cari-pasien', [KunjunganController::class, 'cariPasien'])
        ->name('kunjungan.cari-pasien');

    Route::get('/kunjungan/daftar-dokter', [KunjunganController::class, 'daftarDokter'])
        ->name('kunjungan.daftar-dokter');

    Route::patch('/kunjungan/{id}/status', [KunjunganController::class, 'updateStatus'])
        ->name('kunjungan.status');

    Route::get('/kunjungan/{id}/tiket', [KunjunganController::class, 'tiket'])
        ->name('kunjungan.tiket');

    Route::get('/kunjungan/{id}', [KunjunganController::class, 'show'])
        ->name('kunjungan.show');

    // ------------------------------
    // LAPORAN & AUDIT
    // ------------------------------

    Route::get('/laporan', [LaporanController::class, 'index'])
        ->name('laporan.index');

    Route::get('/laporan/export', [LaporanController::class, 'export'])
        ->name('laporan.export');

    Route::get('/laporan/log-aktivitas', [LogAktivitasController::class, 'index'])
        ->name('laporan.log');
});

// ==================================================
// ROUTE ADMIN & PETUGAS KLINIK (FARMASI, TAGIHAN)
// ==================================================

Route::middleware(['auth', 'role:admin,super_admin,petugas_klinik'])->group(function () {

    // ------------------------------
    // DATA OBAT & STOK
    // ------------------------------

    Route::get('/obat', [ObatController::class, 'index'])
        ->name('obat.index');

    Route::get('/obat/tambah', [ObatController::class, 'create'])
        ->name('obat.create');

    Route::post('/obat', [ObatController::class, 'store'])
        ->name('obat.store');

    Route::get('/obat/{id}/edit', [ObatController::class, 'edit'])
        ->name('obat.edit');

    Route::put('/obat/{id}', [ObatController::class, 'update'])
        ->name('obat.update');

    Route::patch('/obat/{id}/status', [ObatController::class, 'updateStatus'])
        ->name('obat.status');

    Route::post('/obat/{id}/stok', [ObatController::class, 'tambahStok'])
        ->name('obat.stok');

    Route::delete('/obat/{id}', [ObatController::class, 'destroy'])
        ->name('obat.destroy');

    Route::get('/obat/{id}', [ObatController::class, 'show'])
        ->name('obat.show');

    // ------------------------------
    // VERIFIKASI PENDAFTARAN ONLINE
    // ------------------------------

    Route::get('/petugas/pendaftaran-online', [VerifikasiPendaftaranController::class, 'index'])
        ->name('petugas.pendaftaran-online.index');

    Route::get('/petugas/pendaftaran-online/{id}', [VerifikasiPendaftaranController::class, 'show'])
        ->name('petugas.pendaftaran-online.show');

    Route::patch('/petugas/pendaftaran-online/{id}/terima', [VerifikasiPendaftaranController::class, 'terima'])
        ->name('petugas.pendaftaran-online.terima');

    Route::patch('/petugas/pendaftaran-online/{id}/tolak', [VerifikasiPendaftaranController::class, 'tolak'])
        ->name('petugas.pendaftaran-online.tolak');

    Route::post('/petugas/pendaftaran-online/{id}/konversi', [VerifikasiPendaftaranController::class, 'konversi'])
        ->name('petugas.pendaftaran-online.konversi');

    // ------------------------------
    // ANTREAN RESEP & DISPENSING
    // ------------------------------

    Route::get('/farmasi/resep', [DispensingController::class, 'index'])
        ->name('farmasi.resep.index');

    Route::get('/farmasi/resep/{id}', [DispensingController::class, 'show'])
        ->name('farmasi.resep.show');

    Route::patch('/farmasi/resep/{id}/siapkan', [DispensingController::class, 'siapkan'])
        ->name('farmasi.resep.siapkan');

    Route::patch('/farmasi/resep/{id}/serahkan', [DispensingController::class, 'serahkan'])
        ->name('farmasi.resep.serahkan');

    Route::patch('/farmasi/resep/{id}/batalkan', [DispensingController::class, 'batalkan'])
        ->name('farmasi.resep.batalkan');

    // ------------------------------
    // TAGIHAN & PEMBAYARAN
    // ------------------------------

    Route::get('/tagihan', [TagihanController::class, 'index'])
        ->name('tagihan.index');

    Route::get('/tagihan/tambah', [TagihanController::class, 'create'])
        ->name('tagihan.create');

    Route::post('/tagihan', [TagihanController::class, 'store'])
        ->name('tagihan.store');

    Route::post('/tagihan/{id}/bayar', [TagihanController::class, 'bayar'])
        ->name('tagihan.bayar');

    Route::get('/tagihan/{id}', [TagihanController::class, 'show'])
        ->name('tagihan.show');
});

// ==================================================
// LOGOUT
// ==================================================

Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');
