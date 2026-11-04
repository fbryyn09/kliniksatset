<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\LogAktivitas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $kredensial = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $kredensial['status_aktif'] = true;

        if (Auth::attempt($kredensial)) {
            $request->session()->regenerate();

            LogAktivitas::catat(
                'login',
                'Pengguna '.$request->user()->nama_pengguna.' berhasil masuk ke sistem.'
            );

            $peran = $request->user()->peran->nama_peran;

            if ($peran === 'admin') {
                return redirect()->intended('/dashboard');
            }

            if ($peran === 'dokter') {
                return redirect('/dokter/dashboard');
            }

            if ($peran === 'petugas_klinik') {
                return redirect('/petugas/dashboard');
            }

            Auth::logout();

            return redirect('/login')->withErrors([
                'email' => 'Role pengguna tidak dikenali.',
            ]);
        }

        LogAktivitas::catat(
            'login_gagal',
            'Percobaan login gagal untuk email '.$kredensial['email'].'.',
            'gagal'
        );

        return back()->withErrors([
            'email' => 'Email atau password yang kamu masukkan salah.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        LogAktivitas::catat(
            'logout',
            'Pengguna '.$request->user()->nama_pengguna.' keluar dari sistem.'
        );

        Auth::logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
