<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\PasienResource;
use App\Models\LogAktivitas;
use App\Models\Pasien;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PasienController extends Controller
{
    /**
     * Daftar pasien dengan pencarian dan paginasi.
     */
    public function index(Request $request): JsonResponse
    {
        $filter = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $pasien = Pasien::query()
            ->when($filter['q'] ?? null, function ($query, $q) {
                $query->where(function ($subQuery) use ($q) {
                    $subQuery->where('nama_pasien', 'like', "%{$q}%")
                        ->orWhere('nik', 'like', "%{$q}%")
                        ->orWhere('nomor_rekam_medis', 'like', "%{$q}%");
                });
            })
            ->latest()
            ->paginate((int) ($filter['per_page'] ?? 10))
            ->withQueryString();

        return ApiResponse::paginasi($pasien, PasienResource::class, 'Daftar pasien berhasil diambil.');
    }

    /**
     * Menyimpan pasien baru.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nik' => ['nullable', 'digits:16', 'unique:pasien,nik'],
            'nama_pasien' => ['required', 'string', 'max:255'],
            'tanggal_lahir' => ['required', 'date', 'before_or_equal:today'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'nomor_telepon' => ['nullable', 'string', 'max:20'],
            'alamat' => ['nullable', 'string'],
            'pekerjaan' => ['nullable', 'string', 'max:100'],
        ]);

        $validated['nomor_rekam_medis'] =
            'RM-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));

        $pasien = Pasien::create($validated);

        LogAktivitas::catat(
            'pasien_dibuat',
            'Menambahkan pasien '.$pasien->nama_pasien.' ('.$pasien->nomor_rekam_medis.') melalui API.',
            'berhasil',
            $request->user()
        );

        return ApiResponse::sukses(
            (new PasienResource($pasien))->resolve($request),
            'Data pasien berhasil ditambahkan.',
            201
        );
    }

    /**
     * Detail pasien beserta riwayat kunjungan terakhir.
     */
    public function show(Request $request, Pasien $pasien): JsonResponse
    {
        $pasien->load([
            'kunjungan' => fn ($query) => $query->with(['dokter.pengguna', 'rekamMedis'])
                ->latest('tanggal_kunjungan')
                ->latest('id')
                ->limit(20),
        ]);

        return ApiResponse::sukses(
            (new PasienResource($pasien))->resolve($request),
            'Detail pasien berhasil diambil.'
        );
    }

    /**
     * Memperbarui data pasien.
     */
    public function update(Request $request, Pasien $pasien): JsonResponse
    {
        $validated = $request->validate([
            'nik' => [
                'nullable',
                'digits:16',
                Rule::unique('pasien', 'nik')->ignore($pasien->id),
            ],
            'nama_pasien' => ['required', 'string', 'max:255'],
            'tanggal_lahir' => ['required', 'date', 'before_or_equal:today'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'nomor_telepon' => ['nullable', 'string', 'max:20'],
            'alamat' => ['nullable', 'string'],
            'pekerjaan' => ['nullable', 'string', 'max:100'],
        ]);

        $pasien->update($validated);

        LogAktivitas::catat(
            'pasien_diperbarui',
            'Memperbarui data pasien '.$pasien->nama_pasien.' melalui API.',
            'berhasil',
            $request->user()
        );

        return ApiResponse::sukses(
            (new PasienResource($pasien->refresh()))->resolve($request),
            'Data pasien berhasil diperbarui.'
        );
    }

    /**
     * Menghapus pasien tanpa riwayat kunjungan.
     */
    public function destroy(Request $request, Pasien $pasien): JsonResponse
    {
        if ($pasien->kunjungan()->exists()) {
            return ApiResponse::gagal(
                'Pasien tidak dapat dihapus karena sudah memiliki riwayat kunjungan.',
                [],
                422
            );
        }

        $namaPasien = $pasien->nama_pasien;
        $nomorRekamMedis = $pasien->nomor_rekam_medis;

        $pasien->delete();

        LogAktivitas::catat(
            'pasien_dihapus',
            'Menghapus pasien '.$namaPasien.' ('.$nomorRekamMedis.') melalui API.',
            'berhasil',
            $request->user()
        );

        return ApiResponse::sukses(null, 'Data pasien berhasil dihapus.');
    }
}
