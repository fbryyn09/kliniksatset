@extends('layouts.app')

@section('title', 'Log Aktivitas')
@section('page-title', 'Log Aktivitas')
@section('page-subtitle', 'Jejak audit tindakan penting di dalam sistem klinik')

@section('content')

    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Jejak Audit Sistem</h4>
            <p class="text-muted mb-0">
                Setiap aktivitas penting pengguna dicatat untuk kebutuhan keamanan dan penelusuran.
            </p>
        </div>

        <a href="{{ route('laporan.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Laporan
        </a>
    </div>

    <div class="row g-3 mb-4">

        <div class="col-6 col-xl-3">
            <div class="stat-card">
                <span class="stat-icon bg-primary-subtle text-primary">
                    <i class="bi bi-journal-text"></i>
                </span>
                <span class="stat-label">Total Log</span>
                <strong class="stat-value">{{ number_format($ringkasan['total'], 0, ',', '.') }}</strong>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="stat-card">
                <span class="stat-icon bg-info-subtle text-info">
                    <i class="bi bi-calendar-check"></i>
                </span>
                <span class="stat-label">Aktivitas Hari Ini</span>
                <strong class="stat-value">{{ number_format($ringkasan['hari_ini'], 0, ',', '.') }}</strong>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="stat-card">
                <span class="stat-icon bg-success-subtle text-success">
                    <i class="bi bi-check2-circle"></i>
                </span>
                <span class="stat-label">Berhasil</span>
                <strong class="stat-value">{{ number_format($ringkasan['berhasil'], 0, ',', '.') }}</strong>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="stat-card">
                <span class="stat-icon bg-danger-subtle text-danger">
                    <i class="bi bi-exclamation-octagon"></i>
                </span>
                <span class="stat-label">Gagal</span>
                <strong class="stat-value">{{ number_format($ringkasan['gagal'], 0, ',', '.') }}</strong>
            </div>
        </div>

    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form action="{{ route('laporan.log') }}" method="GET" class="row g-2 align-items-end">
                <div class="col-12 col-lg-3">
                    <label for="q" class="form-label small text-muted mb-1">Pencarian</label>
                    <input type="text" name="q" id="q" class="form-control"
                        value="{{ $filter['q'] ?? '' }}" placeholder="Pengguna, aktivitas, deskripsi">
                </div>

                <div class="col-6 col-lg-2">
                    <label for="aktivitas" class="form-label small text-muted mb-1">Aktivitas</label>
                    <select name="aktivitas" id="aktivitas" class="form-select">
                        <option value="">Semua</option>

                        @foreach ($aktivitasOptions as $aktivitas)
                            <option value="{{ $aktivitas }}" @selected(($filter['aktivitas'] ?? null) === $aktivitas)>
                                {{ ucfirst(str_replace('_', ' ', $aktivitas)) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-lg-2">
                    <label for="status" class="form-label small text-muted mb-1">Status</label>
                    <select name="status" id="status" class="form-select">
                        <option value="">Semua</option>

                        @foreach ($statusOptions as $value => $label)
                            <option value="{{ $value }}" @selected(($filter['status'] ?? null) === $value)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-lg-2">
                    <label for="dari" class="form-label small text-muted mb-1">Dari</label>
                    <input type="date" name="dari" id="dari" class="form-control"
                        value="{{ $filter['dari'] ?? '' }}">
                </div>

                <div class="col-6 col-lg-2">
                    <label for="sampai" class="form-label small text-muted mb-1">Sampai</label>
                    <input type="date" name="sampai" id="sampai" class="form-control"
                        value="{{ $filter['sampai'] ?? '' }}">
                </div>

                <div class="col-12 col-lg-1 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-funnel"></i>
                    </button>

                    <a href="{{ route('laporan.log') }}" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <div>
                <h6 class="fw-bold mb-1">Riwayat Aktivitas</h6>
                <small class="text-muted">Urut dari aktivitas terbaru</small>
            </div>

            <span class="badge bg-primary-subtle text-primary">
                {{ $log->total() }} catatan
            </span>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Waktu</th>
                            <th>Pengguna</th>
                            <th>Aktivitas</th>
                            <th>Deskripsi</th>
                            <th>IP</th>
                            <th class="text-center pe-4">Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($log as $item)
                            <tr>
                                <td class="ps-4 text-nowrap">
                                    <div class="fw-semibold">{{ $item->created_at?->format('d-m-Y') }}</div>
                                    <small class="text-muted">{{ $item->created_at?->format('H:i:s') }}</small>
                                </td>

                                <td>
                                    @if ($item->pengguna)
                                        <div class="fw-semibold">{{ $item->pengguna->nama_pengguna }}</div>
                                        <small class="text-muted">{{ $item->pengguna->email }}</small>
                                    @else
                                        <span class="text-muted">Pengunjung</span>
                                    @endif
                                </td>

                                <td>
                                    <span class="badge bg-light text-dark border">
                                        {{ ucfirst(str_replace('_', ' ', $item->aktivitas)) }}
                                    </span>
                                </td>

                                <td>
                                    <div class="text-muted log-description">
                                        {{ $item->deskripsi ?? '-' }}
                                    </div>
                                </td>

                                <td class="text-nowrap">
                                    <small class="text-muted font-monospace">{{ $item->alamat_ip ?? '-' }}</small>
                                </td>

                                <td class="text-center pe-4">
                                    <span
                                        class="badge {{ $item->status === 'gagal' ? 'bg-danger' : 'bg-success' }}">
                                        {{ ucfirst($item->status) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5">
                                    <i class="bi bi-shield-slash fs-1 text-muted"></i>

                                    <p class="text-muted mt-2 mb-0">
                                        Belum ada aktivitas yang cocok dengan filter.
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if ($log->hasPages())
            <div class="card-footer bg-white">
                {{ $log->links() }}
            </div>
        @endif
    </div>

@endsection
