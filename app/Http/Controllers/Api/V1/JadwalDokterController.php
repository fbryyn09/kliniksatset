<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\JadwalDokterResource;
use App\Models\JadwalDokter;
use App\Models\LogAktivitas;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class JadwalDokterController extends Controller
{
    /**
     * Daftar jadwal dokter.
     */
    public function index(Request $request): JsonResponse
    {
        $filter = $request->validate([
            'dokter_id' => ['nullable', 'integer', 'exists:dokter,id'],
            'hari' => ['nullable', 'in:senin,selasa,rabu,kamis,jumat,sabtu,minggu'],
            'status' => ['nullable', 'in:aktif,nonaktif'],
        ]);

        $jadwal = JadwalDokter::with('dokter.pengguna')
            ->when($filter['dokter_id'] ?? null, fn ($query, $dokter) => $query->where('dokter_id', $dokter))
            ->when($filter['hari'] ?? null, fn ($query, $hari) => $query->where('hari', $hari))
            ->when(($filter['status'] ?? null) === 'aktif', fn ($query) => $query->where('status_aktif', true))
            ->when(($filter['status'] ?? null) === 'nonaktif', fn ($query) => $query->where('status_aktif', false))
            ->orderBy('hari')
            ->orderBy('jam_mulai')
            ->get();

        return ApiResponse::sukses(
            JadwalDokterResource::collection($jadwal)->resolve(),
            'Daftar jadwal dokter berhasil diambil.'
        );
    }

    /**
     * Menyimpan jadwal dokter baru.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'dokter_id' => [
                'required',
                'exists:dokter,id',
                'unique:jadwal_dokter,dokter_id,NULL,id,hari,'.$request->hari,
            ],
            'hari' => ['required', 'in:senin,selasa,rabu,kamis,jumat,sabtu,minggu'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'kuota_pasien' => ['required', 'integer', 'min:1', 'max:200'],
            'status_aktif' => ['nullable', 'boolean'],
        ], [
            'dokter_id.unique' => 'Dokter tersebut sudah memiliki jadwal pada hari yang dipilih.',
        ]);

        $validated['status_aktif'] ??= true;

        $jadwal = JadwalDokter::create($validated)->load('dokter.pengguna');

        LogAktivitas::catat(
            'jadwal_dibuat',
            'Menambahkan jadwal dokter #'.$jadwal->dokter_id.' hari '.$jadwal->hari.' melalui API.',
            'berhasil',
            $request->user()
        );

        return ApiResponse::sukses(
            (new JadwalDokterResource($jadwal))->resolve($request),
            'Jadwal dokter berhasil ditambahkan.',
            201
        );
    }

    /**
     * Detail jadwal dokter.
     */
    public function show(Request $request, JadwalDokter $jadwalDokter): JsonResponse
    {
        $jadwalDokter->load('dokter.pengguna');

        return ApiResponse::sukses(
            (new JadwalDokterResource($jadwalDokter))->resolve($request),
            'Detail jadwal dokter berhasil diambil.'
        );
    }

    /**
     * Memperbarui jadwal dokter.
     */
    public function update(Request $request, JadwalDokter $jadwalDokter): JsonResponse
    {
        $validated = $request->validate([
            'dokter_id' => [
                'required',
                'exists:dokter,id',
                'unique:jadwal_dokter,dokter_id,'.$jadwalDokter->id.',id,hari,'.$request->hari,
            ],
            'hari' => ['required', 'in:senin,selasa,rabu,kamis,jumat,sabtu,minggu'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'kuota_pasien' => ['required', 'integer', 'min:1', 'max:200'],
            'status_aktif' => ['nullable', 'boolean'],
        ], [
            'dokter_id.unique' => 'Dokter tersebut sudah memiliki jadwal pada hari yang dipilih.',
        ]);

        $jadwalDokter->update($validated);

        LogAktivitas::catat(
            'jadwal_diperbarui',
            'Memperbarui jadwal dokter #'.$jadwalDokter->id.' melalui API.',
            'berhasil',
            $request->user()
        );

        return ApiResponse::sukses(
            (new JadwalDokterResource($jadwalDokter->refresh()->load('dokter.pengguna')))->resolve($request),
            'Jadwal dokter berhasil diperbarui.'
        );
    }

    /**
     * Mengubah status aktif jadwal.
     */
    public function updateStatus(Request $request, JadwalDokter $jadwalDokter): JsonResponse
    {
        $jadwalDokter->update(['status_aktif' => ! $jadwalDokter->status_aktif]);

        return ApiResponse::sukses(
            (new JadwalDokterResource($jadwalDokter->refresh()->load('dokter.pengguna')))->resolve($request),
            'Status jadwal dokter berhasil diperbarui menjadi '
                .($jadwalDokter->status_aktif ? 'aktif' : 'nonaktif').'.'
        );
    }

    /**
     * Menghapus jadwal dokter.
     */
    public function destroy(Request $request, JadwalDokter $jadwalDokter): JsonResponse
    {
        $jadwalDokter->delete();

        LogAktivitas::catat(
            'jadwal_dihapus',
            'Menghapus jadwal dokter #'.$jadwalDokter->id.' melalui API.',
            'berhasil',
            $request->user()
        );

        return ApiResponse::sukses(null, 'Jadwal dokter berhasil dihapus.');
    }
}
