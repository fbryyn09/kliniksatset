@extends('layouts.app')

@section('title', 'Antrean Resep')
@section('page-title', 'Antrean Resep')
@section('page-subtitle', 'Proses resep dokter dan dispensing obat')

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
                <h4 class="fw-bold mb-1">Antrean Resep</h4>
                <p class="text-muted mb-0">Resep yang masuk dari dokter untuk diproses farmasi.</p>
            </div>

            <span class="badge bg-primary px-3 py-2 fs-6 mt-3 mt-md-0">
                <i class="bi bi-calendar3 me-1"></i>
                {{ now()->translatedFormat('d F Y') }}
            </span>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-12 col-md-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <p class="text-muted mb-2">Menunggu Diproses</p>
                        <h3 class="fw-bold text-warning mb-0">{{ $ringkasan['menunggu'] }}</h3>
                    </div>
                </div>
            </div>

            <div class="col-12 col-md-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <p class="text-muted mb-2">Sedang Disiapkan</p>
                        <h3 class="fw-bold text-info mb-0">{{ $ringkasan['disiapkan'] }}</h3>
                    </div>
                </div>
            </div>

            <div class="col-12 col-md-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <p class="text-muted mb-2">Sudah Diserahkan</p>
                        <h3 class="fw-bold text-success mb-0">{{ $ringkasan['diserahkan'] }}</h3>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <form action="{{ route('farmasi.resep.index') }}" method="GET" class="row g-2 align-items-end">
                    <div class="col-12 col-lg-5">
                        <label for="q" class="form-label small text-muted mb-1">Cari Pasien</label>
                        <input type="text" name="q" id="q" class="form-control"
                            value="{{ $filter['q'] ?? '' }}" placeholder="Nama, NIK, atau nomor RM">
                    </div>

                    <div class="col-6 col-lg-3">
                        <label for="status" class="form-label small text-muted mb-1">Status Resep</label>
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

                        <a href="{{ route('farmasi.resep.index') }}" class="btn btn-outline-secondary">Reset</a>
                    </div>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0">Daftar Resep</h6>

                <span class="badge bg-primary-subtle text-primary px-3 py-2">
                    Total: {{ $resep->total() }} resep
                </span>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Tanggal</th>
                                <th>Pasien</th>
                                <th>Dokter</th>
                                <th class="text-center">Jumlah Item</th>
                                <th class="text-end">Total Biaya</th>
                                <th class="text-center">Status</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse ($resep as $item)
                                <tr>
                                    <td class="ps-3">{{ $item->tanggal_resep->format('d-m-Y') }}</td>
                                    <td>
                                        <div class="fw-semibold">{{ $item->kunjungan->pasien->nama_pasien }}</div>
                                        <small class="text-muted">{{ $item->kunjungan->pasien->nomor_rekam_medis }}</small>
                                    </td>
                                    <td>{{ $item->dokter?->pengguna?->nama_pengguna ?? '-' }}</td>
                                    <td class="text-center">{{ $item->detailResep->count() }}</td>
                                    <td class="text-end">
                                        Rp {{ number_format($item->totalBiaya(), 0, ',', '.') }}
                                    </td>
                                    <td class="text-center">
                                        <span class="badge {{ \App\Enums\StatusResep::badgeFor($item->status_resep) }}">
                                            {{ \App\Enums\StatusResep::labelFor($item->status_resep) }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <a href="{{ route('farmasi.resep.show', $item->id) }}"
                                            class="btn btn-sm btn-info text-white">
                                            <i class="bi bi-eye me-1"></i> Detail
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-5">
                                        <i class="bi bi-file-medical fs-1 text-muted"></i>
                                        <p class="text-muted mt-2 mb-0">Belum ada resep yang masuk.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if ($resep->hasPages())
                <div class="card-footer bg-white">
                    {{ $resep->links() }}
                </div>
            @endif
        </div>

    </div>
@endsection
