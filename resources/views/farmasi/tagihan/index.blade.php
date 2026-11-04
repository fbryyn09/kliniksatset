@extends('layouts.app')

@section('title', 'Tagihan Pasien')
@section('page-title', 'Tagihan Pasien')
@section('page-subtitle', 'Kelola tagihan dan pembayaran pasien')

@section('content')
    <div class="container-fluid py-4">

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle me-2"></i>
                {{ session('success') }}

                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-circle me-2"></i>
                {{ session('error') }}

                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
            <div>
                <h4 class="fw-bold mb-1">Tagihan Pasien</h4>
                <p class="text-muted mb-0">Daftar tagihan kunjungan beserta status pembayarannya.</p>
            </div>

            <div class="mt-3 mt-md-0">
                <a href="{{ route('tagihan.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-circle me-1"></i>
                    Buat Tagihan
                </a>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-12 col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <p class="text-muted mb-2">Total Nilai Tagihan</p>
                        <h3 class="fw-bold text-primary mb-0">
                            Rp {{ number_format((float) $ringkasan['total_tagihan'], 0, ',', '.') }}
                        </h3>
                    </div>
                </div>
            </div>

            <div class="col-4 col-lg-2">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <p class="text-muted mb-2">Belum Bayar</p>
                        <h3 class="fw-bold text-danger mb-0">{{ $ringkasan['belum_bayar'] }}</h3>
                    </div>
                </div>
            </div>

            <div class="col-4 col-lg-2">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <p class="text-muted mb-2">Sebagian</p>
                        <h3 class="fw-bold text-warning mb-0">{{ $ringkasan['sebagian'] }}</h3>
                    </div>
                </div>
            </div>

            <div class="col-4 col-lg-2">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <p class="text-muted mb-2">Lunas</p>
                        <h3 class="fw-bold text-success mb-0">{{ $ringkasan['lunas'] }}</h3>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <form action="{{ route('tagihan.index') }}" method="GET" class="row g-2 align-items-end">
                    <div class="col-12 col-lg-5">
                        <label for="q" class="form-label small text-muted mb-1">Cari Tagihan / Pasien</label>
                        <input type="text" name="q" id="q" class="form-control"
                            value="{{ $filter['q'] ?? '' }}" placeholder="Nomor tagihan, nama, NIK, atau nomor RM">
                    </div>

                    <div class="col-6 col-lg-3">
                        <label for="status" class="form-label small text-muted mb-1">Status Tagihan</label>
                        <select name="status" id="status" class="form-select">
                            <option value="">Semua status</option>

                            @foreach ($statusOptions as $value => $label)
                                <option value="{{ $value }}" @selected(($filter['status'] ?? null) === $value)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-6 col-lg-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-funnel me-1"></i> Filter
                        </button>

                        <a href="{{ route('tagihan.index') }}" class="btn btn-outline-secondary">Reset</a>
                    </div>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0">Daftar Tagihan</h6>

                <span class="badge bg-primary-subtle text-primary px-3 py-2">
                    Total: {{ $tagihan->total() }} tagihan
                </span>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Nomor Tagihan</th>
                                <th>Pasien</th>
                                <th>Tanggal</th>
                                <th class="text-end">Total Tagihan</th>
                                <th class="text-end">Dibayar</th>
                                <th class="text-end">Sisa</th>
                                <th class="text-center">Status</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse ($tagihan as $item)
                                <tr>
                                    <td class="ps-3">
                                        <span class="fw-semibold">{{ $item->nomor_tagihan }}</span>
                                    </td>
                                    <td>
                                        <div class="fw-semibold">{{ $item->kunjungan->pasien->nama_pasien }}</div>
                                        <small class="text-muted">{{ $item->kunjungan->pasien->nomor_rekam_medis }}</small>
                                    </td>
                                    <td>{{ $item->created_at->format('d-m-Y') }}</td>
                                    <td class="text-end">
                                        Rp {{ number_format((float) $item->total_tagihan, 0, ',', '.') }}
                                    </td>
                                    <td class="text-end text-success">
                                        Rp {{ number_format($item->totalDibayar(), 0, ',', '.') }}
                                    </td>
                                    <td class="text-end fw-semibold">
                                        Rp {{ number_format($item->sisaTagihan(), 0, ',', '.') }}
                                    </td>
                                    <td class="text-center">
                                        <span class="badge {{ \App\Enums\StatusTagihan::badgeFor($item->status_tagihan) }}">
                                            {{ \App\Enums\StatusTagihan::labelFor($item->status_tagihan) }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <a href="{{ route('tagihan.show', $item->id) }}"
                                            class="btn btn-sm btn-info text-white">
                                            <i class="bi bi-eye me-1"></i> Detail
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center py-5">
                                        <i class="bi bi-receipt fs-1 text-muted"></i>
                                        <p class="text-muted mt-2 mb-0">Belum ada data tagihan yang cocok.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if ($tagihan->hasPages())
                <div class="card-footer bg-white">
                    {{ $tagihan->links() }}
                </div>
            @endif
        </div>

    </div>
@endsection
