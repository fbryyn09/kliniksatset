<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Ganti Password - Klinik Umum</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="auth-body">

    <div class="auth-shell">

        <aside class="auth-aside">
            <div>
                <div class="d-flex align-items-center gap-3">
                    <div class="brand-mark">
                        <i class="bi bi-key"></i>
                    </div>

                    <div>
                        <div class="brand-title">KLINIK UMUM</div>
                        <div class="brand-subtitle">Sistem Pelayanan Klinik</div>
                    </div>
                </div>

                <h2>Ganti Password Wajib</h2>

                <p>
                    Akun Anda terdeteksi ada aktivitas login yang tidak dikenal.
                    Untuk keamanan akun, Anda wajib mengganti password sebelum
                    melanjutkan penggunaan sistem.
                </p>

                <div class="auth-features">
                    <div class="auth-feature">
                        <i class="bi bi-check2-circle"></i>
                        <span>Password minimal 12 karakter</span>
                    </div>

                    <div class="auth-feature">
                        <i class="bi bi-check2-circle"></i>
                        <span>Gunakan kombinasi huruf, angka, dan simbol</span>
                    </div>

                    <div class="auth-feature">
                        <i class="bi bi-check2-circle"></i>
                        <span>Jangan gunakan password yang sama dengan akun lain</span>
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
                    <i class="bi bi-key"></i>
                </div>

                <div>
                    <div class="fw-bold">KLINIK UMUM</div>
                    <div class="text-muted small">Ganti Password</div>
                </div>
            </div>

            <h1>Ubah Password Anda</h1>
            <p class="text-muted mb-4">
                Silakan buat password baru untuk akun Anda.
            </p>

            @if (session('error'))
                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-circle me-2"></i>
                    {{ session('error') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-circle me-2"></i>
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ $aksiUrl }}" method="POST">
                @csrf

                <div class="mb-3">
                    <label for="password_lama" class="form-label">Password Saat Ini</label>
                    <input type="password" name="password_lama" id="password_lama"
                        class="form-control" placeholder="Masukkan password saat ini" required>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Password Baru</label>
                    <input type="password" name="password" id="password"
                        class="form-control" placeholder="Masukkan password baru" required>
                    <div class="form-text">
                        Minimal 12 karakter, kombinasi huruf besar/kecil, angka, dan simbol.
                    </div>
                </div>

                <div class="mb-3">
                    <label for="password_confirmation" class="form-label">Konfirmasi Password Baru</label>
                    <input type="password" name="password_confirmation" id="password_confirmation"
                        class="form-control" placeholder="Ketik ulang password baru" required>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2">
                    <i class="bi bi-key me-1"></i> Simpan Password Baru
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