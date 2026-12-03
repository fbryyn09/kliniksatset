@extends('layouts.app')

@section('title', 'Aktivasi 2FA')

@section('page-title', 'Aktivasi Autentikasi Dua Faktor')
@section('page-subtitle', 'Verifikasi email dengan kode OTP')

@section('content')

    <div class="mb-4">
        <h4 class="fw-bold mb-1">Aktivasi Autentikasi Dua Faktor</h4>
        <p class="text-muted mb-0">
            Kode OTP telah dikirim ke email Anda. Masukkan kode 6 digit
            untuk memverifikasi bahwa email ini bisa diakses dan aktifkan 2FA.
        </p>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-circle me-2"></i>
            {{ $errors->first() }}
        </div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <h5 class="fw-bold mb-3">Masukkan Kode OTP</h5>
            <p class="text-muted small mb-3">
                Email tujuan: <strong>{{ $email }}</strong>
            </p>

            <form action="{{ route('keamanan.dua-faktor.simpan') }}" method="POST">
                @csrf

                <div class="mb-4">
                    <label for="code" class="form-label">Kode OTP 6 Digit</label>
                    <input type="text" name="code" id="code"
                        class="form-control form-control-lg text-center @error('code') is-invalid @enderror"
                        inputmode="numeric" maxlength="6" placeholder="000000" required autofocus>

                    @error('code')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror

                    <div class="form-text mt-2">
                        Kode berlaku selama 5 menit. Cek inbox email Anda (termasuk folder spam).
                    </div>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-auto flex-grow-1">
                        <i class="bi bi-envelope-lock me-1"></i> Verifikasi dan Aktifkan 2FA
                    </button>

                    <a href="{{ route('keamanan.index') }}" class="btn btn-outline-secondary">
                        Batal
                    </a>
                </div>
            </form>

            <hr class="my-4">

            <div class="alert alert-info">
                <i class="bi bi-info-circle me-2"></i>
                <strong>Setiap aktivasi 2FA:</strong> Anda akan menerima 8-10 kode pemulihan sekali pakai.
                Simpan kode-kode ini dengan aman. Kode pemulihan dapat digunakan jika email tidak tersedia.
            </div>
        </div>
    </div>

@endsection