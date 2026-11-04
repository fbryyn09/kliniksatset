@extends('layouts.app')

@section('title', 'Verifikasi Pendaftaran Online')
@section('page-title', 'Verifikasi Pendaftaran Online')
@section('page-subtitle', 'Kelola permohonan pendaftaran pasien dari halaman publik')

@section('content')

    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Antrean Pendaftaran Online</h4>
            <p class="text-muted mb-0">
                Terima atau tolak permohonan, lalu konversi menjadi kunjungan saat pasien hadir.
            </p>
        </div>

        <a href="{{ route('pendaftaran-online.create') }}" target="_blank" class="btn btn-outline-primary">
            <i class="bi bi-box-arrow-up-right me-1"></i> Buka Formulir Publik
        </a>
    </div>

    <div class="row g-3 mb-4">

        <div class="col-6 col-xl-3">
            <div class="stat-card">
                <span class="stat-icon bg-warning-subtle text-warning">
                    <i class="bi bi-hourglass-split"></i>
                </span>
                <span class="stat-label">Menunggu Verifikasi</span>
                <strong class="stat-value">{{ $ringkasan['menunggu_verifikasi'] }}</strong>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="stat-card">
                <span class="stat-icon bg-info-subtle text-info">
                    <i class="bi bi-check2-square"></i>
                </span>
                <span class="stat-label">Diterima</span>
                <strong class="stat-value">{{ $ringkasan['diterima'] }}</strong>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="stat-card">
                <span class="stat-icon bg-success-subtle text-success">
                    <i class="bi bi-person-check"></i>
                </span>
                <span class="stat-label">Hadir</span>
                <strong class="stat-value">{{ $ringkasan['hadir'] }}</strong>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="stat-card">
                <span class="stat-icon bg-danger-subtle text-danger">
                    <i class="bi bi-x-octagon"></i>
                </span>
                <span class="stat-label">Ditolak</span>
                <strong class="stat-value">{{ $ringkasan['ditolak'] }}</strong>
            </div>
        </div>

    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form action="{{ route('petugas.pendaftaran-online.index') }}" method="GET"
                class="row g-2 align-items-end">
                <div class="col-12 col-lg-3">
                    <label for="q" class="form-label small text-muted mb-1">Cari Pasien</label>
                    <input type="text" name="q" id="q" class="form-control"
                        value="{{ $filter['q'] ?? '' }}" placeholder="Nama, NIK, atau telepon">
                </div>

                <div class="col-6 col-lg-2">
                    <label for="status" class="form-label small text-muted mb-1">Status</label>
                    <select name="status" id="status" class="form-select">
                        <option value="">Semua status</option>

                        @foreach ($statusOptions as $value => $label)
                            <option value="{{ $value }}" @selected(($filter['status'] ?? null) === $value)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-lg-2">
                    <label for="tanggal" class="form-label small text-muted mb-1">Tanggal Kunjungan</label>
                    <input type="date" name="tanggal" id="tanggal" class="form-control"
                        value="{{ $filter['tanggal'] ?? '' }}">
                </div>

                <div class="col-6 col-lg-2">
                    <label for="dokter_id" class="form-label small text-muted mb-1">Dokter</label>
                    <select name="dokter_id" id="dokter_id" class="form-select">
                        <option value="">Semua dokter</option>

                        @foreach ($dokter as $item)
                            <option value="{{ $item->id }}" @selected(($filter['dokter_id'] ?? null) == $item->id)>
                                {{ $item->pengguna?->nama_pengguna ?? 'Dokter #'.$item->id }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-lg-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-funnel me-1"></i> Filter
                    </button>

                    <a href="{{ route('petugas.pendaftaran-online.index') }}" class="btn btn-outline-secondary">
                        Reset
                    </a>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
            <div>
                <h6 class="fw-bold mb-1">Daftar Pendaftaran Online</h6>
                <small class="text-muted">Data terbaru muncul lebih dahulu</small>
            </div>

            <span class="badge bg-primary-subtle text-primary px-3 py-2">
                Total: {{ $pendaftaran->total() }} pendaftaran
            </span>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Dikirim</th>
                            <th>Pasien</th>
                            <th>Kontak</th>
                            <th>Dokter</th>
                            <th>Tanggal Kunjungan</th>
                            <th>Status</th>
                            <th class="text-center pe-4">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($pendaftaran as $item)
                            <tr>
                                <td class="ps-4 text-nowrap">
                                    <div class="fw-semibold">{{ $item->created_at?->format('d-m-Y') }}</div>
                                    <small class="text-muted">{{ $item->created_at?->format('H:i') }}</small>
                                </td>

                                <td>
                                    <div class="fw-semibold">{{ $item->nama_pasien }}</div>
                                    <small class="text-muted">{{ $item->nik }}</small>
                                </td>

                                <td>
                                    <div>{{ $item->nomor_telepon }}</div>
                                    <small class="text-muted">
                                        {{ $item->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}
                                    </small>
                                </td>

                                <td>
                                    {{ $item->dokter?->pengguna?->nama_pengguna ?? '-' }}
                                </td>

                                <td class="text-nowrap">
                                    {{ $item->tanggal_kunjungan?->format('d-m-Y') }}
                                </td>

                                <td>
                                    <span
                                        class="badge {{ \App\Enums\StatusPendaftaranOnline::badgeFor($item->status_pendaftaran) }}">
                                        {{ \App\Enums\StatusPendaftaranOnline::labelFor($item->status_pendaftaran) }}
                                    </span>
                                </td>

                                <td class="text-center pe-4">
                                    <a href="{{ route('petugas.pendaftaran-online.show', $item->id) }}"
                                        class="btn btn-sm btn-info text-white">
                                        <i class="bi bi-eye me-1"></i> Detail
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5">
                                    <i class="bi bi-inbox fs-1 text-muted"></i>

                                    <p class="text-muted mt-2 mb-0">
                                        Belum ada pendaftaran online yang cocok dengan filter.
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if ($pendaftaran->hasPages())
            <div class="card-footer bg-white">
                {{ $pendaftaran->links() }}
            </div>
        @endif
    </div>

@endsection
