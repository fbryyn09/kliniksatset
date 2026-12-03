<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Memproses Konfirmasi - Klinik Umum</title>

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
                    Kami sedang memproses pilihan Anda. Mohon tunggu sebentar,
                    halaman ini akan berlanjut otomatis.
                </p>

                <div class="auth-features">
                    <div class="auth-feature">
                        <i class="bi bi-check2-circle text-success"></i>
                        <span>Kode OTP dikirim setelah memilih <strong>Ya, itu saya</strong></span>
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

            <h1>Memproses Konfirmasi</h1>

            <div class="alert alert-info">
                <i class="bi bi-hourglass-split me-2"></i>
                Pilihan Anda sedang diproses. Jangan tutup halaman ini.
            </div>

            <p class="text-muted">
                Jika halaman tidak berlanjut otomatis, klik tombol di bawah ini.
            </p>

            <form id="form-konfirmasi" action="{{ $aksiUrl }}" method="POST">
                @csrf
                <input type="hidden" name="aksi" value="{{ $aksi }}">

                <button type="submit" class="btn btn-primary w-100 py-2">
                    <i class="bi bi-arrow-right-circle me-1"></i> Lanjutkan
                </button>
            </form>

        </div>

    </div>

    <script>
        document.getElementById('form-konfirmasi').submit();
    </script>

</body>

</html>
