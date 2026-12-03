<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\DokterController;
use App\Http\Controllers\Api\V1\FarmasiController;
use App\Http\Controllers\Api\V1\JadwalDokterController;
use App\Http\Controllers\Api\V1\KunjunganController;
use App\Http\Controllers\Api\V1\LaporanController;
use App\Http\Controllers\Api\V1\LogAktivitasController;
use App\Http\Controllers\Api\V1\ObatController;
use App\Http\Controllers\Api\V1\PasienController;
use App\Http\Controllers\Api\V1\PendaftaranOnlineController;
use App\Http\Controllers\Api\V1\PenggunaController;
use App\Http\Controllers\Api\V1\PeranController;
use App\Http\Controllers\Api\V1\RekamMedisController;
use App\Http\Controllers\Api\V1\ResepController;
use App\Http\Controllers\Api\V1\TagihanController;
use Illuminate\Support\Facades\Route;

// ==================================================
// HEALTH CHECK
// ==================================================

Route::get('/tes', function () {
    return response()->json([
        'status' => 'sukses',
        'pesan' => 'API Klinik berhasil berjalan!',
    ]);
})->name('api.tes');

Route::prefix('v1')->name('api.v1.')->group(function () {
    // ==================================================
    // PUBLIK
    // ==================================================

    Route::post('auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('auth.login');

    // Konfirmasi sesi API lama dinonaktifkan: tautan konfirmasi dikirim via email.

    Route::post('auth/verifikasi-otp', [AuthController::class, 'verifikasiOtpEmailApi'])
        ->middleware('throttle:10,1')
        ->name('auth.verifikasi-otp');

    Route::prefix('pendaftaran-online')
        ->name('pendaftaran-online.')
        ->middleware('throttle:30,1')
        ->group(function () {
            Route::get('jadwal', [PendaftaranOnlineController::class, 'jadwal'])
                ->name('jadwal');

            Route::get('cek-pasien', [PendaftaranOnlineController::class, 'cekPasien'])
                ->name('cek-pasien');

            Route::get('status', [PendaftaranOnlineController::class, 'status'])
                ->name('status');

            Route::post('/', [PendaftaranOnlineController::class, 'store'])
                ->name('store');
        });

    // ==================================================
    // AUTENTIKASI (TOKEN SANCTUM)
    // ==================================================

    Route::middleware(['auth:sanctum', 'throttle:api'])
        ->prefix('auth')
        ->name('auth.')
        ->group(function () {
            Route::get('me', [AuthController::class, 'me'])->name('me');
            Route::post('logout', [AuthController::class, 'logout'])->name('logout');
            Route::put('password', [AuthController::class, 'gantiPassword'])->name('password');
            Route::post('ketentuan/terima', [AuthController::class, 'terimaKetentuan'])
                ->name('ketentuan.terima');

            Route::middleware('password.current')->group(function () {
                Route::post('logout-all', [AuthController::class, 'logoutSemua'])->name('logout-all');

                Route::get('tokens', [AuthController::class, 'daftarToken'])->name('tokens.index');
                Route::delete('tokens/{id}', [AuthController::class, 'cabutToken'])
                    ->whereNumber('id')
                    ->name('tokens.destroy');

                Route::get('2fa', [AuthController::class, 'statusDuaFaktor'])->name('2fa.status');
                Route::post('2fa/mulai', [AuthController::class, 'mulaiDuaFaktor'])->name('2fa.mulai');
                Route::post('2fa/konfirmasi', [AuthController::class, 'konfirmasiDuaFaktor'])
                    ->name('2fa.konfirmasi');
                Route::post('2fa/kirim-otp', [AuthController::class, 'kirimOtpNonaktifApi'])
                    ->name('2fa.kirim-otp');
                Route::delete('2fa', [AuthController::class, 'nonaktifkanDuaFaktor'])
                    ->name('2fa.nonaktifkan');
            });
        });

    // ==================================================
    // DOKTER
    // Didefinisikan sebelum rute admin agar "dokter/dashboard" dan
    // "dokter/resep" tidak tertangkap oleh "dokter/{dokter}".
    // ==================================================

    Route::middleware(['auth:sanctum', 'throttle:api', 'password.current', 'role:dokter'])
        ->group(function () {
            Route::get('dokter/dashboard', [DashboardController::class, 'dokter'])
                ->name('dokter.dashboard');
            Route::get('dokter/antrean', [KunjunganController::class, 'antreanDokter'])
                ->name('dokter.antrean');

            Route::get('dokter/kunjungan/{kunjungan}', [KunjunganController::class, 'detailDokter'])
                ->name('dokter.kunjungan.show');
            Route::post('dokter/kunjungan/{kunjungan}/selesai', [KunjunganController::class, 'selesaikanDokterPemeriksaan'])
                ->name('dokter.kunjungan.selesai');

            Route::get('dokter/kunjungan/{kunjungan}/rekam-medis', [RekamMedisController::class, 'show'])
                ->name('dokter.rekam-medis.show');
            Route::post('dokter/kunjungan/{kunjungan}/rekam-medis', [RekamMedisController::class, 'store'])
                ->name('dokter.rekam-medis.store');
            Route::put('dokter/kunjungan/{kunjungan}/rekam-medis', [RekamMedisController::class, 'update'])
                ->name('dokter.rekam-medis.update');

            Route::get('dokter/resep', [ResepController::class, 'index'])->name('dokter.resep.index');
            Route::post('dokter/kunjungan/{kunjungan}/resep', [ResepController::class, 'store'])
                ->name('dokter.resep.store');
            Route::get('dokter/resep/{resep}', [ResepController::class, 'show'])
                ->name('dokter.resep.show');
        });

    // ==================================================
    // ADMIN & SUPER ADMIN
    // ==================================================

    Route::middleware(['auth:sanctum', 'throttle:api', 'password.current', 'role:admin,super_admin'])
        ->group(function () {
            Route::get('dashboard', [DashboardController::class, 'admin'])->name('dashboard.admin');

            Route::get('laporan', [LaporanController::class, 'index'])->name('laporan.index');
            Route::get('laporan/export', [LaporanController::class, 'export'])->name('laporan.export');

            Route::get('log-aktivitas', [LogAktivitasController::class, 'index'])
                ->name('log-aktivitas.index');

            Route::apiResource('pasien', PasienController::class);

            Route::apiResource('dokter', DokterController::class);
            Route::patch('dokter/{dokter}/status', [DokterController::class, 'updateStatus'])
                ->name('dokter.status');

            Route::apiResource('jadwal-dokter', JadwalDokterController::class)
                ->parameters(['jadwal-dokter' => 'jadwalDokter']);
            Route::patch('jadwal-dokter/{jadwalDokter}/status', [JadwalDokterController::class, 'updateStatus'])
                ->name('jadwal-dokter.status');

            // Kunjungan operasional
            Route::get('kunjungan', [KunjunganController::class, 'index'])->name('kunjungan.index');
            Route::post('kunjungan', [KunjunganController::class, 'store'])->name('kunjungan.store');
            Route::get('kunjungan/cari-pasien', [KunjunganController::class, 'cariPasien'])
                ->name('kunjungan.cari-pasien');
            Route::get('kunjungan/daftar-dokter', [KunjunganController::class, 'daftarDokter'])
                ->name('kunjungan.daftar-dokter');
            Route::get('kunjungan/{kunjungan}', [KunjunganController::class, 'show'])
                ->name('kunjungan.show');
            Route::patch('kunjungan/{kunjungan}/status', [KunjunganController::class, 'updateStatus'])
                ->name('kunjungan.status');
            Route::post('kunjungan/{kunjungan}/panggil', [KunjunganController::class, 'panggil'])
                ->name('kunjungan.panggil');
            Route::post('kunjungan/{kunjungan}/selesai', [KunjunganController::class, 'selesai'])
                ->name('kunjungan.selesai');
            Route::post('kunjungan/{kunjungan}/batal', [KunjunganController::class, 'batal'])
                ->name('kunjungan.batal');
            Route::post('kunjungan/{kunjungan}/tidak-hadir', [KunjunganController::class, 'tidakHadir'])
                ->name('kunjungan.tidak-hadir');
            Route::get('kunjungan/{kunjungan}/tiket', [KunjunganController::class, 'tiket'])
                ->name('kunjungan.tiket');

            // Manajemen pengguna dan peran
            Route::get('peran', [PeranController::class, 'index'])->name('peran.index');

            Route::get('pengguna', [PenggunaController::class, 'index'])->name('pengguna.index');
            Route::post('pengguna', [PenggunaController::class, 'store'])->name('pengguna.store');
            Route::get('pengguna/{pengguna}', [PenggunaController::class, 'show'])->name('pengguna.show');
            Route::put('pengguna/{pengguna}', [PenggunaController::class, 'update'])
                ->name('pengguna.update');

            Route::patch('pengguna/{pengguna}/status', [PenggunaController::class, 'updateStatus'])
                ->name('pengguna.status');
            Route::post('pengguna/{pengguna}/buka-blokir', [PenggunaController::class, 'bukaBlokir'])
                ->name('pengguna.buka-blokir');
            Route::post('pengguna/{pengguna}/reset-password', [PenggunaController::class, 'resetPassword'])
                ->name('pengguna.reset-password');
            Route::post('pengguna/{pengguna}/reset-2fa', [PenggunaController::class, 'resetDuaFaktor'])
                ->name('pengguna.reset-2fa');
            Route::patch('pengguna/{pengguna}/peran', [PenggunaController::class, 'gantiRole'])
                ->name('pengguna.peran');
        });

    // ==================================================
    // ADMIN, SUPER ADMIN, PETUGAS KLINIK
    // ==================================================

    Route::middleware(['auth:sanctum', 'throttle:api', 'password.current', 'role:admin,super_admin,petugas_klinik'])
        ->group(function () {
            Route::get('dashboard/petugas', [DashboardController::class, 'petugas'])
                ->name('dashboard.petugas');

            // Obat & stok
            Route::apiResource('obat', ObatController::class);
            Route::patch('obat/{obat}/status', [ObatController::class, 'updateStatus'])
                ->name('obat.status');
            Route::post('obat/{obat}/stok', [ObatController::class, 'tambahStok'])
                ->name('obat.stok');
            Route::get('obat/{obat}/riwayat-stok', [ObatController::class, 'riwayatStok'])
                ->name('obat.riwayat-stok');

            // Farmasi / dispensing
            Route::get('farmasi', [FarmasiController::class, 'index'])->name('farmasi.index');
            Route::get('farmasi/{resep}', [FarmasiController::class, 'show'])->name('farmasi.show');
            Route::post('farmasi/{resep}/siapkan', [FarmasiController::class, 'siapkan'])
                ->name('farmasi.siapkan');
            Route::post('farmasi/{resep}/serahkan', [FarmasiController::class, 'serahkan'])
                ->name('farmasi.serahkan');
            Route::post('farmasi/{resep}/batalkan', [FarmasiController::class, 'batalkan'])
                ->name('farmasi.batalkan');

            // Tagihan & pembayaran
            Route::get('tagihan', [TagihanController::class, 'index'])->name('tagihan.index');
            Route::get('tagihan/kunjungan-tersedia', [TagihanController::class, 'kunjunganTersedia'])
                ->name('tagihan.kunjungan-tersedia');
            Route::post('tagihan', [TagihanController::class, 'store'])->name('tagihan.store');
            Route::get('tagihan/{tagihan}', [TagihanController::class, 'show'])->name('tagihan.show');
            Route::post('tagihan/{tagihan}/bayar', [TagihanController::class, 'bayar'])
                ->name('tagihan.bayar');
            Route::get('tagihan/{tagihan}/pembayaran', [TagihanController::class, 'pembayaran'])
                ->name('tagihan.pembayaran');

            // Verifikasi pendaftaran online
            Route::get('pendaftaran-online', [PendaftaranOnlineController::class, 'index'])
                ->name('pendaftaran-online.index');
            Route::get('pendaftaran-online/{pendaftaran}', [PendaftaranOnlineController::class, 'show'])
                ->name('pendaftaran-online.show');
            Route::post('pendaftaran-online/{pendaftaran}/terima', [PendaftaranOnlineController::class, 'terima'])
                ->name('pendaftaran-online.terima');
            Route::post('pendaftaran-online/{pendaftaran}/tolak', [PendaftaranOnlineController::class, 'tolak'])
                ->name('pendaftaran-online.tolak');
            Route::post('pendaftaran-online/{pendaftaran}/konversi', [PendaftaranOnlineController::class, 'konversi'])
                ->name('pendaftaran-online.konversi');
        });
});
