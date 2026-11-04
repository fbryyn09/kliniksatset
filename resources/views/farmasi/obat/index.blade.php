@extends('layouts.app')

@section('title', 'Data Obat & Stok')
@section('page-title', 'Data Obat & Stok')
@section('page-subtitle', 'Kelola persediaan obat dan mutasi stok klinik')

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
                <h4 class="fw-bold mb-1">Data Obat & Stok</h4>
                <p class="text-muted mb-0">Daftar persediaan obat beserta status ketersediaannya.</p>
            </div>

            <div class="mt-3 mt-md-0">
                <a href="{{ route('obat.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-circle me-1"></i>
                    Tambah Obat
                </a>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <p class="text-muted mb-2">Total Obat</p>
                        <h3 class="fw-bold text-primary mb-0">{{ $ringkasan['total'] }}</h3>
                    </div>
                </div>
            </div>

            <div class="col-6 col-lg-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <p class="text-muted mb-2">Obat Aktif</p>
                        <h3 class="fw-bold text-success mb-0">{{ $ringkasan['aktif'] }}</h3>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <p class="text-muted mb-2">Stok Menipis</p>
                        <h3 class="fw-bold text-warning mb-0">{{ $ringkasan['menipis'] }}</h3>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <form action="{{ route('obat.index') }}" method="GET" class="row g-2 align-items-end">
                    <div class="col-12 col-lg-4">
                        <label for="q" class="form-label small text-muted mb-1">Cari Obat</label>
                        <input type="text" name="q" id="q" class="form-control"
                            value="{{ $filter['q'] ?? '' }}" placeholder="Nama atau kode obat">
                    </div>

                    <div class="col-6 col-lg-3">
                        <label for="status" class="form-label small text-muted mb-1">Status</label>
                        <select name="status" id="status" class="form-select">
                            <option value="">Semua status</option>
                            <option value="aktif" @selected(($filter['status'] ?? null) === 'aktif')>Aktif</option>
                            <option value="nonaktif" @selected(($filter['status'] ?? null) === 'nonaktif')>Nonaktif</option>
                        </select>
                    </div>

                    <div class="col-6 col-lg-2">
                        <div class="form-check mt-4">
                            <input type="checkbox" name="menipis" id="menipis" value="1" class="form-check-input"
                                @checked((bool) ($filter['menipis'] ?? false))>
                            <label for="menipis" class="form-check-label">Stok menipis</label>
                        </div>
                    </div>

                    <div class="col-12 col-lg-3 d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-funnel me-1"></i> Filter
                        </button>

                        <a href="{{ route('obat.index') }}" class="btn btn-outline-secondary">Reset</a>
                    </div>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0">Daftar Obat</h6>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Kode</th>
                                <th>Nama Obat</th>
                                <th>Kategori</th>
                                <th>Satuan</th>
                                <th class="text-center">Stok</th>
                                <th class="text-end">Harga Jual</th>
                                <th class="text-center">Status</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse ($obat as $item)
                                <tr>
                                    <td class="ps-3">{{ $item->kode_obat }}</td>
                                    <td class="fw-semibold">{{ $item->nama_obat }}</td>
                                    <td>{{ $item->kategori ?: '-' }}</td>
                                    <td>{{ $item->satuan }}</td>
                                    <td class="text-center">
                                        <span class="badge {{ $item->stok <= $item->stok_minimum ? 'bg-warning text-dark' : 'bg-primary-subtle text-primary' }}">
                                            {{ $item->stok }}
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        Rp {{ number_format((float) $item->harga_jual, 0, ',', '.') }}
                                    </td>
                                    <td class="text-center">
                                        <span class="badge {{ $item->status_aktif ? 'bg-success' : 'bg-secondary' }}">
                                            {{ $item->status_aktif ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-flex flex-wrap gap-1 justify-content-center">
                                            <a href="{{ route('obat.show', $item->id) }}"
                                                class="btn btn-sm btn-info text-white">
                                                <i class="bi bi-eye me-1"></i> Detail
                                            </a>

                                            <a href="{{ route('obat.edit', $item->id) }}"
                                                class="btn btn-sm btn-outline-primary">
                                                <i class="bi bi-pencil"></i>
                                            </a>

                                            <form action="{{ route('obat.status', $item->id) }}" method="POST">
                                                @csrf
                                                @method('PATCH')

                                                <button type="submit" class="btn btn-sm btn-outline-secondary"
                                                    title="{{ $item->status_aktif ? 'Nonaktifkan obat' : 'Aktifkan obat' }}">
                                                    <i class="bi {{ $item->status_aktif ? 'bi-toggle-on' : 'bi-toggle-off' }}"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center py-5">
                                        <i class="bi bi-capsule fs-1 text-muted"></i>
                                        <p class="text-muted mt-2 mb-0">Belum ada data obat yang cocok.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if ($obat->hasPages())
                <div class="card-footer bg-white">
                    {{ $obat->links() }}
                </div>
            @endif
        </div>

    </div>
@endsection
