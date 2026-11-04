@extends('layouts.app')

@section('title', 'Dashboard Petugas Klinik')

@section('content')

    <div class="mb-4">
        <h4 class="fw-bold">Dashboard Petugas Klinik</h4>
        <p class="text-muted mb-0">
            Selamat datang, {{ auth()->user()->nama_pengguna }}.
            Berikut ringkasan aktivitas pelayanan klinik.
        </p>
    </div>

    <div class="d-flex flex-wrap gap-2 mb-4">
        <a href="{{ route('obat.index') }}" class="btn btn-outline-primary">
            <i class="bi bi-capsule me-1"></i> Data Obat & Stok
        </a>

        <a href="{{ route('farmasi.resep.index') }}" class="btn btn-outline-primary">
            <i class="bi bi-file-medical me-1"></i> Antrean Resep
        </a>

        <a href="{{ route('tagihan.create') }}" class="btn btn-primary">
            <i class="bi bi-receipt me-1"></i> Buat Tagihan
        </a>
    </div>

    <div class="row g-3 mb-4">

        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <p class="text-muted mb-2">Total Jenis Obat</p>
                    <h3 class="fw-bold text-primary mb-1">{{ $statistik['total_obat'] }}</h3>
                    <small class="text-muted">Obat terdaftar</small>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <p class="text-muted mb-2">Stok Menipis</p>
                    <h3 class="fw-bold text-warning mb-1">{{ $statistik['stok_menipis'] }}</h3>
                    <small class="text-muted">Obat perlu diperhatikan</small>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <p class="text-muted mb-2">Tagihan Hari Ini</p>
                    <h3 class="fw-bold text-info mb-1">{{ $statistik['tagihan_hari_ini'] }}</h3>
                    <small class="text-muted">Tagihan pasien</small>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <p class="text-muted mb-2">Pembayaran Hari Ini</p>
                    <h3 class="fw-bold text-success mb-1">
                        Rp {{ number_format($statistik['pembayaran_hari_ini'], 0, ',', '.') }}
                    </h3>
                    <small class="text-muted">Total transaksi pembayaran</small>
                </div>
            </div>
        </div>

    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-header bg-white border-0 px-4 pt-4 pb-2">
            <h5 class="fw-bold mb-1">Obat dengan Stok Menipis</h5>
            <small class="text-muted">Obat aktif yang perlu segera ditambah stoknya</small>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Kode</th>
                            <th>Nama Obat</th>
                            <th>Satuan</th>
                            <th class="text-center">Stok</th>
                            <th class="text-center">Stok Minimum</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($obatMenipis as $item)
                            <tr>
                                <td class="ps-4">{{ $item->kode_obat }}</td>
                                <td>{{ $item->nama_obat }}</td>
                                <td>{{ $item->satuan }}</td>
                                <td class="text-center">
                                    <span class="badge bg-warning text-dark">{{ $item->stok }}</span>
                                </td>
                                <td class="text-center">{{ $item->stok_minimum }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    Tidak ada obat dengan stok menipis.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

@endsection
