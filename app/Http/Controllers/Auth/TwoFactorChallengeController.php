<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TwoFactorChallengeController extends Controller
{
    /**
     * Tampilkan halaman konfirmasi sesi jika ada pending session,
     * atau halaman input OTP email.
     */
    public function create(Request $request): View|RedirectResponse
    {
        $penggunaId = $request->session()->get('two_factor.pending_id');
        $sessionReference = $request->session()->get('two_factor.session_reference');

        if (! $penggunaId) {
            return redirect()->route('login');
        }

        $pengguna = User::query()->find($penggunaId);

        if (! $pengguna || ! $pengguna->hasTwoFactorEnabled()) {
            $request->session()->forget(['two_factor.pending_id', 'two_factor.attempts', 'two_factor.session_reference']);

            return redirect()->route('login');
        }

        $session = $sessionReference
            ? UserSession::where('session_reference', $sessionReference)->first()
            : null;

        if (! $session || ! $session->isActive() || $session->isRejected()) {
            $request->session()->forget(['two_factor.pending_id', 'two_factor.session_reference']);

            return redirect()->route('login')->withErrors([
                'email' => 'Sesi login tidak valid atau sudah kedaluwarsa. Silakan login kembali.',
            ]);
        }

        return redirect()->route('two-factor.otp');
    }
}
