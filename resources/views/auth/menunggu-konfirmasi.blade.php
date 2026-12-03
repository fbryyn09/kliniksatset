<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="refresh" content="15">

    <title>Menunggu Konfirmasi - Klinik Umum</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="auth-body">

    <div class="auth-shell">

        <aside class="auth-aside">
            <div>
                <div class="d-flex align-items-center gap-3">
                    <div class="brand-mark">
                        <i class="bi bi-envelope-check"></i>
                    </div>

                    <div>
                        <div class="brand-title">KLINIK UMUM</div>
                        <div class="brand-subtitle">Sistem Pelayanan Klinik</div>
                    </div>
                </div>

                <h2>Konfirmasi Login</h2>

                <p>
                    Kami perlu memastikan bahwa login ini benar-benar Anda.
                    Email konfirmasi telah dikirim dengan tombol
                    <strong>Ya, itu saya</strong> dan <strong>Bukan saya</strong>.
                </p>

                <div class="auth-features">
                    <div class="auth-feature">
                        <i class="bi bi-check2-circle"></i>
                        <span>Klik <strong>Ya, itu saya</strong> langsung dari email</span>
                    </div>

                    <div class="auth-feature">
                        <i class="bi bi-x-circle"></i>
                        <span>Klik <strong>Bukan saya</strong> jika login tidak dikenal</span>
                    </div>

                    <div class="auth-feature">
                        <i class="bi bi-clock-history"></i>
                        <span>Halaman ini diperbarui otomatis setiap 15 detik</span>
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
                    <i class="bi bi-envelope-check"></i>
                </div>

                <div>
                    <div class="fw-bold">KLINIK UMUM</div>
                    <div class="text-muted small">Menunggu Konfirmasi</div>
                </div>
            </div>

            <h1>Periksa Email Anda</h1>
            <p class="text-muted mb-4">
                Email konfirmasi telah dikirim ke <strong>{{ $email }}</strong>.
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

            <div class="alert alert-info">
                <i class="bi bi-info-circle me-2"></i>
                Setelah Anda memilih <strong>Ya, itu saya</strong> pada email,
                kode OTP akan dikirim dan formulir verifikasi akan muncul di
                halaman ini.
            </div>

            <a href="{{ route('two-factor.otp') }}" class="btn btn-primary w-100 py-2">
                <i class="bi bi-arrow-clockwise me-1"></i> Saya Sudah Mengonfirmasi
            </a>

            <div class="auth-links mt-4">
                <a href="{{ route('login') }}">
                    <i class="bi bi-arrow-left"></i> Kembali ke halaman masuk
                </a>
            </div>

        </div>

    </div>

</body>

</html>
