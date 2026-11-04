<?php

namespace App\Http\Controllers;

use App\Enums\StatusKunjungan;
use App\Models\Dokter;
use App\Models\Kunjungan;
use App\Models\Obat;
use App\Models\Pasien;
use App\Models\Pembayaran;
use App\Models\RekamMedis;
use App\Models\Tagihan;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function admin()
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

        return view('dashboard', compact('statistik', 'kunjunganTerbaru'));
    }

    public function dokter()
    {
        $dokter = Dokter::where('pengguna_id', Auth::id())->firstOrFail();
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

        $antreanHariIni = Kunjungan::with('pasien')
            ->where('dokter_id', $dokter->id)
            ->whereDate('tanggal_kunjungan', $hariIni)
            ->whereIn('status_kunjungan', StatusKunjungan::aktif())
            ->orderBy('nomor_antrean')
            ->limit(5)
            ->get();

        return view('dokter.dashboard', compact('statistik', 'antreanHariIni'));
    }

    public function petugas()
    {
        $hariIni = today();

        $statistik = [
            'total_obat' => Obat::count(),
            'stok_menipis' => Obat::where('status_aktif', true)
                ->whereColumn('stok', '<=', 'stok_minimum')
                ->count(),
            'tagihan_hari_ini' => Tagihan::whereDate('created_at', $hariIni)->count(),
            'pembayaran_hari_ini' => Pembayaran::whereDate('tanggal_pembayaran', $hariIni)
                ->sum('jumlah_bayar'),
        ];

        $obatMenipis = Obat::where('status_aktif', true)
            ->whereColumn('stok', '<=', 'stok_minimum')
            ->orderBy('stok')
            ->limit(5)
            ->get();

        return view('petugas.dashboard', compact('statistik', 'obatMenipis'));
    }
}
