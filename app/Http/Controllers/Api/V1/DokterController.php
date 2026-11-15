<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\DokterResource;
use App\Models\Dokter;
use App\Models\LogAktivitas;
use App\Models\PendaftaranOnline;
use App\Models\Peran;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;

class DokterController extends Controller
{
    /**
     * Daftar dokter beserta akun pengguna.
     */
    public function index(Request $request): JsonResponse
    {
        $filter = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'spesialisasi' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:aktif,nonaktif'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $dokter = Dokter::with('pengguna')
            ->when($filter['q'] ?? null, function ($query, $q) {
                $query->where(function ($subQuery) use ($q) {
                    $subQuery->where('nomor_str', 'like', "%{$q}%")
                        ->orWhereHas('pengguna', function ($pengguna) use ($q) {
                            $pengguna->where('nama_pengguna', 'like', "%{$q}%")
                                ->orWhere('email', 'like', "%{$q}%");
                        });
                });
            })
            ->when(
                $filter['spesialisasi'] ?? null,
                fn ($query, $spesialisasi) => $query->where('spesialisasi', 'like', "%{$spesialisasi}%")
            )
            ->when(($filter['status'] ?? null) === 'aktif', function ($query) {
                $query->whereHas('pengguna', fn ($pengguna) => $pengguna->where('status_aktif', true));
            })
            ->when(($filter['status'] ?? null) === 'nonaktif', function ($query) {
                $query->whereHas('pengguna', fn ($pengguna) => $pengguna->where('status_aktif', false));
            })
            ->latest()
            ->paginate((int) ($filter['per_page'] ?? 10))
            ->withQueryString();

        return ApiResponse::paginasi($dokter, DokterResource::class, 'Daftar dokter berhasil diambil.');
    }

    /**
     * Menambahkan dokter sekaligus akun login.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama_pengguna' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:pengguna,email'],
            'password' => [
                'required',
                'string',
                'confirmed',
                Password::min((int) config('security.password.min_length', 12))
                    ->letters()
                    ->mixedCase()
                    ->numbers()
                    ->symbols(),
            ],
            'nomor_str' => ['nullable', 'string', 'max:255', 'unique:dokter,nomor_str'],
            'spesialisasi' => ['nullable', 'string', 'max:255'],
            'nomor_telepon' => ['nullable', 'string', 'max:20'],
            'alamat' => ['nullable', 'string'],
        ]);

        $peranDokter = Peran::where('nama_peran', 'dokter')->firstOrFail();

        $dokter = DB::transaction(function () use ($validated, $peranDokter) {
            $pengguna = User::create([
                'peran_id' => $peranDokter->id,
                'nama_pengguna' => $validated['nama_pengguna'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'status_aktif' => true,
            ]);

            return Dokter::create([
                'pengguna_id' => $pengguna->id,
                'nomor_str' => $validated['nomor_str'] ?? null,
                'spesialisasi' => $validated['spesialisasi'] ?? null,
                'nomor_telepon' => $validated['nomor_telepon'] ?? null,
                'alamat' => $validated['alamat'] ?? null,
            ]);
        });

        LogAktivitas::catat(
            'dokter_dibuat',
            'Menambahkan dokter '.$validated['nama_pengguna'].' melalui API.',
            'berhasil',
            $request->user()
        );

        return ApiResponse::sukses(
            (new DokterResource($dokter->load('pengguna')))->resolve($request),
            'Data dokter dan akun login berhasil ditambahkan.',
            201
        );
    }

    /**
     * Detail dokter.
     */
    public function show(Request $request, Dokter $dokter): JsonResponse
    {
        $dokter->load(['pengguna', 'jadwal']);

        return ApiResponse::sukses(
            (new DokterResource($dokter))->resolve($request),
            'Detail dokter berhasil diambil.'
        );
    }

    /**
     * Memperbarui data dokter dan akun pengguna.
     */
    public function update(Request $request, Dokter $dokter): JsonResponse
    {
        $dokter->load('pengguna');

        $validated = $request->validate([
            'nama_pengguna' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                'unique:pengguna,email,'.$dokter->pengguna_id,
            ],
            'nomor_str' => [
                'nullable',
                'string',
                'max:255',
                'unique:dokter,nomor_str,'.$dokter->id,
            ],
            'spesialisasi' => ['nullable', 'string', 'max:255'],
            'nomor_telepon' => ['nullable', 'string', 'max:20'],
            'alamat' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($dokter, $validated) {
            $dokter->pengguna->update([
                'nama_pengguna' => $validated['nama_pengguna'],
                'email' => $validated['email'],
            ]);

            $dokter->update([
                'nomor_str' => $validated['nomor_str'] ?? null,
                'spesialisasi' => $validated['spesialisasi'] ?? null,
                'nomor_telepon' => $validated['nomor_telepon'] ?? null,
                'alamat' => $validated['alamat'] ?? null,
            ]);
        });

        LogAktivitas::catat(
            'dokter_diperbarui',
            'Memperbarui data dokter '.$validated['nama_pengguna'].' melalui API.',
            'berhasil',
            $request->user()
        );

        return ApiResponse::sukses(
            (new DokterResource($dokter->refresh()->load('pengguna')))->resolve($request),
            'Data dokter berhasil diperbarui.'
        );
    }

    /**
     * Mengubah status aktif akun dokter.
     */
    public function updateStatus(Request $request, Dokter $dokter): JsonResponse
    {
        $dokter->load('pengguna');

        $statusBaru = ! $dokter->pengguna->status_aktif;

        $dokter->pengguna->update(['status_aktif' => $statusBaru]);

        LogAktivitas::catat(
            'dokter_status',
            'Mengubah status akun dokter '.$dokter->pengguna->email.' menjadi '
                .($statusBaru ? 'aktif' : 'nonaktif').'.',
            'berhasil',
            $request->user()
        );

        return ApiResponse::sukses(
            (new DokterResource($dokter->refresh()->load('pengguna')))->resolve($request),
            $statusBaru
                ? 'Akun dokter berhasil diaktifkan.'
                : 'Akun dokter berhasil dinonaktifkan.'
        );
    }

    /**
     * Menghapus dokter yang belum memiliki riwayat.
     */
    public function destroy(Request $request, Dokter $dokter): JsonResponse
    {
        if ($dokter->kunjungan()->exists()) {
            return ApiResponse::gagal(
                'Dokter tidak dapat dihapus karena sudah memiliki riwayat kunjungan. Nonaktifkan akun sebagai gantinya.',
                [],
                422
            );
        }

        if (PendaftaranOnline::where('dokter_id', $dokter->id)->exists()) {
            return ApiResponse::gagal(
                'Dokter tidak dapat dihapus karena masih memiliki pendaftaran online.',
                [],
                422
            );
        }

        $namaDokter = $dokter->pengguna?->nama_pengguna ?? 'Dokter #'.$dokter->id;
        $pengguna = $dokter->pengguna;

        DB::transaction(function () use ($dokter, $pengguna) {
            $dokter->jadwal()->delete();
            $dokter->delete();

            if ($pengguna) {
                $pengguna->tokens()->delete();
                $pengguna->delete();
            }
        });

        LogAktivitas::catat(
            'dokter_dihapus',
            'Menghapus dokter '.$namaDokter.' melalui API.',
            'berhasil',
            $request->user()
        );

        return ApiResponse::sukses(null, 'Data dokter berhasil dihapus.');
    }
}
