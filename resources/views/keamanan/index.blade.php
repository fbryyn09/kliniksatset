@extends('layouts.app')

@section('title', 'Keamanan Akun')

@section('page-title', 'Keamanan Akun')
@section('page-subtitle', 'Kelola password dan autentikasi dua faktor')

@section('content')

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle me-2"></i>
            {{ session('success') }}

            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-circle me-2"></i>
            {{ session('error') }}

            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-circle me-2"></i>
            {{ $errors->first() }}
        </div>
    @endif

    @if ($pengguna->must_change_password)
        <div class="alert alert-warning">
            <i class="bi bi-shield-exclamation me-2"></i>
            Anda wajib mengganti password sebelum mengakses fitur lain.
        </div>
    @endif

    @if (! empty($kodePemulihan))
        <div class="card border-warning shadow-sm mb-4">
            <div class="card-body">
                <h5 class="fw-bold mb-2">
                    <i class="bi bi-key me-2 text-warning"></i>
                    Simpan kode pemulihan ini sekarang
                </h5>

                <p class="text-muted small mb-3">
                    Setiap kode hanya dapat dipakai satu kali. Simpan di tempat aman
                    dan jangan bagikan kepada siapa pun.
                </p>

                <div class="row g-2">
                    @foreach ($kodePemulihan as $kode)
                        <div class="col-6 col-md-3">
                            <code class="d-block bg-light rounded px-3 py-2 text-center">{{ $kode }}</code>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    <div class="row g-4">

        <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <div class="d-flex align-items-start gap-3 mb-3">
                        <div class="brand-mark" style="width: 42px; height: 42px; font-size: 1.1rem;">
                            <i class="bi bi-lock-fill"></i>
                        </div>

                        <div>
                            <h5 class="fw-bold mb-1">Password</h5>
                            <p class="text-muted small mb-0">
                                Gunakan password kuat dan unik untuk akun Anda.
                            </p>
                        </div>
                    </div>

                    <a href="{{ route('keamanan.password') }}" class="btn btn-primary">
                        <i class="bi bi-pencil-square me-1"></i> Ganti Password
                    </a>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <div class="d-flex align-items-start gap-3 mb-3">
                        <div class="brand-mark" style="width: 42px; height: 42px; font-size: 1.1rem;">
                            <i class="bi bi-shield-lock-fill"></i>
                        </div>

                        <div>
                            <h5 class="fw-bold mb-1">Autentikasi Dua Faktor (2FA)</h5>
                            <p class="text-muted small mb-0">
                                Lindungi akun dengan kode OTP yang dikirim ke email Anda.
                            </p>
                        </div>
                    </div>

                    @if ($pengguna->hasTwoFactorEnabled())
                        <div class="alert alert-success py-2">
                            <i class="bi bi-check-circle me-1"></i>
                            <strong>2FA aktif.</strong>
                            @if ($pengguna->requiresTwoFactor())
                                Peran Anda mewajibkan 2FA.
                            @endif
                        </div>

                        @if ($pengguna->requiresTwoFactor())
                            <p class="text-muted small mb-0">
                                2FA wajib untuk peran <strong>{{ ucfirst(str_replace('_', ' ', $pengguna->peran->nama_peran)) }}</strong>
                                sehingga tidak dapat dinonaktifkan.
                            </p>
                        @else
                            <form action="{{ route('keamanan.dua-faktor.kirim-otp') }}" method="POST" class="mb-3">
                                @csrf

                                <button type="submit" class="btn btn-outline-primary btn-sm">
                                    <i class="bi bi-envelope me-1"></i> Kirim Kode OTP ke Email
                                </button>
                            </form>

                            <form action="{{ route('keamanan.dua-faktor.nonaktifkan') }}" method="POST">
                                @csrf
                                @method('DELETE')

                                <div class="mb-2">
                                    <label class="form-label small">Password</label>
                                    <input type="password" name="password" class="form-control" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label small">Kode OTP Email</label>
                                    <input type="text" name="code" class="form-control" inputmode="numeric"
                                        maxlength="6" placeholder="000000" required>
                                </div>

                                <button type="submit" class="btn btn-outline-danger">
                                    <i class="bi bi-shield-slash me-1"></i> Nonaktifkan 2FA
                                </button>
                            </form>
                        @endif
                    @else
                        <div class="alert alert-warning py-2">
                            <i class="bi bi-exclamation-triangle me-1"></i>
                            <strong>2FA belum aktif.</strong>
                            @if ($pengguna->requiresTwoFactor())
                                Peran Anda mewajibkan 2FA sebelum memakai aplikasi.
                            @endif
                        </div>

                        <form action="{{ route('keamanan.dua-faktor.mulai') }}" method="POST">
                            @csrf

                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-envelope-check me-1"></i> Aktifkan 2FA via Email
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>

    </div>

@endsection
