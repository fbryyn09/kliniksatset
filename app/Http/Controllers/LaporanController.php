<?php

namespace App\Http\Controllers;

use App\Enums\StatusKunjungan;
use App\Models\Dokter;
use App\Services\LaporanService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    public function __construct(private readonly LaporanService $laporanService) {}

    /**
     * Ringkasan laporan operasional klinik.
     */
    public function index(Request $request)
    {
        [$dari, $sampai, $dokterId] = $this->laporanService->periode($request);

        return view('laporan.index', [
            'laporan' => $this->laporanService->ringkasan($dari, $sampai, $dokterId),
            'kunjunganHarian' => $this->laporanService->kunjunganHarian($dari, $sampai, $dokterId),
            'perDokter' => $this->laporanService->perDokter($dari, $sampai, $dokterId),
            'pendapatanHarian' => $this->laporanService->pendapatanHarian($dari, $sampai, $dokterId),
            'perMetode' => $this->laporanService->perMetode($dari, $sampai, $dokterId),
            'obatTerlaris' => $this->laporanService->obatTerlaris($dari, $sampai, $dokterId),
            'obatMenipis' => $this->laporanService->obatMenipis(),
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
