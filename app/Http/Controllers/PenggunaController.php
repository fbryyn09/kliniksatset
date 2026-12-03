<?php

namespace App\Http\Controllers;

use App\Enums\NamaPeran;
use App\Models\Dokter;
use App\Models\LogAktivitas;
use App\Models\Peran;
use App\Models\User;
use App\Models\UserSession;
use App\Services\LoginGuard;
use App\Services\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class PenggunaController extends Controller
{
    public function index(Request $request): View
    {
        $pencarian = trim((string) $request->query('q', ''));

        $pengguna = User::query()
            ->with('peran')
            ->when($pencarian !== '', function ($query) use ($pencarian) {
                $query->where(function ($subQuery) use ($pencarian) {
                    $subQuery->where('nama_pengguna', 'like', "%{$pencarian}%")
                        ->orWhere('email', 'like', "%{$pencarian}%");
                });
            })
            ->orderByRaw('diblokir_pada IS NULL')
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $statistik = [
            'total' => User::query()->count(),
            'aktif' => User::query()->where('status_aktif', true)->count(),
            'diblokir' => User::query()->whereNotNull('diblokir_pada')->count(),
            'terkunci' => User::query()->where('terkunci_sampai', '>', now())->count(),
            'dua_faktor' => User::query()->whereNotNull('two_factor_confirmed_at')->count(),
        ];

        return view('admin.pengguna.index', compact('pengguna', 'pencarian', 'statistik'));
    }

    public function create(Request $request): View
    {
        return view('admin.pengguna.create', [
            'peranTersedia' => $this->peranYangBolehDibuat($request->user()),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_pengguna' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:pengguna,email'],
            'peran' => ['required', 'string', Rule::in(NamaPeran::nilai())],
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
        ]);

        $this->pastikanBolehMembuat($request->user(), $validated['peran']);

        $peran = Peran::where('nama_peran', $validated['peran'])->firstOrFail();

        $pengguna = DB::transaction(function () use ($validated, $peran) {
            $pengguna = User::create([
                'peran_id' => $peran->id,
                'nama_pengguna' => $validated['nama_pengguna'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'status_aktif' => $validated['status_aktif'] ?? true,
            ]);

            if ($validated['peran'] === NamaPeran::Dokter->value) {
                Dokter::create(['pengguna_id' => $pengguna->id]);
            }

            return $pengguna;
        });

        LogAktivitas::catat(
            'pengguna_dibuat',
            'Menambahkan akun '.$pengguna->email.' dengan peran '
                .$validated['peran'].' melalui web.',
            'berhasil',
            $request->user()
        );

        return redirect()
            ->route('pengguna.index')
            ->with('success', 'Akun '.$pengguna->email.' berhasil ditambahkan.');
    }

    public function bukaBlokir(
        Request $request,
        User $pengguna,
        LoginGuard $loginGuard
    ): RedirectResponse {
        $this->pastikanBolehMengelola($request->user(), $pengguna);

        $loginGuard->bukaBlokir($pengguna, $request->user());

        return back()->with(
            'success',
            'Akun '.$pengguna->email.' berhasil diaktifkan kembali.'
        );
    }

    public function updateStatus(Request $request, User $pengguna, LoginGuard $loginGuard): RedirectResponse
    {
        $this->pastikanBolehMengelola($request->user(), $pengguna);

        if ($request->user()->is($pengguna)) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }

        if ($pengguna->status_aktif) {
            if ($this->superAdminAktifTerakhir($pengguna)) {
                return back()->with(
                    'error',
                    'Super admin aktif terakhir tidak dapat dinonaktifkan.'
                );
            }

            $pengguna->forceFill(['status_aktif' => false])->save();

            LogAktivitas::catat(
                'akun_dinonaktifkan',
                'Akun '.$pengguna->email.' dinonaktifkan oleh '.$request->user()->nama_pengguna.'.',
                'berhasil'
            );

            return back()->with('success', 'Akun '.$pengguna->email.' berhasil dinonaktifkan.');
        }

        $loginGuard->bukaBlokir($pengguna, $request->user());

        return back()->with('success', 'Akun '.$pengguna->email.' berhasil diaktifkan.');
    }

    public function resetPassword(Request $request, User $pengguna): RedirectResponse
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
            'Password akun '.$pengguna->email.' direset oleh '.$request->user()->nama_pengguna.'.',
            'berhasil'
        );

        return back()
            ->with('success', 'Password sementara berhasil dibuat untuk '.$pengguna->email.'.')
            ->with('password_sementara', $passwordSementara);
    }

    public function resetDuaFaktor(
        Request $request,
        User $pengguna,
        TwoFactorService $twoFactor
    ): RedirectResponse {
        $this->pastikanBolehMengelola($request->user(), $pengguna);

        if (! $request->user()->isSuperAdmin() && $pengguna->hasRole(NamaPeran::Admin)) {
            return back()->with('error', 'Hanya super admin yang dapat mereset 2FA akun admin.');
        }

        $twoFactor->nonaktifkan($pengguna);

        LogAktivitas::catat(
            '2fa_direset',
            '2FA akun '.$pengguna->email.' direset oleh '.$request->user()->nama_pengguna.'.',
            'berhasil'
        );

        return back()->with(
            'success',
            'Autentikasi dua faktor akun '.$pengguna->email.' berhasil direset.'
        );
    }

    /**
     * Mengganti role pengguna (hanya super admin).
     */
    public function gantiRole(Request $request, User $pengguna): RedirectResponse
    {
        if (! $request->user()->isSuperAdmin()) {
            abort(403, 'Hanya super admin yang dapat mengganti role pengguna.');
        }

        if ($request->user()->is($pengguna)) {
            return back()->with('error', 'Anda tidak dapat mengubah role akun sendiri.');
        }

        $validated = $request->validate([
            'peran' => ['required', 'string', Rule::in(NamaPeran::nilai())],
        ]);

        $peran = Peran::where('nama_peran', $validated['peran'])->firstOrFail();

        $pengguna->forceFill(['peran_id' => $peran->id])->save();

        LogAktivitas::catat(
            'pengguna_role_diganti',
            'Mengganti role akun '.$pengguna->email.' menjadi '.$validated['peran'].' oleh '.$request->user()->nama_pengguna.'.',
            'berhasil',
            $request->user()
        );

        return back()->with(
            'success',
            'Role akun '.$pengguna->email.' berhasil diubah menjadi '.NamaPeran::from($validated['peran'])->label().'.'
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

    private function pastikanBolehMembuat(User $aktor, string $peran): void
    {
        if ($aktor->isSuperAdmin()) {
            return;
        }

        if (in_array($peran, [NamaPeran::Admin->value, NamaPeran::SuperAdmin->value], true)) {
            abort(403, 'Admin hanya dapat membuat akun dokter dan petugas klinik.');
        }
    }

    /**
     * @return list<NamaPeran>
     */
    private function peranYangBolehDibuat(User $aktor): array
    {
        if ($aktor->isSuperAdmin()) {
            return NamaPeran::cases();
        }

        return [NamaPeran::Dokter, NamaPeran::PetugasKlinik];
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
