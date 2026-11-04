@extends('layouts.app')

@section('title', 'Laporan & Audit')
@section('page-title', 'Laporan Operasional')
@section('page-subtitle', 'Ringkasan kunjungan, pendapatan, stok, dan ekspor data klinik')

@section('content')

    <div class="d-flex flex-column flex-xl-row justify-content-between align-items-xl-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Laporan Klinik</h4>
            <p class="text-muted mb-0">
                Pantau performa layanan pada periode yang dipilih, lalu ekspor ke CSV bila diperlukan.
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('laporan.log') }}" class="btn btn-outline-secondary">
                <i class="bi bi-shield-check me-1"></i> Log Aktivitas
            </a>

            <div class="btn-group">
                <button type="button" class="btn btn-primary dropdown-toggle" data-bs-toggle="dropdown"
                    aria-expanded="false">
                    <i class="bi bi-download me-1"></i> Ekspor CSV
                </button>

                <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                        <a class="dropdown-item"
                            href="{{ route('laporan.export', array_merge($filter, ['jenis' => 'kunjungan'])) }}">
                            <i class="bi bi-calendar3 me-2"></i> Laporan Kunjungan
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item"
                            href="{{ route('laporan.export', array_merge($filter, ['jenis' => 'pendapatan'])) }}">
                            <i class="bi bi-cash-stack me-2"></i> Laporan Pendapatan
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item"
                            href="{{ route('laporan.export', array_merge($filter, ['jenis' => 'obat'])) }}">
                            <i class="bi bi-capsule me-2"></i> Laporan Obat Terlaris
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form action="{{ route('laporan.index') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-12 col-md-4 col-xl-3">
                    <label for="dari" class="form-label small text-muted mb-1">Dari Tanggal</label>
                    <input type="date" name="dari" id="dari" class="form-control"
                        value="{{ $filter['dari'] }}">
                </div>

                <div class="col-12 col-md-4 col-xl-3">
                    <label for="sampai" class="form-label small text-muted mb-1">Sampai Tanggal</label>
                    <input type="date" name="sampai" id="sampai" class="form-control"
                        value="{{ $filter['sampai'] }}">
                </div>

                <div class="col-12 col-md-4 col-xl-3">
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

                <div class="col-12 col-xl-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-funnel me-1"></i> Terapkan
                    </button>

                    <a href="{{ route('laporan.index') }}" class="btn btn-outline-secondary">
                        Reset
                    </a>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-3 mb-4">

        <div class="col-6 col-xl-2">
            <div class="stat-card">
                <span class="stat-icon bg-primary-subtle text-primary">
                    <i class="bi bi-clipboard2-pulse"></i>
                </span>
                <span class="stat-label">Total Kunjungan</span>
                <strong class="stat-value">{{ number_format($laporan['total_kunjungan'], 0, ',', '.') }}</strong>
            </div>
        </div>

        <div class="col-6 col-xl-2">
            <div class="stat-card">
                <span class="stat-icon bg-info-subtle text-info">
                    <i class="bi bi-person-check"></i>
                </span>
                <span class="stat-label">Kunjungan Efektif</span>
                <strong class="stat-value">{{ number_format($laporan['kunjungan_efektif'], 0, ',', '.') }}</strong>
            </div>
        </div>

        <div class="col-6 col-xl-2">
            <div class="stat-card">
                <span class="stat-icon bg-warning-subtle text-warning">
                    <i class="bi bi-receipt"></i>
                </span>
                <span class="stat-label">Total Tagihan</span>
                <strong class="stat-value stat-value-sm">
                    Rp {{ number_format($laporan['total_tagihan'], 0, ',', '.') }}
                </strong>
            </div>
        </div>

        <div class="col-6 col-xl-2">
            <div class="stat-card">
                <span class="stat-icon bg-success-subtle text-success">
                    <i class="bi bi-cash-coin"></i>
                </span>
                <span class="stat-label">Total Dibayar</span>
                <strong class="stat-value stat-value-sm">
                    Rp {{ number_format($laporan['total_dibayar'], 0, ',', '.') }}
                </strong>
            </div>
        </div>

        <div class="col-6 col-xl-2">
            <div class="stat-card">
                <span class="stat-icon bg-danger-subtle text-danger">
                    <i class="bi bi-wallet2"></i>
                </span>
                <span class="stat-label">Sisa Tagihan</span>
                <strong class="stat-value stat-value-sm">
                    Rp {{ number_format($laporan['sisa_tagihan'], 0, ',', '.') }}
                </strong>
            </div>
        </div>

        <div class="col-6 col-xl-2">
            <div class="stat-card">
                <span class="stat-icon bg-secondary-subtle text-secondary">
                    <i class="bi bi-box-seam"></i>
                </span>
                <span class="stat-label">Nilai Stok Obat</span>
                <strong class="stat-value stat-value-sm">
                    Rp {{ number_format($laporan['ringkasan_stok']['nilai_stok'], 0, ',', '.') }}
                </strong>
            </div>
        </div>

    </div>

    <div class="row g-4 mb-4">

        <div class="col-xl-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="fw-bold mb-1">Kunjungan Harian</h6>
                        <small class="text-muted">Distribusi kunjungan berdasarkan status</small>
                    </div>

                    <span class="badge bg-primary-subtle text-primary">
                        {{ $kunjunganHarian->count() }} hari
                    </span>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Tanggal</th>
                                    <th class="text-center">Total</th>
                                    <th>Rincian Status</th>
                                </tr>
                            </thead>

                            <tbody>
                                @forelse ($kunjunganHarian as $baris)
                                    <tr>
                                        <td class="ps-4">
                                            <div class="fw-semibold">
                                                {{ \Illuminate\Support\Carbon::parse($baris['tanggal'])->format('d-m-Y') }}
                                            </div>
                                            <small class="text-muted">
                                                {{ \Illuminate\Support\Carbon::parse($baris['tanggal'])->translatedFormat('l') }}
                                            </small>
                                        </td>

                                        <td class="text-center">
                                            <span class="badge bg-primary-subtle text-primary fs-6">
                                                {{ $baris['total'] }}
                                            </span>
                                        </td>

                                        <td>
                                            <div class="d-flex flex-wrap gap-1">
                                                @foreach ($baris['status'] as $status => $total)
                                                    <span
                                                        class="badge {{ \App\Enums\StatusKunjungan::badgeFor($status) }}">
                                                        {{ \App\Enums\StatusKunjungan::labelFor($status) }}:
                                                        {{ $total }}
                                                    </span>
                                                @endforeach
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center text-muted py-4">
                                            Belum ada kunjungan pada periode ini.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-1">Kunjungan per Dokter</h6>
                    <small class="text-muted">Beban pelayanan tiap dokter</small>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Dokter</th>
                                    <th class="text-center">Kunjungan</th>
                                </tr>
                            </thead>

                            <tbody>
                                @forelse ($perDokter as $baris)
                                    <tr>
                                        <td class="ps-4">
                                            <div class="fw-semibold">{{ $baris->nama_dokter }}</div>
                                            <small class="text-muted">{{ $baris->spesialisasi ?? 'Dokter Umum' }}</small>
                                        </td>

                                        <td class="text-center">
                                            <span class="badge bg-info-subtle text-info fs-6">
                                                {{ $baris->total }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="2" class="text-center text-muted py-4">
                                            Belum ada data dokter pada periode ini.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <div class="row g-4 mb-4">

        <div class="col-xl-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="fw-bold mb-1">Pendapatan Harian</h6>
                        <small class="text-muted">Pembayaran yang diterima klinik</small>
                    </div>

                    <span class="badge bg-success-subtle text-success">
                        Rp {{ number_format($pendapatanHarian->sum('total'), 0, ',', '.') }}
                    </span>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Tanggal</th>
                                    <th class="text-center">Transaksi</th>
                                    <th class="text-end pe-4">Total</th>
                                </tr>
                            </thead>

                            <tbody>
                                @forelse ($pendapatanHarian as $baris)
                                    <tr>
                                        <td class="ps-4">
                                            {{ \Illuminate\Support\Carbon::parse($baris->tanggal)->format('d-m-Y') }}
                                        </td>
                                        <td class="text-center">{{ $baris->jumlah_transaksi }}</td>
                                        <td class="text-end pe-4 fw-semibold">
                                            Rp {{ number_format((float) $baris->total, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center text-muted py-4">
                                            Belum ada pembayaran pada periode ini.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-1">Pendapatan per Metode</h6>
                    <small class="text-muted">Komposisi metode pembayaran</small>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Metode</th>
                                    <th class="text-center">Transaksi</th>
                                    <th class="text-end pe-4">Total</th>
                                </tr>
                            </thead>

                            <tbody>
                                @forelse ($perMetode as $baris)
                                    <tr>
                                        <td class="ps-4 text-capitalize fw-semibold">
                                            {{ $baris->metode_pembayaran }}
                                        </td>
                                        <td class="text-center">{{ $baris->jumlah_transaksi }}</td>
                                        <td class="text-end pe-4">
                                            Rp {{ number_format((float) $baris->total, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center text-muted py-4">
                                            Belum ada metode pembayaran tercatat.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <div class="row g-4">

        <div class="col-xl-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-1">Obat Terlaris</h6>
                    <small class="text-muted">Berdasarkan jumlah obat yang diserahkan</small>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Nama Obat</th>
                                    <th class="text-center">Keluar</th>
                                    <th class="text-end pe-4">Nilai</th>
                                </tr>
                            </thead>

                            <tbody>
                                @forelse ($obatTerlaris as $baris)
                                    <tr>
                                        <td class="ps-4">
                                            <div class="fw-semibold">{{ $baris->nama_obat }}</div>
                                            <small class="text-muted">{{ $baris->satuan }}</small>
                                        </td>
                                        <td class="text-center">{{ $baris->total_jumlah }}</td>
                                        <td class="text-end pe-4">
                                            Rp {{ number_format((float) $baris->total_nilai, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center text-muted py-4">
                                            Belum ada obat diserahkan pada periode ini.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="fw-bold mb-1">Stok Menipis</h6>
                        <small class="text-muted">Obat aktif yang perlu ditambah</small>
                    </div>

                    <span class="badge bg-warning text-dark">
                        {{ $laporan['ringkasan_stok']['menipis'] }} item
                    </span>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Obat</th>
                                    <th class="text-center">Stok</th>
                                    <th class="text-center pe-4">Minimum</th>
                                </tr>
                            </thead>

                            <tbody>
                                @forelse ($obatMenipis as $obat)
                                    <tr>
                                        <td class="ps-4">
                                            <div class="fw-semibold">{{ $obat->nama_obat }}</div>
                                            <small class="text-muted">{{ $obat->kode_obat }}</small>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-danger">{{ $obat->stok }}</span>
                                        </td>
                                        <td class="text-center pe-4">{{ $obat->stok_minimum }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center text-muted py-4">
                                            Semua stok obat berada di atas batas minimum.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div>

@endsection
