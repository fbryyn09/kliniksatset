<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Verifikasi OTP Email - Klinik Umum</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="auth-body">

    <div class="auth-shell">

        <aside class="auth-aside">
            <div>
                <div class="d-flex align-items-center gap-3">
                    <div class="brand-mark">
                        <i class="bi bi-envelope-lock"></i>
                    </div>

                    <div>
                        <div class="brand-title">KLINIK UMUM</div>
                        <div class="brand-subtitle">Sistem Pelayanan Klinik</div>
                    </div>
                </div>

                <h2>Verifikasi OTP Email</h2>

                <p>
                    Kode OTP telah dikirim ke email Anda. Masukkan kode 6 digit
                    yang tertera di email untuk melanjutkan login.
                </p>

                <div class="auth-features">
                    <div class="auth-feature">
                        <i class="bi bi-check2-circle"></i>
                        <span>Kode berlaku selama 5 menit</span>
                    </div>

                    <div class="auth-feature">
                        <i class="bi bi-check2-circle"></i>
                        <span>Maksimal 5 percobaan kode</span>
                    </div>

                    <div class="auth-feature">
                        <i class="bi bi-check2-circle"></i>
                        <span>Gunakan kode pemulihan jika email tidak tersedia</span>
                    </div>
                </div>
            </div>

            <div class="auth-aside-footer">
                &copy; {{ date('Y') }} Klinik Umum
            </div>
        </aside>

        <div class="auth-form">

            <div class="auth-mobile-brand">
                <div class="brand-mark" style="width: 42px; height: 42px; font-size: 1.2rem;">
                    <i class="bi bi-envelope-lock"></i>
                </div>

                <div>
                    <div class="fw-bold">KLINIK UMUM</div>
                    <div class="text-muted small">Verifikasi OTP Email</div>
                </div>
            </div>

            <h1>Masukkan Kode OTP</h1>
            <p class="text-muted mb-4">
                Kode telah dikirim ke <strong>{{ $email }}</strong>
            </p>

            @if (session('status'))
                <div class="alert alert-success">
                    <i class="bi bi-check-circle me-2"></i>
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-circle me-2"></i>
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('two-factor.verifikasi-otp') }}" method="POST">
                @csrf

                <div class="mb-3">
                    <label for="kode" class="form-label">Kode OTP 6 digit</label>
                    <input type="text" name="kode" id="kode"
                        class="form-control form-control-lg text-center"
                        inputmode="numeric" autocomplete="one-time-code" maxlength="6"
                        placeholder="000000" autofocus>
                    <div class="form-text">
                        Cek inbox email Anda (termasuk folder spam).
                    </div>
                </div>

                <div class="mb-3">
                    <label for="recovery_code" class="form-label">
                        Atau kode pemulihan
                    </label>
                    <input type="text" name="recovery_code" id="recovery_code"
                        class="form-control" autocomplete="off"
                        placeholder="Kode pemulihan sekali pakai">
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2">
                    <i class="bi bi-unlock me-1"></i> Verifikasi dan Masuk
                </button>
            </form>

            <form action="{{ route('two-factor.kirim-ulang-otp') }}" method="POST" class="mt-3">
                @csrf

                <button type="submit" class="btn btn-outline-secondary w-100">
                    <i class="bi bi-arrow-clockwise me-1"></i> Kirim Ulang OTP
                </button>
            </form>

            <div class="auth-links mt-4">
                <a href="{{ route('login') }}">
                    <i class="bi bi-arrow-left"></i> Kembali ke halaman masuk
                </a>
            </div>

        </div>

    </div>

</body>

</html>