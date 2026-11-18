<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'Pendaftaran Online - Klinik Umum')</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="public-body">

    <header class="public-navbar">
        <div class="container">
            <div class="d-flex align-items-center justify-content-between gap-3">

                <a href="{{ route('pendaftaran-online.create') }}" class="public-brand">
                    <span class="public-brand-mark">
                        <i class="bi bi-heart-pulse-fill"></i>
                    </span>

                    <span class="public-brand-text">
                        <strong>Klinik Umum</strong>
                        <small>Pendaftaran Online</small>
                    </span>
                </a>

                <nav class="public-links">
                    <a href="{{ route('pendaftaran-online.create') }}"
                        class="{{ request()->routeIs('pendaftaran-online.create') ? 'active' : '' }}">
                        <i class="bi bi-calendar2-plus"></i>
                        <span>Daftar Online</span>
                    </a>

                    <a href="{{ route('pendaftaran-online.status') }}"
                        class="{{ request()->routeIs('pendaftaran-online.status') ? 'active' : '' }}">
                        <i class="bi bi-search"></i>
                        <span>Cek Status</span>
                    </a>

                    <a href="{{ route('login') }}" class="public-login-link">
                        <i class="bi bi-box-arrow-in-right"></i>
                        <span>Masuk Petugas</span>
                    </a>
                </nav>

            </div>
        </div>
    </header>

    <main class="public-main">
        <div class="container">

            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show public-alert" role="alert">
                    <i class="bi bi-check-circle me-2"></i>
                    {{ session('success') }}

                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show public-alert" role="alert">
                    <i class="bi bi-exclamation-circle me-2"></i>
                    {{ session('error') }}

                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif

            @yield('content')

        </div>
    </main>

    <footer class="public-footer">
        <div class="container d-flex flex-column flex-md-row justify-content-between gap-2">
            <div>
                <span>&copy; {{ date('Y') }} Klinik Umum. Pelayanan cepat, mudah, dan terpercaya.</span>
                <span class="text-muted d-block d-md-inline ms-md-1">Pendaftaran online diverifikasi oleh petugas klinik by <strong>Febrian Fahrezi.</strong></span>
            </div>
            <div>
                <a href="{{ route('ketentuan.show') }}" class="text-decoration-none">Syarat &amp; Ketentuan</a>
            </div>
        </div>
    </footer>

    @stack('scripts')

</body>

</html>
