@extends('layouts.app')

@section('title', 'Dashboard Klinik')

@section('content')

    <div class="mb-4">
        <h4 class="fw-bold mb-1">Dashboard</h4>

        <p class="text-muted mb-0">
            Selamat datang di Sistem Informasi Pelayanan Klinik Umum.
        </p>
    </div>

    <div class="row g-4">

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card dashboard-card h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <p class="text-muted mb-1">Total Pasien</p>
                            <h3 class="mb-0">{{ number_format($statistik['total_pasien'], 0, ',', '.') }}</h3>
                        </div>

                        <div class="rounded-3 d-flex align-items-center justify-content-center"
                            style="width: 44px; height: 44px; background: #EEF2FF; color: #3457D5;">
                            <i class="bi bi-people fs-5"></i>
                        </div>
                    </div>

                    <small class="text-muted">Pasien terdaftar</small>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card dashboard-card h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <p class="text-muted mb-1">Total Dokter</p>
                            <h3 class="mb-0">{{ number_format($statistik['total_dokter'], 0, ',', '.') }}</h3>
                        </div>

                        <div class="rounded-3 d-flex align-items-center justify-content-center"
                            style="width: 44px; height: 44px; background: #EAF8F0; color: #198754;">
                            <i class="bi bi-person-badge fs-5"></i>
                        </div>
                    </div>

                    <small class="text-muted">Akun dokter aktif</small>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card dashboard-card h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <p class="text-muted mb-1">Antrean Hari Ini</p>
                            <h3 class="mb-0">{{ number_format($statistik['antrean_hari_ini'], 0, ',', '.') }}</h3>
                        </div>

                        <div class="rounded-3 d-flex align-items-center justify-content-center"
                            style="width: 44px; height: 44px; background: #FFF5E8; color: #D97706;">
                            <i class="bi bi-hourglass-split fs-5"></i>
                        </div>
                    </div>

                    <small class="text-muted">Pasien menunggu pelayanan</small>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card dashboard-card h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <p class="text-muted mb-1">Kunjungan Selesai</p>
                            <h3 class="mb-0">{{ number_format($statistik['kunjungan_selesai'], 0, ',', '.') }}</h3>
                        </div>

                        <div class="rounded-3 d-flex align-items-center justify-content-center"
                            style="width: 44px; height: 44px; background: #E8F7F4; color: #0F766E;">
                            <i class="bi bi-check2-circle fs-5"></i>
                        </div>
                    </div>

                    <small class="text-muted">Pelayanan selesai hari ini</small>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6">
            <div class="card dashboard-card h-100">
                <div class="card-body p-4">
                    <p class="text-muted mb-1">Jenis Obat Aktif</p>
                    <h3 class="mb-1">{{ number_format($statistik['total_obat'], 0, ',', '.') }}</h3>
                    <small class="text-muted">Obat terdaftar di sistem</small>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6">
            <div class="card dashboard-card h-100">
                <div class="card-body p-4">
                    <p class="text-muted mb-1">Stok Obat Menipis</p>
                    <h3 class="mb-1">{{ number_format($statistik['stok_menipis'], 0, ',', '.') }}</h3>
                    <small class="text-muted">Obat pada atau di bawah stok minimum</small>
                </div>
            </div>
        </div>

    </div>

    <div class="card dashboard-card mt-4">
        <div class="card-header bg-white border-0 px-4 pt-4 pb-2 d-flex justify-content-between align-items-center">
            <div>
                <h5 class="fw-bold mb-1">Kunjungan Terbaru</h5>
                <small class="text-muted">Lima kunjungan terakhir yang tercatat</small>
            </div>

            <a href="{{ route('kunjungan.index') }}" class="btn btn-sm btn-outline-primary">
                Lihat Semua
            </a>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Tanggal</th>
                            <th>Antrean</th>
                            <th>Pasien</th>
                            <th>Dokter</th>
                            <th>Status</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($kunjunganTerbaru as $item)
                            <tr>
                                <td class="ps-4">{{ $item->tanggal_kunjungan->format('d-m-Y') }}</td>
                                <td>
                                    <span class="badge bg-primary-subtle text-primary">
                                        {{ $item->nomor_antrean }}
                                    </span>
                                </td>
                                <td>
                                    <div class="fw-semibold">{{ $item->pasien->nama_pasien }}</div>
                                    <small class="text-muted">{{ $item->pasien->nomor_rekam_medis }}</small>
                                </td>
                                <td>{{ $item->dokter?->pengguna?->nama_pengguna ?? '-' }}</td>
                                <td>
                                    <span class="badge {{ \App\Enums\StatusKunjungan::badgeFor($item->status_kunjungan) }}">
                                        {{ \App\Enums\StatusKunjungan::labelFor($item->status_kunjungan) }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    <a href="{{ route('kunjungan.show', $item->id) }}"
                                        class="btn btn-sm btn-outline-primary">
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">
                                    Belum ada data kunjungan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

@endsection
