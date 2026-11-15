@extends('layouts.app')

@section('title', 'Aktivasi 2FA')

@section('page-title', 'Aktivasi 2FA')
@section('page-subtitle', 'Pindai QR code dengan aplikasi authenticator')

@section('content')

    <div class="mb-4">
        <h4 class="fw-bold mb-1">Aktivasi Autentikasi Dua Faktor</h4>
        <p class="text-muted mb-0">
            Pindai QR code di bawah dengan Google Authenticator, Microsoft Authenticator,
            Authy, atau aplikasi TOTP lainnya.
        </p>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-circle me-2"></i>
            {{ $errors->first() }}
        </div>
    @endif

    <div class="row g-4">

        <div class="col-12 col-lg-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4 text-center">
                    <img src="{{ $qrCode }}" alt="QR Code 2FA" class="img-fluid mb-3"
                        style="max-width: 220px;">

                    <p class="text-muted small mb-1">Atau masukkan kode ini secara manual:</p>
                    <code class="d-block bg-light rounded px-3 py-2 text-break">{{ $secret }}</code>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-2">Konfirmasi Kode</h5>
                    <p class="text-muted small mb-4">
                        Masukkan kode 6 digit yang muncul di aplikasi authenticator untuk
                        menyelesaikan aktivasi.
                    </p>

                    <form action="{{ route('keamanan.dua-faktor.simpan') }}" method="POST">
                        @csrf

                        <div class="mb-4">
                            <label for="code" class="form-label">Kode 6 Digit</label>
                            <input type="text" name="code" id="code"
                                class="form-control form-control-lg text-center @error('code') is-invalid @enderror"
                                inputmode="numeric" maxlength="6" placeholder="000000" required autofocus>

                            @error('code')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-shield-check me-1"></i> Aktifkan 2FA
                            </button>

                            <a href="{{ route('keamanan.index') }}" class="btn btn-outline-secondary">
                                Batal
                            </a>
                        </div>
                    </form>

                    <hr class="my-4">

                    <p class="text-muted small mb-0">
                        URL otpauth:
                        <code class="text-break">{{ $otpauth }}</code>
                    </p>
                </div>
            </div>
        </div>

    </div>

@endsection
