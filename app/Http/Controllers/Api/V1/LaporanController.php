<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\StatusKunjungan;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\ObatResource;
use App\Models\Dokter;
use App\Services\LaporanService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    public function __construct(private readonly LaporanService $laporanService) {}

    /**
     * Ringkasan laporan operasional klinik.
     */
    public function index(Request $request): JsonResponse
    {
        [$dari, $sampai, $dokterId] = $this->laporanService->periode($request);

        return ApiResponse::sukses([
            'ringkasan' => $this->laporanService->ringkasan($dari, $sampai, $dokterId),
            'kunjungan_harian' => $this->laporanService->kunjunganHarian($dari, $sampai, $dokterId),
            'per_dokter' => $this->laporanService->perDokter($dari, $sampai, $dokterId),
            'pendapatan_harian' => $this->laporanService->pendapatanHarian($dari, $sampai, $dokterId),
            'per_metode' => $this->laporanService->perMetode($dari, $sampai, $dokterId),
            'obat_terlaris' => $this->laporanService->obatTerlaris($dari, $sampai, $dokterId),
            'obat_menipis' => ObatResource::collection(
                $this->laporanService->obatMenipis()
            )->resolve(),
            'dokter' => Dokter::with('pengguna')
                ->whereHas('pengguna', fn ($query) => $query->where('status_aktif', true))
                ->get()
                ->map(fn (Dokter $dokter) => [
                    'id' => $dokter->id,
                    'nama_dokter' => $dokter->pengguna?->nama_pengguna,
                    'spesialisasi' => $dokter->spesialisasi,
                ]),
            'filter' => [
                'dari' => $dari->toDateString(),
                'sampai' => $sampai->toDateString(),
                'dokter_id' => $dokterId,
            ],
            'status_options' => StatusKunjungan::options(),
        ], 'Laporan operasional berhasil diambil.');
    }

    /**
     * Mengunduh laporan dalam format CSV.
     */
    public function export(Request $request): StreamedResponse
    {
        [$dari, $sampai, $dokterId] = $this->laporanService->periode($request);

        $jenis = $request->validate([
            'jenis' => ['required', 'in:kunjungan,pendapatan,obat'],
        ])['jenis'];

        [$judul, $headers, $rows] = $this->laporanService->exportData(
            $jenis,
            $dari,
            $sampai,
            $dokterId
        );

        $namaFile = 'laporan-'.$jenis.'-'.$dari->format('Ymd').'-'.$sampai->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($judul, $headers, $rows) {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [$judul], ',', '"', '');
            fputcsv($handle, ['Periode: '.$rows->get('periode')], ',', '"', '');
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
}
