<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\RekamMedisResource;
use App\Models\Dokter;
use App\Models\Kunjungan;
use App\Models\LogAktivitas;
use App\Services\KunjunganService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RekamMedisController extends Controller
{
    public function __construct(private readonly KunjunganService $kunjunganService) {}

    /**
     * Rekam medis suatu kunjungan.
     */
    public function show(Request $request, Kunjungan $kunjungan): JsonResponse
    {
        $kunjungan = $this->kunjunganDokter($request, $kunjungan);
        $rekamMedis = $kunjungan->rekamMedis;

        if (! $rekamMedis) {
            return ApiResponse::gagal('Rekam medis belum tersedia untuk kunjungan ini.', [], 404);
        }

        return ApiResponse::sukses(
            (new RekamMedisResource($rekamMedis))->resolve($request),
            'Rekam medis berhasil diambil.'
        );
    }

    /**
     * Menyimpan hasil pemeriksaan baru.
     */
    public function store(Request $request, Kunjungan $kunjungan): JsonResponse
    {
        $kunjungan = $this->kunjunganDokter($request, $kunjungan);

        $validated = $this->validated($request);

        $rekamMedis = $this->kunjunganService->simpanPemeriksaan($kunjungan, $validated);

        LogAktivitas::catat(
            'rekam_medis_dibuat',
            'Menyimpan rekam medis kunjungan #'.$kunjungan->id.' dengan diagnosis '
                .$validated['diagnosis'].' melalui API.',
            'berhasil',
            $request->user()
        );

        return ApiResponse::sukses(
            (new RekamMedisResource($rekamMedis))->resolve($request),
            'Pemeriksaan pasien berhasil disimpan.',
            201
        );
    }

    /**
     * Memperbarui rekam medis yang sudah ada.
     */
    public function update(Request $request, Kunjungan $kunjungan): JsonResponse
    {
        $kunjungan = $this->kunjunganDokter($request, $kunjungan);

        $rekamMedis = $kunjungan->rekamMedis;

        if (! $rekamMedis) {
            return ApiResponse::gagal('Rekam medis belum tersedia untuk kunjungan ini.', [], 404);
        }

        $validated = $this->validated($request);

        $rekamMedis->update($validated);

        LogAktivitas::catat(
            'rekam_medis_diperbarui',
            'Memperbarui rekam medis kunjungan #'.$kunjungan->id.' melalui API.',
            'berhasil',
            $request->user()
        );

        return ApiResponse::sukses(
            (new RekamMedisResource($rekamMedis->refresh()))->resolve($request),
            'Rekam medis berhasil diperbarui.'
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'keluhan' => ['required', 'string', 'max:2000'],
            'hasil_pemeriksaan' => ['required', 'string', 'max:5000'],
            'berat_badan' => ['nullable', 'numeric', 'min:0', 'max:500'],
            'tinggi_badan' => ['nullable', 'numeric', 'min:0', 'max:300'],
            'suhu_tubuh' => ['nullable', 'numeric', 'min:20', 'max:50'],
            'tekanan_darah' => ['nullable', 'string', 'max:50'],
            'diagnosis' => ['required', 'string', 'max:2000'],
            'catatan_dokter' => ['nullable', 'string', 'max:5000'],
        ]);
    }

    private function kunjunganDokter(Request $request, Kunjungan $kunjungan): Kunjungan
    {
        $dokter = Dokter::where('pengguna_id', $request->user()->id)->firstOrFail();

        return Kunjungan::where('dokter_id', $dokter->id)
            ->whereKey($kunjungan->id)
            ->firstOrFail();
    }
}
