<?php

namespace App\Http\Controllers;

use App\Enums\NamaPeran;
use App\Models\LogAktivitas;
use App\Models\User;
use App\Services\LoginGuard;
use App\Services\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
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
