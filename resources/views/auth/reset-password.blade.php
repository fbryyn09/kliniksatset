<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Atur Ulang Kata Sandi - Klinik Umum</title>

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

                <h2>Buat kata sandi baru</h2>

                <p>
                    Gunakan kata sandi yang kuat dan tidak mudah ditebak untuk
                    melindungi akun Anda.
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

            <h1>Atur ulang kata sandi</h1>
            <p class="text-muted mb-4">Masukkan kata sandi baru untuk akun Anda.</p>

            @if ($errors->any())
                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-circle me-2"></i>
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('password.update') }}" method="POST">
                @csrf

                <input type="hidden" name="token" value="{{ $token }}">

                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" name="email" id="email" class="form-control"
                        value="{{ old('email', $email) }}" required autofocus>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Kata sandi baru</label>
                    <div class="input-group">
                        <input type="password" name="password" id="password" class="form-control"
                            placeholder="Masukkan kata sandi baru" required>
                        <button class="btn btn-outline-secondary toggle-password" type="button"
                            data-target="password" aria-label="Tampilkan kata sandi" aria-pressed="false">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="password_confirmation" class="form-label">Konfirmasi kata sandi baru</label>
                    <div class="input-group">
                        <input type="password" name="password_confirmation" id="password_confirmation"
                            class="form-control" placeholder="Ulangi kata sandi baru" required>
                        <button class="btn btn-outline-secondary toggle-password" type="button"
                            data-target="password_confirmation" aria-label="Tampilkan konfirmasi kata sandi"
                            aria-pressed="false">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2">
                    <i class="bi bi-shield-lock me-1"></i> Simpan kata sandi baru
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

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.toggle-password').forEach(function (button) {
                button.addEventListener('click', function () {
                    const target = document.getElementById(button.dataset.target);

                    if (!target) {
                        return;
                    }

                    const tampil = target.type === 'password';
                    target.type = tampil ? 'text' : 'password';
                    button.setAttribute('aria-pressed', tampil ? 'true' : 'false');

                    const icon = button.querySelector('i');
                    if (icon) {
                        icon.classList.toggle('bi-eye', !tampil);
                        icon.classList.toggle('bi-eye-slash', tampil);
                    }
                });
            });
        });
    </script>

</body>

</html>
