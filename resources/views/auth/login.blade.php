<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Masuk - Klinik Umum</title>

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

                <h2>Pelayanan pasien yang rapi, cepat, dan terpercaya.</h2>

                <p>
                    Satu sistem untuk pendaftaran, antrean, rekam medis, farmasi,
                    tagihan, hingga laporan operasional klinik.
                </p>

                <div class="auth-features">
                    <div class="auth-feature">
                        <i class="bi bi-check2-circle"></i>
                        <span>Antrean dan jadwal dokter yang terkendali</span>
                    </div>

                    <div class="auth-feature">
                        <i class="bi bi-check2-circle"></i>
                        <span>Rekam medis dan resep terintegrasi</span>
                    </div>

                    <div class="auth-feature">
                        <i class="bi bi-check2-circle"></i>
                        <span>Laporan kunjungan, pendapatan, dan stok otomatis</span>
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
                    <i class="bi bi-heart-pulse-fill"></i>
                </div>

                <div>
                    <div class="fw-bold">KLINIK UMUM</div>
                    <div class="text-muted small">Sistem Pelayanan Klinik</div>
                </div>
            </div>

            <h1>Selamat datang</h1>
            <p class="text-muted mb-4">Silakan masuk menggunakan akun petugas klinik.</p>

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

            <form action="{{ url('/login') }}" method="POST">
                @csrf

                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" name="email" id="email" class="form-control"
                        placeholder="nama@klinik.com" value="{{ old('email') }}" required autofocus>
                </div>

                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <label for="password" class="form-label mb-0">Password</label>
                        <a href="{{ route('password.request') }}" class="small">Lupa kata sandi?</a>
                    </div>
                    <div class="input-group mt-1">
                        <input type="password" name="password" id="password" class="form-control"
                            placeholder="Masukkan password" required>
                        <button class="btn btn-outline-secondary toggle-password" type="button"
                            data-target="password" aria-label="Tampilkan password" aria-pressed="false">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                @include('ketentuan._checkbox')

                <button type="submit" class="btn btn-primary w-100 py-2">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Masuk
                </button>
            </form>

            <div class="auth-links">
                <a href="{{ route('pendaftaran-online.create') }}">
                    <i class="bi bi-calendar2-plus"></i> Daftar Online
                </a>

                <a href="{{ route('pendaftaran-online.status') }}">
                    <i class="bi bi-search"></i> Cek Status Pendaftaran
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
                    button.setAttribute('aria-label', tampil ? 'Sembunyikan password' : 'Tampilkan password');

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
