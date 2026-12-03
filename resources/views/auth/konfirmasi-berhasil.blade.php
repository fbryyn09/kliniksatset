<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Konfirmasi Berhasil - Klinik Umum</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="auth-body">

    <div class="auth-shell">

        <aside class="auth-aside">
            <div>
                <div class="d-flex align-items-center gap-3">
                    <div class="brand-mark">
                        <i class="bi bi-shield-check"></i>
                    </div>

                    <div>
                        <div class="brand-title">KLINIK UMUM</div>
                        <div class="brand-subtitle">Sistem Pelayanan Klinik</div>
                    </div>
                </div>

                <h2>Konfirmasi Berhasil</h2>

                <p>
                    Login telah Anda konfirmasi. Kode OTP sudah dikirim ke email
                    pemilik akun untuk menyelesaikan proses masuk.
                </p>

                <div class="auth-features">
                    <div class="auth-feature">
                        <i class="bi bi-envelope-check text-success"></i>
                        <span>Kode OTP berlaku selama 5 menit</span>
                    </div>

                    <div class="auth-feature">
                        <i class="bi bi-arrow-repeat"></i>
                        <span>Halaman login akan otomatis menampilkan formulir OTP</span>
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
                    <i class="bi bi-shield-check"></i>
                </div>

                <div>
                    <div class="fw-bold">KLINIK UMUM</div>
                    <div class="text-muted small">Konfirmasi Berhasil</div>
                </div>
            </div>

            <h1>Sesi Login Dikonfirmasi</h1>

            <div class="alert alert-success">
                <i class="bi bi-check-circle me-2"></i>
                {{ $pesan }}
            </div>

            <p class="text-muted">
                Kode OTP telah dikirim ke <strong>{{ $email }}</strong>.
            </p>

            <div class="alert alert-info">
                <i class="bi bi-info-circle me-2"></i>
                Kembali ke tab atau perangkat tempat Anda login. Halaman tersebut
                akan otomatis menampilkan formulir verifikasi OTP dalam beberapa detik.
            </div>

            <a href="{{ route('login') }}" class="btn btn-primary w-100 py-2">
                <i class="bi bi-box-arrow-in-right me-1"></i> Kembali ke Halaman Masuk
            </a>

        </div>

    </div>

</body>

</html>
