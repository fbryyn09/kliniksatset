<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\LogAktivitas;
use App\Models\UserSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ForcePasswordChangeController extends Controller
{
    /**
     * Tampilkan form ganti password setelah pengguna menolak sesi login.
     */
    public function show(Request $request, string $token): View|RedirectResponse
    {
        if (! $request->hasValidSignature()) {
            $this->catatKedaluwarsa();

            return redirect()->route('login')->withErrors([
                'email' => 'Tautan ganti password tidak valid atau sudah kedaluwarsa.',
            ]);
        }

        $session = $this->sesiValid($token);

        if (! $session) {
            $this->catatKedaluwarsa();

            return redirect()->route('login')->withErrors([
                'email' => 'Tautan ganti password tidak valid atau sudah kedaluwarsa.',
            ]);
        }

        return view('auth.force-password-change', [
            'token' => $token,
            'pengguna' => $session->user,
            'aksiUrl' => URL::temporarySignedRoute(
                'password.wajib-diubah.update',
                $session->expires_at,
                ['token' => $token]
            ),
        ]);
    }

    /**
     * Simpan password baru dan akhiri sesi pendek yang ditolak.
     */
    public function update(Request $request, string $token): RedirectResponse
    {
        if (! $request->hasValidSignature()) {
            $this->catatKedaluwarsa();

            return redirect()->route('login')->withErrors([
                'email' => 'Tautan ganti password tidak valid atau sudah kedaluwarsa.',
            ]);
        }

        $session = $this->sesiValid($token);

        if (! $session) {
            $this->catatKedaluwarsa();

            return redirect()->route('login')->withErrors([
                'email' => 'Tautan ganti password tidak valid atau sudah kedaluwarsa.',
            ]);
        }

        $validated = $request->validate([
            'password_lama' => ['required', 'string'],
            'password' => [
                'required',
                'confirmed',
                'different:password_lama',
                Password::min((int) config('security.password.min_length', 12))
                    ->letters()
                    ->mixedCase()
                    ->numbers()
                    ->symbols(),
            ],
        ], [
            'password.different' => 'Password baru tidak boleh sama dengan password lama.',
        ]);

        $pengguna = $session->user;

        if (! Hash::check($validated['password_lama'], $pengguna->password)) {
            return back()->withErrors([
                'password_lama' => 'Password saat ini tidak sesuai.',
            ]);
        }

        $pengguna->forceFill([
            'password' => $validated['password'],
            'must_change_password' => false,
            'gagal_login' => 0,
            'jumlah_lockout' => 0,
            'terkunci_sampai' => null,
        ])->save();

        $pengguna->tokens()->delete();

        UserSession::where('user_id', $pengguna->id)->delete();

        DB::table('sessions')->where('user_id', $pengguna->id)->delete();

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        LogAktivitas::catat(
            'password_diubah',
            'Pengguna '.$pengguna->email.' mengganti password setelah menolak sesi login.',
            'berhasil',
            $pengguna
        );

        return redirect()->route('login')->with(
            'success',
            'Password berhasil diperbarui. Silakan masuk dengan password baru Anda.'
        );
    }

    /**
     * Hanya sesi yang ditolak dan belum kedaluwarsa yang boleh diganti passwordnya.
     */
    private function sesiValid(string $token): ?UserSession
    {
        return UserSession::with('user')
            ->where('session_reference', $token)
            ->where('is_confirmed', false)
            ->whereNotNull('rejected_at')
            ->where('expires_at', '>', now())
            ->first();
    }

    private function catatKedaluwarsa(): void
    {
        LogAktivitas::catat(
            'tautan_ganti_password_kedaluwarsa',
            'Tautan ganti password wajib tidak valid atau sudah kedaluwarsa.',
            'gagal'
        );
    }
}
