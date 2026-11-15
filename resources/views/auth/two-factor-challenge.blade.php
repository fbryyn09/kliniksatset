<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Verifikasi Dua Faktor - Klinik Umum</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="auth-body">

    <div class="auth-shell">

        <aside class="auth-aside">
            <div>
                <div class="d-flex align-items-center gap-3">
                    <div class="brand-mark">
                        <i class="bi bi-shield-lock-fill"></i>
                    </div>

                    <div>
                        <div class="brand-title">KLINIK UMUM</div>
                        <div class="brand-subtitle">Sistem Pelayanan Klinik</div>
                    </div>
                </div>

                <h2>Verifikasi dua faktor.</h2>

                <p>
                    Akun Anda dilindungi autentikasi dua faktor. Masukkan kode dari
                    aplikasi authenticator untuk melanjutkan.
                </p>

                <div class="auth-features">
                    <div class="auth-feature">
                        <i class="bi bi-check2-circle"></i>
                        <span>Kode berubah setiap 30 detik</span>
                    </div>

                    <div class="auth-feature">
                        <i class="bi bi-check2-circle"></i>
                        <span>Gunakan kode pemulihan jika perangkat hilang</span>
                    </div>

                    <div class="auth-feature">
                        <i class="bi bi-check2-circle"></i>
                        <span>Jangan bagikan kode kepada siapa pun</span>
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
                    <i class="bi bi-shield-lock-fill"></i>
                </div>

                <div>
                    <div class="fw-bold">KLINIK UMUM</div>
                    <div class="text-muted small">Verifikasi Dua Faktor</div>
                </div>
            </div>

            <h1>Verifikasi dua faktor</h1>
            <p class="text-muted mb-4">
                Masuk sebagai <strong>{{ $email }}</strong>
            </p>

            @if ($errors->any())
                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-circle me-2"></i>
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('two-factor.verify') }}" method="POST">
                @csrf

                <div class="mb-3">
                    <label for="code" class="form-label">Kode 6 digit</label>
                    <input type="text" name="code" id="code"
                        class="form-control form-control-lg text-center"
                        inputmode="numeric" autocomplete="one-time-code" maxlength="6"
                        placeholder="000000" autofocus>
                </div>

                <div class="mb-4">
                    <label for="recovery_code" class="form-label">
                        Atau kode pemulihan
                    </label>
                    <input type="text" name="recovery_code" id="recovery_code"
                        class="form-control" autocomplete="off"
                        placeholder="Kode pemulihan sekali pakai">
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2">
                    <i class="bi bi-shield-check me-1"></i> Verifikasi
                </button>
            </form>

            <div class="auth-links">
                <a href="{{ route('login') }}">
                    <i class="bi bi-arrow-left"></i> Kembali ke halaman masuk
                </a>
            </div>

        </div>

    </div>

</body>

</html>
