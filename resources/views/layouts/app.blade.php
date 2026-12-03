<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Sistem Informasi Klinik')</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="app-body">

    @auth
        @php
            $namaRoute = request()->route()?->getName();

            $petaHalaman = [
                'dashboard' => ['Dashboard Admin', 'Ringkasan operasional klinik hari ini'],
                'dokter.dashboard' => ['Dashboard Dokter', 'Antrean dan aktivitas pelayanan medis'],
                'petugas.dashboard' => ['Dashboard Petugas', 'Ringkasan farmasi dan kasir'],
                'pasien.index' => ['Data Pasien', 'Kelola identitas dan rekam pasien'],
                'pasien.create' => ['Tambah Pasien', 'Lengkapi identitas pasien baru'],
                'pasien.show' => ['Detail Pasien', 'Riwayat kunjungan dan identitas pasien'],
                'pasien.edit' => ['Ubah Pasien', 'Perbarui identitas pasien'],
                'dokter.index' => ['Data Dokter', 'Kelola akun dan profil dokter'],
                'dokter.create' => ['Tambah Dokter', 'Buat akun dan profil dokter baru'],
                'dokter.show' => ['Detail Dokter', 'Profil dan jadwal praktik dokter'],
                'dokter.edit' => ['Ubah Dokter', 'Perbarui data dokter'],
                'jadwal-dokter.index' => ['Jadwal Dokter', 'Atur hari, jam, dan kuota praktik'],
                'jadwal-dokter.create' => ['Tambah Jadwal', 'Buat jadwal praktik dokter'],
                'jadwal-dokter.edit' => ['Ubah Jadwal', 'Perbarui jadwal praktik dokter'],
                'kunjungan.index' => ['Kunjungan Pasien', 'Pendaftaran dan antrean pasien'],
                'kunjungan.create' => ['Daftarkan Kunjungan', 'Buat kunjungan pasien baru'],
                'kunjungan.show' => ['Detail Kunjungan', 'Rekam medis, resep, dan tagihan'],
                'kunjungan.tiket' => ['Tiket Antrean', 'Cetak tiket antrean pasien'],
                'dokter.antrean' => ['Antrean Pasien', 'Pasien yang menunggu pemeriksaan'],
                'obat.index' => ['Data Obat & Stok', 'Kelola persediaan dan mutasi obat'],
                'obat.create' => ['Tambah Obat', 'Daftarkan obat baru'],
                'obat.show' => ['Detail Obat', 'Stok dan riwayat mutasi obat'],
                'obat.edit' => ['Ubah Obat', 'Perbarui data obat'],
                'farmasi.resep.index' => ['Antrean Resep', 'Resep yang menunggu dispensing'],
                'farmasi.resep.show' => ['Detail Resep', 'Siapkan dan serahkan obat'],
                'tagihan.index' => ['Tagihan & Pembayaran', 'Kelola tagihan pasien'],
                'tagihan.create' => ['Buat Tagihan', 'Hitung biaya layanan pasien'],
                'tagihan.show' => ['Detail Tagihan', 'Riwayat pembayaran tagihan'],
                'laporan.index' => ['Laporan Operasional', 'Ringkasan kunjungan, pendapatan, dan stok'],
                'laporan.log' => ['Log Aktivitas', 'Jejak audit tindakan pengguna'],
                'petugas.pendaftaran-online.index' => ['Verifikasi Pendaftaran', 'Antrean pendaftaran online'],
                'petugas.pendaftaran-online.show' => ['Detail Pendaftaran', 'Verifikasi data pendaftaran online'],
                'pengguna.index' => ['Manajemen Pengguna', 'Kelola akun, blokir, password, dan 2FA'],
                'keamanan.index' => ['Keamanan Akun', 'Kelola password dan autentikasi dua faktor'],
                'keamanan.password' => ['Ganti Password', 'Perbarui kata sandi akun Anda'],
                'keamanan.dua-faktor.konfirmasi' => ['Aktivasi 2FA', 'Masukkan kode OTP yang dikirim ke email Anda'],
            ];

            $halaman = $petaHalaman[$namaRoute] ?? ['Sistem Informasi Klinik', 'Manajemen pelayanan pasien'];
            $judulHalaman = trim($__env->yieldContent('page-title')) ?: $halaman[0];
            $subJudulHalaman = trim($__env->yieldContent('page-subtitle')) ?: $halaman[1];
            $peran = auth()->user()->peran->nama_peran;
            $inisial = strtoupper(substr(auth()->user()->nama_pengguna, 0, 1));
        @endphp

        <div class="app-shell">

            {{-- ================= SIDEBAR ================= --}}
            <aside class="app-sidebar" id="appSidebar">

                <div class="sidebar-brand">
                    <div class="brand-mark">
                        <i class="bi bi-heart-pulse-fill"></i>
                    </div>

                    <div>
                        <div class="brand-title">KLINIK UMUM</div>
                        <div class="brand-subtitle">Sistem Pelayanan Klinik</div>
                    </div>
                </div>

                <span class="sidebar-role">
                    <i class="bi bi-shield-check"></i>
                    {{ ucfirst(str_replace('_', ' ', $peran)) }}
                </span>

                <div class="sidebar-scroll">
                    <nav class="nav flex-column">

                        {{-- ================= MENU ADMIN ================= --}}
                        @if (in_array($peran, ['admin', 'super_admin'], true))
                            <div class="sidebar-section-label">Ringkasan</div>

                            <a href="{{ route('dashboard') }}"
                                class="sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                                <i class="bi bi-grid-1x2"></i>
                                <span>Dashboard</span>
                            </a>

                            <div class="sidebar-section-label">Manajemen Klinik</div>

                            <a href="{{ route('pasien.index') }}"
                                class="sidebar-link {{ request()->routeIs('pasien.*') ? 'active' : '' }}">
                                <i class="bi bi-people"></i>
                                <span>Data Pasien</span>
                            </a>

                            <a href="{{ route('dokter.index') }}"
                                class="sidebar-link {{ request()->routeIs('dokter.index', 'dokter.create', 'dokter.edit', 'dokter.show') ? 'active' : '' }}">
                                <i class="bi bi-person-badge"></i>
                                <span>Data Dokter</span>
                            </a>

                            <a href="{{ route('jadwal-dokter.index') }}"
                                class="sidebar-link {{ request()->routeIs('jadwal-dokter.*') ? 'active' : '' }}">
                                <i class="bi bi-calendar-week"></i>
                                <span>Jadwal Dokter</span>
                            </a>

                            <a href="{{ route('kunjungan.index') }}"
                                class="sidebar-link {{ request()->routeIs('kunjungan.*') ? 'active' : '' }}">
                                <i class="bi bi-clipboard2-pulse"></i>
                                <span>Kunjungan Pasien</span>
                            </a>

                            <a href="{{ route('petugas.pendaftaran-online.index') }}"
                                class="sidebar-link {{ request()->routeIs('petugas.pendaftaran-online.*') ? 'active' : '' }}">
                                <i class="bi bi-globe2"></i>
                                <span>Pendaftaran Online</span>
                            </a>

                            <div class="sidebar-section-label">Farmasi & Kasir</div>

                            <a href="{{ route('obat.index') }}"
                                class="sidebar-link {{ request()->routeIs('obat.*') ? 'active' : '' }}">
                                <i class="bi bi-capsule"></i>
                                <span>Data Obat & Stok</span>
                            </a>

                            <a href="{{ route('farmasi.resep.index') }}"
                                class="sidebar-link {{ request()->routeIs('farmasi.resep.*') ? 'active' : '' }}">
                                <i class="bi bi-file-medical"></i>
                                <span>Antrean Resep</span>
                            </a>

                            <a href="{{ route('tagihan.index') }}"
                                class="sidebar-link {{ request()->routeIs('tagihan.*') ? 'active' : '' }}">
                                <i class="bi bi-receipt"></i>
                                <span>Tagihan & Pembayaran</span>
                            </a>

                            <div class="sidebar-section-label">Laporan & Keamanan</div>

                            <a href="{{ route('laporan.index') }}"
                                class="sidebar-link {{ request()->routeIs('laporan.index', 'laporan.export') ? 'active' : '' }}">
                                <i class="bi bi-bar-chart-line"></i>
                                <span>Laporan Operasional</span>
                            </a>

                            <a href="{{ route('laporan.log') }}"
                                class="sidebar-link {{ request()->routeIs('laporan.log') ? 'active' : '' }}">
                                <i class="bi bi-shield-lock"></i>
                                <span>Log Aktivitas</span>
                            </a>

                            <a href="{{ route('pengguna.index') }}"
                                class="sidebar-link {{ request()->routeIs('pengguna.*') ? 'active' : '' }}">
                                <i class="bi bi-person-gear"></i>
                                <span>Manajemen Pengguna</span>
                            </a>

                            <a href="{{ route('keamanan.index') }}"
                                class="sidebar-link {{ request()->routeIs('keamanan.*') ? 'active' : '' }}">
                                <i class="bi bi-shield-check"></i>
                                <span>Keamanan Akun</span>
                            </a>

                            {{-- ================= MENU DOKTER ================= --}}
                        @elseif ($peran === 'dokter')
                            <div class="sidebar-section-label">Ringkasan</div>

                            <a href="{{ route('dokter.dashboard') }}"
                                class="sidebar-link {{ request()->routeIs('dokter.dashboard') ? 'active' : '' }}">
                                <i class="bi bi-grid-1x2"></i>
                                <span>Dashboard</span>
                            </a>

                            <div class="sidebar-section-label">Pelayanan Medis</div>

                            <a href="{{ route('dokter.antrean') }}"
                                class="sidebar-link {{ request()->routeIs('dokter.antrean', 'dokter.kunjungan.*', 'dokter.pemeriksaan.*', 'dokter.resep.*') ? 'active' : '' }}">
                                <i class="bi bi-people"></i>
                                <span>Antrean Pasien</span>
                            </a>

                            <div class="sidebar-section-label">Keamanan</div>

                            <a href="{{ route('keamanan.index') }}"
                                class="sidebar-link {{ request()->routeIs('keamanan.*') ? 'active' : '' }}">
                                <i class="bi bi-shield-check"></i>
                                <span>Keamanan Akun</span>
                            </a>

                            {{-- ================= MENU PETUGAS ================= --}}
                        @elseif ($peran === 'petugas_klinik')
                            <div class="sidebar-section-label">Ringkasan</div>

                            <a href="{{ route('petugas.dashboard') }}"
                                class="sidebar-link {{ request()->routeIs('petugas.dashboard') ? 'active' : '' }}">
                                <i class="bi bi-grid-1x2"></i>
                                <span>Dashboard</span>
                            </a>

                            <div class="sidebar-section-label">Pelayanan Klinik</div>

                            <a href="{{ route('petugas.pendaftaran-online.index') }}"
                                class="sidebar-link {{ request()->routeIs('petugas.pendaftaran-online.*') ? 'active' : '' }}">
                                <i class="bi bi-globe2"></i>
                                <span>Pendaftaran Online</span>
                            </a>

                            <a href="{{ route('obat.index') }}"
                                class="sidebar-link {{ request()->routeIs('obat.*') ? 'active' : '' }}">
                                <i class="bi bi-capsule"></i>
                                <span>Data Obat & Stok</span>
                            </a>

                            <a href="{{ route('farmasi.resep.index') }}"
                                class="sidebar-link {{ request()->routeIs('farmasi.resep.*') ? 'active' : '' }}">
                                <i class="bi bi-file-medical"></i>
                                <span>Antrean Resep</span>
                            </a>

                            <a href="{{ route('tagihan.index') }}"
                                class="sidebar-link {{ request()->routeIs('tagihan.*') ? 'active' : '' }}">
                                <i class="bi bi-receipt"></i>
                                <span>Tagihan & Pembayaran</span>
                            </a>

                            <div class="sidebar-section-label">Keamanan</div>

                            <a href="{{ route('keamanan.index') }}"
                                class="sidebar-link {{ request()->routeIs('keamanan.*') ? 'active' : '' }}">
                                <i class="bi bi-shield-check"></i>
                                <span>Keamanan Akun</span>
                            </a>
                        @endif

                    </nav>
                </div>

                <div class="sidebar-footer">
                    <div class="sidebar-user">
                        <div class="user-avatar">{{ $inisial }}</div>

                        <div class="sidebar-user-info flex-grow-1">
                            <div class="sidebar-user-name">{{ auth()->user()->nama_pengguna }}</div>
                            <div class="sidebar-user-role">{{ str_replace('_', ' ', $peran) }}</div>
                        </div>

                        <form action="{{ route('logout') }}" method="POST" class="ms-1">
                            @csrf

                            <button type="submit" class="btn btn-sm text-white-50 p-1 border-0"
                                title="Keluar" aria-label="Keluar">
                                <i class="bi bi-box-arrow-right"></i>
                            </button>
                        </form>
                    </div>
                </div>

            </aside>

            <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

            {{-- ================= PANEL UTAMA ================= --}}
            <div class="app-main">

                <header class="app-topbar">
                    <div class="topbar-left">
                        <button type="button" class="icon-btn mobile-only" id="tombolSidebar"
                            aria-label="Buka menu" aria-controls="appSidebar" aria-expanded="false">
                            <i class="bi bi-list fs-5"></i>
                        </button>

                        <div class="min-w-0">
                            <div class="topbar-title">{{ $judulHalaman }}</div>
                            <div class="topbar-subtitle">{{ $subJudulHalaman }}</div>
                        </div>
                    </div>

                    <div class="topbar-actions">
                        <span class="topbar-date">
                            <i class="bi bi-calendar3"></i>
                            {{ now()->translatedFormat('d M Y') }}
                        </span>

                        <a href="{{ route('pendaftaran-online.create') }}" target="_blank" class="icon-btn d-none d-md-inline-flex"
                            title="Buka halaman pendaftaran online">
                            <i class="bi bi-globe2"></i>
                        </a>

                        <div class="dropdown">
                            <a href="#" class="user-chip" data-bs-toggle="dropdown" aria-expanded="false">
                                <div class="user-avatar">{{ $inisial }}</div>

                                <div class="user-meta text-start">
                                    <div class="user-name">{{ auth()->user()->nama_pengguna }}</div>
                                    <div class="user-role">{{ str_replace('_', ' ', $peran) }}</div>
                                </div>

                                <i class="bi bi-chevron-down small text-muted ms-1"></i>
                            </a>

                            <ul class="dropdown-menu dropdown-menu-end">
                                <li class="px-3 pt-2 pb-1">
                                    <div class="fw-bold small">{{ auth()->user()->nama_pengguna }}</div>
                                    <div class="text-muted small">{{ auth()->user()->email }}</div>
                                </li>

                                <li>
                                    <hr class="dropdown-divider">
                                </li>

                                <li>
                                    <a class="dropdown-item" href="{{ route('pendaftaran-online.create') }}"
                                        target="_blank">
                                        <i class="bi bi-globe2 me-2"></i> Halaman Pendaftaran Publik
                                    </a>
                                </li>

                                @if (in_array($peran, ['admin', 'super_admin'], true))
                                    <li>
                                        <a class="dropdown-item" href="{{ route('laporan.log') }}">
                                            <i class="bi bi-shield-lock me-2"></i> Log Aktivitas
                                        </a>
                                    </li>

                                    <li>
                                        <a class="dropdown-item" href="{{ route('pengguna.index') }}">
                                            <i class="bi bi-person-gear me-2"></i> Manajemen Pengguna
                                        </a>
                                    </li>
                                @endif

                                <li>
                                    <a class="dropdown-item" href="{{ route('keamanan.index') }}">
                                        <i class="bi bi-shield-check me-2"></i> Keamanan Akun
                                    </a>
                                </li>

                                <li>
                                    <hr class="dropdown-divider">
                                </li>

                                <li>
                                    <form action="{{ route('logout') }}" method="POST">
                                        @csrf

                                        <button type="submit" class="dropdown-item text-danger">
                                            <i class="bi bi-box-arrow-right me-2"></i> Keluar
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    </div>
                </header>

                <main class="app-content">
                    @yield('content')
                </main>

            </div>

        </div>

        {{-- ================= MODAL IDLE LOGOUT ================= --}}
        <div class="modal fade" id="idleLogoutModal" tabindex="-1" aria-labelledby="idleLogoutLabel"
            aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="idleLogoutLabel">
                            <i class="bi bi-clock-history me-2 text-warning"></i>
                            Sesi hampir berakhir
                        </h5>
                    </div>

                    <div class="modal-body">
                        <p class="mb-2">
                            Tidak ada aktivitas terdeteksi. Anda akan keluar otomatis dalam
                            <strong id="idleCountdown">{{ (int) config('security.idle_warning', 60) }}</strong>
                            detik.
                        </p>

                        <p class="text-muted small mb-0">
                            Klik <strong>Tetap Masuk</strong> untuk melanjutkan sesi.
                        </p>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-primary" id="idleStay">
                            <i class="bi bi-arrow-clockwise me-1"></i> Tetap Masuk
                        </button>

                        <form action="{{ route('logout') }}" method="POST" id="idleLogoutForm">
                            @csrf

                            <button type="submit" class="btn btn-outline-danger">
                                <i class="bi bi-box-arrow-right me-1"></i> Logout Sekarang
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @else
        @yield('content')
    @endauth

    @auth
        <script>
            window.KLINIK_SECURITY = {
                idleTimeout: {{ (int) config('security.idle_timeout', 300) }},
                idleWarning: {{ (int) config('security.idle_warning', 60) }},
                heartbeatUrl: @json(route('sesi.aktivitas')),
                loginUrl: @json(route('login')),
            };
        </script>
    @endauth

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const body = document.body;
            const tombol = document.getElementById('tombolSidebar');
            const backdrop = document.getElementById('sidebarBackdrop');

            function tutupSidebar() {
                body.classList.remove('sidebar-open');

                if (tombol) {
                    tombol.setAttribute('aria-expanded', 'false');
                }
            }

            if (tombol) {
                tombol.addEventListener('click', function() {
                    const terbuka = body.classList.toggle('sidebar-open');
                    tombol.setAttribute('aria-expanded', terbuka ? 'true' : 'false');
                });
            }

            if (backdrop) {
                backdrop.addEventListener('click', tutupSidebar);
            }

            window.addEventListener('keydown', function(event) {
                if (event.key === 'Escape') {
                    tutupSidebar();
                }
            });
        });
    </script>

    @stack('scripts')

</body>

</html>
