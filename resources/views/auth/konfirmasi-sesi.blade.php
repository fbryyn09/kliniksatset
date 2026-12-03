<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Konfirmasi Login - Klinik Umum</title>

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

                <h2>Konfirmasi Login</h2>

                <p>
                    Terdapat percobaan login ke akun Anda. Apakah ini Anda?
                </p>

                <div class="auth-features">
                    <div class="auth-feature">
                        <i class="bi bi-check2-circle text-success"></i>
                        <span>Pilih <strong>Ya, itu saya</strong> jika Anda yang login</span>
                    </div>

                    <div class="auth-feature">
                        <i class="bi bi-x-circle text-danger"></i>
                        <span>Pilih <strong>Bukan saya</strong> jika tidak dikenal</span>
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
                    <div class="text-muted small">Konfirmasi Login</div>
                </div>
            </div>

            <h1>Apakah ini Anda?</h1>
            <p class="text-muted mb-4">
                Login dari <strong>{{ $pengguna->email }}</strong>
            </p>

            @if ($errors->any())
                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-circle me-2"></i>
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ $aksiUrl }}" method="POST">
                @csrf

                <div class="text-center mb-5">
                    <p class="mb-3">Pilih salah satu opsi di bawah ini:</p>

                    <button type="submit" name="aksi" value="ya"
                        class="btn btn-success w-100 py-3 mb-3">
                        <i class="bi bi-check2-circle me-2"></i>
                        <strong>Ya, itu saya ✅</strong>
                    </button>

                    <button type="submit" name="aksi" value="bukan_saya"
                        class="btn btn-outline-danger w-100 py-3">
                        <i class="bi bi-x-circle me-2"></i>
                        <strong>Bukan saya ❌</strong>
                    </button>
                </div>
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