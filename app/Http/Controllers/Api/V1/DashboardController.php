<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\StatusKunjungan;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\KunjunganResource;
use App\Http\Resources\V1\ObatResource;
use App\Models\Dokter;
use App\Models\Kunjungan;
use App\Models\Obat;
use App\Models\Pasien;
use App\Models\Pembayaran;
use App\Models\RekamMedis;
use App\Models\Tagihan;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Ringkasan dashboard admin.
     */
    public function admin(): JsonResponse
    {
        $hariIni = today();

        $statistik = [
            'total_pasien' => Pasien::count(),
            'total_dokter' => Dokter::whereHas(
                'pengguna',
                fn ($query) => $query->where('status_aktif', true)
            )->count(),
            'antrean_hari_ini' => Kunjungan::whereDate('tanggal_kunjungan', $hariIni)
                ->whereIn('status_kunjungan', StatusKunjungan::aktif())
                ->count(),
            'kunjungan_selesai' => Kunjungan::whereDate('tanggal_kunjungan', $hariIni)
                ->where('status_kunjungan', StatusKunjungan::Selesai->value)
                ->count(),
            'total_obat' => Obat::where('status_aktif', true)->count(),
            'stok_menipis' => Obat::where('status_aktif', true)
                ->whereColumn('stok', '<=', 'stok_minimum')
                ->count(),
        ];

        $kunjunganTerbaru = Kunjungan::with(['pasien', 'dokter.pengguna'])
            ->latest('tanggal_kunjungan')
            ->latest('id')
            ->limit(5)
            ->get();

        return ApiResponse::sukses([
            'statistik' => $statistik,
            'kunjungan_terbaru' => KunjunganResource::collection($kunjunganTerbaru)->resolve(),
        ], 'Ringkasan dashboard admin berhasil diambil.');
    }

    /**
     * Ringkasan dashboard dokter.
     */
    public function dokter(Request $request): JsonResponse
    {
        $dokter = Dokter::where('pengguna_id', $request->user()->id)->first();

        if (! $dokter) {
            return ApiResponse::gagal('Akun ini belum terhubung dengan data dokter.', [], 404);
        }

        $hariIni = today();

        $statistik = [
            'antrean_hari_ini' => Kunjungan::where('dokter_id', $dokter->id)
                ->whereDate('tanggal_kunjungan', $hariIni)
                ->whereIn('status_kunjungan', StatusKunjungan::aktif())
                ->count(),
            'sudah_diperiksa' => Kunjungan::where('dokter_id', $dokter->id)
                ->whereDate('tanggal_kunjungan', $hariIni)
                ->where('status_kunjungan', StatusKunjungan::Selesai->value)
                ->count(),
            'total_rekam_medis' => RekamMedis::whereHas(
                'kunjungan',
                fn ($query) => $query->where('dokter_id', $dokter->id)
            )->count(),
            'total_pasien' => Kunjungan::where('dokter_id', $dokter->id)
                ->distinct()
                ->count('pasien_id'),
        ];

        $antreanHariIni = Kunjungan::with(['pasien'])
            ->where('dokter_id', $dokter->id)
            ->whereDate('tanggal_kunjungan', $hariIni)
            ->whereIn('status_kunjungan', StatusKunjungan::aktif())
            ->orderBy('nomor_antrean')
            ->limit(5)
            ->get();

        return ApiResponse::sukses([
            'dokter_id' => $dokter->id,
            'statistik' => $statistik,
            'antrean_hari_ini' => KunjunganResource::collection($antreanHariIni)->resolve(),
        ], 'Ringkasan dashboard dokter berhasil diambil.');
    }

    /**
     * Ringkasan dashboard petugas klinik.
     */
    public function petugas(): JsonResponse
    {
        $hariIni = today();

        $statistik = [
            'total_obat' => Obat::count(),
            'stok_menipis' => Obat::where('status_aktif', true)
                ->whereColumn('stok', '<=', 'stok_minimum')
                ->count(),
            'tagihan_hari_ini' => Tagihan::whereDate('created_at', $hariIni)->count(),
            'pembayaran_hari_ini' => (float) Pembayaran::whereDate('tanggal_pembayaran', $hariIni)
                ->sum('jumlah_bayar'),
        ];

        $obatMenipis = Obat::where('status_aktif', true)
            ->whereColumn('stok', '<=', 'stok_minimum')
            ->orderBy('stok')
            ->limit(5)
            ->get();

        return ApiResponse::sukses([
            'statistik' => $statistik,
            'obat_menipis' => ObatResource::collection($obatMenipis)->resolve(),
        ], 'Ringkasan dashboard petugas berhasil diambil.');
    }
}
