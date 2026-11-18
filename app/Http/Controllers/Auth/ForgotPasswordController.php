<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\LogAktivitas;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class ForgotPasswordController extends Controller
{
    public function showLinkRequestForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLinkEmail(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $email = strtolower(trim($validated['email']));

        Password::sendResetLink(['email' => $email]);

        $pengguna = User::where('email', $email)->first();

        LogAktivitas::catat(
            'password_reset_diminta',
            'Permintaan tautan reset kata sandi diterima untuk '.$email.'.',
            $pengguna ? 'berhasil' : 'gagal',
            $pengguna
        );

        return back()->with('status', 'Jika email terdaftar, tautan reset kata sandi telah dikirim.');
    }
}
