<?php

namespace App\Http\Controllers;

use App\Enums\StatusKunjungan;
use App\Enums\StatusResep;
use App\Models\DetailResep;
use App\Models\Dokter;
use App\Models\Kunjungan;
use App\Models\Obat;
use App\Models\Pembayaran;
use App\Models\Tagihan;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    /**
     * Ringkasan laporan operasional klinik.
     */
    public function index(Request $request)
    {
        [$dari, $sampai, $dokterId] = $this->filterPeriode($request);

        $ringkasanStatus = Kunjungan::query()
            ->whereDate('tanggal_kunjungan', '>=', $dari->toDateString())
            ->whereDate('tanggal_kunjungan', '<=', $sampai->toDateString())
            ->when($dokterId, fn ($query) => $query->where('dokter_id', $dokterId))
            ->selectRaw('status_kunjungan, COUNT(*) as total')
            ->groupBy('status_kunjungan')
            ->pluck('total', 'status_kunjungan');

        $totalKunjungan = (int) $ringkasanStatus->sum();
        $kunjunganEfektif = (int) $ringkasanStatus
            ->except([
                StatusKunjungan::Batal->value,
                StatusKunjungan::TidakHadir->value,
            ])
            ->sum();

        $totalTagihan = (float) Tagihan::query()
            ->whereHas('kunjungan', function ($query) use ($dari, $sampai, $dokterId) {
                $query->whereDate('tanggal_kunjungan', '>=', $dari->toDateString())
                    ->whereDate('tanggal_kunjungan', '<=', $sampai->toDateString())
                    ->when($dokterId, fn ($kunjungan) => $kunjungan->where('dokter_id', $dokterId));
            })
            ->sum('total_tagihan');

        $totalDibayar = (float) Pembayaran::query()
            ->whereHas('tagihan.kunjungan', function ($query) use ($dari, $sampai, $dokterId) {
                $query->whereDate('tanggal_kunjungan', '>=', $dari->toDateString())
                    ->whereDate('tanggal_kunjungan', '<=', $sampai->toDateString())
                    ->when($dokterId, fn ($kunjungan) => $kunjungan->where('dokter_id', $dokterId));
            })
            ->sum('jumlah_bayar');

        $ringkasanStok = [
            'total_item' => Obat::count(),
            'aktif' => Obat::where('status_aktif', true)->count(),
            'nilai_stok' => (float) Obat::sum(DB::raw('stok * harga_beli')),
            'menipis' => Obat::where('status_aktif', true)
                ->whereColumn('stok', '<=', 'stok_minimum')
                ->count(),
        ];

        $laporan = [
            'ringkasan_status' => $ringkasanStatus,
            'total_kunjungan' => $totalKunjungan,
            'kunjungan_efektif' => $kunjunganEfektif,
            'total_tagihan' => $totalTagihan,
            'total_dibayar' => $totalDibayar,
            'sisa_tagihan' => (float) max(0, $totalTagihan - $totalDibayar),
            'ringkasan_stok' => $ringkasanStok,
        ];

        return view('laporan.index', [
            'laporan' => $laporan,
            'kunjunganHarian' => $this->dataKunjunganHarian($dari, $sampai, $dokterId),
            'perDokter' => $this->dataPerDokter($dari, $sampai, $dokterId),
            'pendapatanHarian' => $this->dataPendapatanHarian($dari, $sampai, $dokterId),
            'perMetode' => $this->dataPerMetode($dari, $sampai, $dokterId),
            'obatTerlaris' => $this->dataObatTerlaris($dari, $sampai, $dokterId),
            'obatMenipis' => Obat::where('status_aktif', true)
                ->whereColumn('stok', '<=', 'stok_minimum')
                ->orderBy('stok')
                ->limit(10)
                ->get(),
            'dokter' => Dokter::with('pengguna')
                ->whereHas('pengguna', fn ($query) => $query->where('status_aktif', true))
                ->get(),
            'filter' => [
                'dari' => $dari->toDateString(),
                'sampai' => $sampai->toDateString(),
                'dokter_id' => $dokterId,
            ],
            'statusOptions' => StatusKunjungan::options(),
        ]);
    }

    /**
     * Mengunduh laporan dalam format CSV.
     */
    public function export(Request $request): StreamedResponse
    {
        [$dari, $sampai, $dokterId] = $this->filterPeriode($request);

        $jenis = $request->validate([
            'jenis' => ['required', 'in:kunjungan,pendapatan,obat'],
        ])['jenis'];

        [$judul, $headers, $rows] = match ($jenis) {
            'kunjungan' => $this->barisExportKunjungan($dari, $sampai, $dokterId),
            'pendapatan' => $this->barisExportPendapatan($dari, $sampai, $dokterId),
            'obat' => $this->barisExportObat($dari, $sampai, $dokterId),
        };

        $namaFile = 'laporan-'.$jenis.'-'.$dari->format('Ymd').'-'.$sampai->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($judul, $headers, $rows) {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [$judul], ',', '"', '');
            fputcsv($handle, [
                'Periode: '.$rows->get('periode'),
            ], ',', '"', '');
            fputcsv($handle, [], ',', '"', '');

            fputcsv($handle, $headers, ',', '"', '');

            foreach ($rows->get('data') as $row) {
                fputcsv($handle, $row, ',', '"', '');
            }

            fclose($handle);
        }, $namaFile, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array{0: Carbon, 1: Carbon, 2: int|null}
     */
    private function filterPeriode(Request $request): array
    {
        $filter = $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
            'dokter_id' => ['nullable', 'integer', 'exists:dokter,id'],
        ]);

        $dari = Carbon::parse($filter['dari'] ?? now()->startOfMonth()->toDateString())->startOfDay();
        $sampai = Carbon::parse($filter['sampai'] ?? now()->toDateString())->startOfDay();

        return [$dari, $sampai, isset($filter['dokter_id']) ? (int) $filter['dokter_id'] : null];
    }

    private function dataKunjunganHarian(Carbon $dari, Carbon $sampai, ?int $dokterId): Collection
    {
        return Kunjungan::query()
            ->whereDate('tanggal_kunjungan', '>=', $dari->toDateString())
            ->whereDate('tanggal_kunjungan', '<=', $sampai->toDateString())
            ->when($dokterId, fn ($query) => $query->where('dokter_id', $dokterId))
            ->selectRaw('DATE(tanggal_kunjungan) as tanggal, status_kunjungan, COUNT(*) as total')
            ->groupBy('tanggal', 'status_kunjungan')
            ->orderBy('tanggal')
            ->get()
            ->groupBy('tanggal')
            ->map(function (Collection $baris, string $tanggal) {
                $perStatus = $baris->pluck('total', 'status_kunjungan');

                return [
                    'tanggal' => $tanggal,
                    'total' => (int) $perStatus->sum(),
                    'status' => $perStatus,
                ];
            })
            ->values();
    }

    private function dataPerDokter(Carbon $dari, Carbon $sampai, ?int $dokterId): Collection
    {
        return Kunjungan::query()
            ->join('dokter', 'kunjungan.dokter_id', '=', 'dokter.id')
            ->join('pengguna', 'dokter.pengguna_id', '=', 'pengguna.id')
            ->whereDate('kunjungan.tanggal_kunjungan', '>=', $dari->toDateString())
            ->whereDate('kunjungan.tanggal_kunjungan', '<=', $sampai->toDateString())
            ->when($dokterId, fn ($query) => $query->where('kunjungan.dokter_id', $dokterId))
            ->selectRaw('dokter.id as dokter_id, pengguna.nama_pengguna as nama_dokter, dokter.spesialisasi, COUNT(*) as total')
            ->groupBy('dokter.id', 'pengguna.nama_pengguna', 'dokter.spesialisasi')
            ->orderByDesc('total')
            ->get();
    }

    private function dataPendapatanHarian(Carbon $dari, Carbon $sampai, ?int $dokterId): Collection
    {
        return Pembayaran::query()
            ->whereBetween('tanggal_pembayaran', [
                $dari->toDateString().' 00:00:00',
                $sampai->toDateString().' 23:59:59',
            ])
            ->when($dokterId, function ($query) use ($dokterId) {
                $query->whereHas(
                    'tagihan.kunjungan',
                    fn ($kunjungan) => $kunjungan->where('dokter_id', $dokterId)
                );
            })
            ->selectRaw('DATE(tanggal_pembayaran) as tanggal, COUNT(*) as jumlah_transaksi, SUM(jumlah_bayar) as total')
            ->groupBy('tanggal')
            ->orderBy('tanggal')
            ->get();
    }

    private function dataPerMetode(Carbon $dari, Carbon $sampai, ?int $dokterId): Collection
    {
        return Pembayaran::query()
            ->whereBetween('tanggal_pembayaran', [
                $dari->toDateString().' 00:00:00',
                $sampai->toDateString().' 23:59:59',
            ])
            ->when($dokterId, function ($query) use ($dokterId) {
                $query->whereHas(
                    'tagihan.kunjungan',
                    fn ($kunjungan) => $kunjungan->where('dokter_id', $dokterId)
                );
            })
            ->selectRaw('metode_pembayaran, COUNT(*) as jumlah_transaksi, SUM(jumlah_bayar) as total')
            ->groupBy('metode_pembayaran')
            ->orderByDesc('total')
            ->get();
    }

    private function dataObatTerlaris(Carbon $dari, Carbon $sampai, ?int $dokterId): Collection
    {
        return DetailResep::query()
            ->join('resep', 'detail_resep.resep_id', '=', 'resep.id')
            ->join('obat', 'detail_resep.obat_id', '=', 'obat.id')
            ->where('resep.status_resep', StatusResep::Diserahkan->value)
            ->whereDate('resep.tanggal_resep', '>=', $dari->toDateString())
            ->whereDate('resep.tanggal_resep', '<=', $sampai->toDateString())
            ->when($dokterId, fn ($query) => $query->where('resep.dokter_id', $dokterId))
            ->selectRaw('obat.nama_obat, obat.satuan, SUM(detail_resep.jumlah) as total_jumlah, SUM(detail_resep.jumlah * detail_resep.harga_satuan) as total_nilai')
            ->groupBy('obat.id', 'obat.nama_obat', 'obat.satuan')
            ->orderByDesc('total_jumlah')
            ->limit(10)
            ->get();
    }

    /**
     * @return array{0: string, 1: array<int, string>, 2: Collection<string, mixed>}
     */
    private function barisExportKunjungan(Carbon $dari, Carbon $sampai, ?int $dokterId): array
    {
        $data = $this->dataKunjunganHarian($dari, $sampai, $dokterId);

        $rows = $data->map(function (array $baris) {
            $status = $baris['status'];

            return [
                $baris['tanggal'],
                $baris['total'],
                (int) ($status[StatusKunjungan::Menunggu->value] ?? 0),
                (int) ($status[StatusKunjungan::Dipanggil->value] ?? 0),
                (int) ($status[StatusKunjungan::Diperiksa->value] ?? 0),
                (int) ($status[StatusKunjungan::Selesai->value] ?? 0),
                (int) ($status[StatusKunjungan::Batal->value] ?? 0),
                (int) ($status[StatusKunjungan::TidakHadir->value] ?? 0),
            ];
        });

        return [
            'Laporan Kunjungan Harian',
            [
                'Tanggal',
                'Total Kunjungan',
                'Menunggu',
                'Dipanggil',
                'Diperiksa',
                'Selesai',
                'Batal',
                'Tidak Hadir',
            ],
            collect([
                'periode' => $dari->format('d-m-Y').' s/d '.$sampai->format('d-m-Y'),
                'data' => $rows,
            ]),
        ];
    }

    /**
     * @return array{0: string, 1: array<int, string>, 2: Collection<string, mixed>}
     */
    private function barisExportPendapatan(Carbon $dari, Carbon $sampai, ?int $dokterId): array
    {
        $data = $this->dataPendapatanHarian($dari, $sampai, $dokterId);

        $rows = $data->map(fn ($baris) => [
            $baris->tanggal,
            (int) $baris->jumlah_transaksi,
            (float) $baris->total,
        ]);

        return [
            'Laporan Pendapatan Harian',
            ['Tanggal', 'Jumlah Transaksi', 'Total Pembayaran'],
            collect([
                'periode' => $dari->format('d-m-Y').' s/d '.$sampai->format('d-m-Y'),
                'data' => $rows,
            ]),
        ];
    }

    /**
     * @return array{0: string, 1: array<int, string>, 2: Collection<string, mixed>}
     */
    private function barisExportObat(Carbon $dari, Carbon $sampai, ?int $dokterId): array
    {
        $data = $this->dataObatTerlaris($dari, $sampai, $dokterId);

        $rows = $data->map(fn ($baris) => [
            $baris->nama_obat,
            $baris->satuan,
            (int) $baris->total_jumlah,
            (float) $baris->total_nilai,
        ]);

        return [
            'Laporan Obat Terlaris',
            ['Nama Obat', 'Satuan', 'Total Keluar', 'Total Nilai'],
            collect([
                'periode' => $dari->format('d-m-Y').' s/d '.$sampai->format('d-m-Y'),
                'data' => $rows,
            ]),
        ];
    }
}
