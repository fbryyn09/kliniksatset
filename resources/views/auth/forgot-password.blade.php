<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Lupa Kata Sandi - Klinik Umum</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="auth-body">

    <div class="auth-shell">
        <aside class="auth-aside">
            <div>
                <div class="d-flex align-items-center gap-3">
                    <div class="brand-mark">
                        <i class="bi bi-heart-pulse-fill"></i>
                    </div>

                    <div>
                        <div class="brand-title">KLINIK UMUM</div>
                        <div class="brand-subtitle">Sistem Pelayanan Klinik</div>
                    </div>
                </div>

                <h2>Pemulihan akses akun</h2>

                <p>
                    Masukkan email akun Anda. Jika terdaftar, kami akan mengirimkan
                    tautan untuk mengatur ulang kata sandi.
                </p>
            </div>

            <div class="auth-aside-footer">
                &copy; {{ date('Y') }} Klinik Umum
            </div>
        </aside>

        <div class="auth-form">

            <div class="auth-mobile-brand">
                <div class="brand-mark" style="width: 42px; height: 42px; font-size: 1.2rem;">
                    <i class="bi bi-heart-pulse-fill"></i>
                </div>

                <div>
                    <div class="fw-bold">KLINIK UMUM</div>
                    <div class="text-muted small">Sistem Pelayanan Klinik</div>
                </div>
            </div>

            <h1>Lupa kata sandi</h1>
            <p class="text-muted mb-4">Kami akan mengirim tautan pemulihan ke email Anda.</p>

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

            <form action="{{ route('password.email') }}" method="POST">
                @csrf

                <div class="mb-4">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" name="email" id="email" class="form-control"
                        placeholder="nama@klinik.com" value="{{ old('email') }}" required autofocus>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2">
                    <i class="bi bi-envelope me-1"></i> Kirim tautan reset
                </button>
            </form>

            <div class="auth-links">
                <a href="{{ route('login') }}">
                    <i class="bi bi-arrow-left"></i> Kembali ke halaman masuk
                </a>
            </div>

            <div class="text-center text-muted mt-4" style="font-size: 0.7rem;">
                &copy; {{ date('Y') }} Sistem Informasi Klinik Umum
            </div>

        </div>
    </div>

</body>

</html>
