<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\NamaPeran;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\PenggunaResource;
use App\Models\Dokter;
use App\Models\LogAktivitas;
use App\Models\Peran;
use App\Models\User;
use App\Models\UserSession;
use App\Services\LoginGuard;
use App\Services\TwoFactorService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class PenggunaController extends Controller
{
    /**
     * Daftar akun pengguna beserta status keamanannya.
     */
    public function index(Request $request): JsonResponse
    {
        $filter = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:aktif,nonaktif'],
            'peran' => ['nullable', Rule::in(NamaPeran::nilai())],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $pengguna = User::with('peran')
            ->when($filter['q'] ?? null, function ($query, $q) {
                $query->where(function ($subQuery) use ($q) {
                    $subQuery->where('nama_pengguna', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%");
                });
            })
            ->when(
                ($filter['status'] ?? null) === 'aktif',
                fn ($query) => $query->where('status_aktif', true)
            )
            ->when(
                ($filter['status'] ?? null) === 'nonaktif',
                fn ($query) => $query->where('status_aktif', false)
            )
            ->when(
                $filter['peran'] ?? null,
                fn ($query, $peran) => $query->whereHas(
                    'peran',
                    fn ($subQuery) => $subQuery->where('nama_peran', $peran)
                )
            )
            ->orderByRaw('diblokir_pada IS NULL')
            ->latest()
            ->paginate((int) ($filter['per_page'] ?? 10))
            ->withQueryString();

        $statistik = [
            'total' => User::query()->count(),
            'aktif' => User::query()->where('status_aktif', true)->count(),
            'diblokir' => User::query()->whereNotNull('diblokir_pada')->count(),
            'terkunci' => User::query()->where('terkunci_sampai', '>', now())->count(),
            'dua_faktor' => User::query()->whereNotNull('two_factor_confirmed_at')->count(),
        ];

        return response()->json([
            'success' => true,
            'message' => 'Daftar pengguna berhasil diambil.',
            'data' => PenggunaResource::collection(collect($pengguna->items()))->resolve(),
            'meta' => [
                'current_page' => $pengguna->currentPage(),
                'per_page' => $pengguna->perPage(),
                'last_page' => $pengguna->lastPage(),
                'total' => $pengguna->total(),
                'from' => $pengguna->firstItem(),
                'to' => $pengguna->lastItem(),
                'statistik' => $statistik,
            ],
        ]);
    }

    /**
     * Detail akun pengguna.
     */
    public function show(Request $request, User $pengguna): JsonResponse
    {
        $this->pastikanBolehMengelola($request->user(), $pengguna);

        $pengguna->load(['peran', 'dokter']);

        return ApiResponse::sukses(
            (new PenggunaResource($pengguna))->resolve($request),
            'Detail pengguna berhasil diambil.'
        );
    }

    /**
     * Menambahkan akun pengguna baru.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama_pengguna' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:pengguna,email'],
            'peran' => ['required', Rule::in(NamaPeran::nilai())],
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
            'status_aktif' => ['nullable', 'boolean'],
            'nomor_str' => ['nullable', 'string', 'max:255', 'unique:dokter,nomor_str'],
            'spesialisasi' => ['nullable', 'string', 'max:255'],
            'nomor_telepon' => ['nullable', 'string', 'max:20'],
            'alamat' => ['nullable', 'string'],
        ]);

        $peran = Peran::where('nama_peran', $validated['peran'])->firstOrFail();

        $this->pastikanBolehMembuat($request->user(), $validated['peran']);

        $pengguna = DB::transaction(function () use ($validated, $peran) {
            $pengguna = User::create([
                'peran_id' => $peran->id,
                'nama_pengguna' => $validated['nama_pengguna'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'status_aktif' => $validated['status_aktif'] ?? true,
            ]);

            if ($validated['peran'] === NamaPeran::Dokter->value) {
                Dokter::create([
                    'pengguna_id' => $pengguna->id,
                    'nomor_str' => $validated['nomor_str'] ?? null,
                    'spesialisasi' => $validated['spesialisasi'] ?? null,
                    'nomor_telepon' => $validated['nomor_telepon'] ?? null,
                    'alamat' => $validated['alamat'] ?? null,
                ]);
            }

            return $pengguna;
        });

        LogAktivitas::catat(
            'pengguna_dibuat',
            'Menambahkan akun '.$pengguna->email.' dengan peran '
                .$validated['peran'].' melalui API.',
            'berhasil',
            $request->user()
        );

        return ApiResponse::sukses(
            (new PenggunaResource($pengguna->load(['peran', 'dokter'])))->resolve($request),
            'Akun pengguna berhasil ditambahkan.',
            201
        );
    }

    /**
     * Memperbarui identitas dan peran akun pengguna.
     */
    public function update(Request $request, User $pengguna): JsonResponse
    {
        $this->pastikanBolehMengelola($request->user(), $pengguna);

        $validated = $request->validate([
            'nama_pengguna' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('pengguna', 'email')->ignore($pengguna->id),
            ],
            'peran' => ['nullable', Rule::in(NamaPeran::nilai())],
        ]);

        if (isset($validated['peran'])) {
            $this->pastikanBolehMembuat($request->user(), $validated['peran']);
            $peran = Peran::where('nama_peran', $validated['peran'])->firstOrFail();
            $validated['peran_id'] = $peran->id;
        }

        unset($validated['peran']);

        $pengguna->update($validated);

        LogAktivitas::catat(
            'pengguna_diperbarui',
            'Memperbarui akun '.$pengguna->email.' melalui API.',
            'berhasil',
            $request->user()
        );

        return ApiResponse::sukses(
            (new PenggunaResource($pengguna->refresh()->load(['peran', 'dokter'])))
                ->resolve($request),
            'Data pengguna berhasil diperbarui.'
        );
    }

    /**
     * Mengaktifkan atau menonaktifkan akun pengguna.
     */
    public function updateStatus(
        Request $request,
        User $pengguna,
        LoginGuard $loginGuard
    ): JsonResponse {
        $this->pastikanBolehMengelola($request->user(), $pengguna);

        if ($request->user()->is($pengguna)) {
            return ApiResponse::gagal('Anda tidak dapat menonaktifkan akun sendiri.', [], 422);
        }

        if ($pengguna->status_aktif) {
            if ($this->superAdminAktifTerakhir($pengguna)) {
                return ApiResponse::gagal(
                    'Super admin aktif terakhir tidak dapat dinonaktifkan.',
                    [],
                    422
                );
            }

            $pengguna->forceFill(['status_aktif' => false])->save();

            LogAktivitas::catat(
                'akun_dinonaktifkan',
                'Akun '.$pengguna->email.' dinonaktifkan melalui API.',
                'berhasil',
                $request->user()
            );

            return ApiResponse::sukses(
                (new PenggunaResource($pengguna->refresh()->load('peran')))->resolve($request),
                'Akun '.$pengguna->email.' berhasil dinonaktifkan.'
            );
        }

        $loginGuard->bukaBlokir($pengguna, $request->user());

        return ApiResponse::sukses(
            (new PenggunaResource($pengguna->refresh()->load('peran')))->resolve($request),
            'Akun '.$pengguna->email.' berhasil diaktifkan.'
        );
    }

    /**
     * Membuka blokir akun akibat percobaan login gagal.
     */
    public function bukaBlokir(
        Request $request,
        User $pengguna,
        LoginGuard $loginGuard
    ): JsonResponse {
        $this->pastikanBolehMengelola($request->user(), $pengguna);

        $loginGuard->bukaBlokir($pengguna, $request->user());

        return ApiResponse::sukses(
            (new PenggunaResource($pengguna->refresh()->load('peran')))->resolve($request),
            'Akun '.$pengguna->email.' berhasil diaktifkan kembali.'
        );
    }

    /**
     * Mereset password akun dan mengembalikan password sementara.
     */
    public function resetPassword(Request $request, User $pengguna): JsonResponse
    {
        $this->pastikanBolehMengelola($request->user(), $pengguna);

        $passwordSementara = Str::password(16, symbols: false);

        $pengguna->forceFill([
            'password' => Hash::make($passwordSementara),
            'must_change_password' => true,
            'gagal_login' => 0,
            'jumlah_lockout' => 0,
            'terkunci_sampai' => null,
        ])->save();

        $pengguna->tokens()->delete();
        UserSession::where('user_id', $pengguna->id)->delete();
        DB::table('sessions')->where('user_id', $pengguna->id)->delete();

        LogAktivitas::catat(
            'password_direset',
            'Password akun '.$pengguna->email.' direset melalui API.',
            'berhasil',
            $request->user()
        );

        return ApiResponse::sukses([
            'email' => $pengguna->email,
            'password_sementara' => $passwordSementara,
        ], 'Password sementara berhasil dibuat. Segera sampaikan kepada pemilik akun.');
    }

    /**
     * Mereset autentikasi dua faktor akun.
     */
    public function resetDuaFaktor(
        Request $request,
        User $pengguna,
        TwoFactorService $twoFactor
    ): JsonResponse {
        $this->pastikanBolehMengelola($request->user(), $pengguna);

        if (! $request->user()->isSuperAdmin() && $pengguna->hasRole(NamaPeran::Admin)) {
            return ApiResponse::gagal(
                'Hanya super admin yang dapat mereset 2FA akun admin.',
                [],
                403
            );
        }

        $twoFactor->nonaktifkan($pengguna);

        LogAktivitas::catat(
            '2fa_direset',
            '2FA akun '.$pengguna->email.' direset melalui API.',
            'berhasil',
            $request->user()
        );

        return ApiResponse::sukses(
            (new PenggunaResource($pengguna->refresh()->load('peran')))->resolve($request),
            'Autentikasi dua faktor akun '.$pengguna->email.' berhasil direset.'
        );
    }

    /**
     * Mengganti role pengguna (hanya super admin).
     */
    public function gantiRole(Request $request, User $pengguna): JsonResponse
    {
        if (! $request->user()->isSuperAdmin()) {
            return ApiResponse::gagal(
                'Hanya super admin yang dapat mengganti role pengguna.',
                [],
                403
            );
        }

        if ($request->user()->is($pengguna)) {
            return ApiResponse::gagal(
                'Anda tidak dapat mengubah role akun sendiri.',
                [],
                422
            );
        }

        $validated = $request->validate([
            'peran' => ['required', Rule::in(NamaPeran::nilai())],
        ]);

        $peran = Peran::where('nama_peran', $validated['peran'])->firstOrFail();

        $pengguna->forceFill(['peran_id' => $peran->id])->save();

        LogAktivitas::catat(
            'pengguna_role_diganti',
            'Mengganti role akun '.$pengguna->email.' menjadi '
                .$validated['peran'].' melalui API oleh '.$request->user()->nama_pengguna.'.',
            'berhasil',
            $request->user()
        );

        return ApiResponse::sukses(
            (new PenggunaResource($pengguna->refresh()->load('peran')))->resolve($request),
            'Role akun '.$pengguna->email.' berhasil diubah.'
        );
    }

    /**
     * Admin hanya boleh mengelola dokter/petugas; super admin semua akun.
     */
    private function pastikanBolehMengelola(User $aktor, User $target): void
    {
        if ($aktor->isSuperAdmin()) {
            return;
        }

        if ($target->hasRole(NamaPeran::Admin, NamaPeran::SuperAdmin)) {
            abort(403, 'Admin hanya dapat mengelola akun dokter dan petugas klinik.');
        }
    }

    /**
     * Admin tidak boleh membuat akun admin atau super admin.
     */
    private function pastikanBolehMembuat(User $aktor, string $peran): void
    {
        if ($aktor->isSuperAdmin()) {
            return;
        }

        if (in_array($peran, [NamaPeran::SuperAdmin->value, NamaPeran::Admin->value], true)) {
            abort(403, 'Admin hanya dapat membuat akun dokter dan petugas klinik.');
        }
    }

    private function superAdminAktifTerakhir(User $target): bool
    {
        if (! $target->isSuperAdmin() || ! $target->status_aktif) {
            return false;
        }

        return User::query()
            ->whereHas('peran', fn ($query) => $query->where('nama_peran', NamaPeran::SuperAdmin->value))
            ->where('status_aktif', true)
            ->count() <= 1;
    }
}
