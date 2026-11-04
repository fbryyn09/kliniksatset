@extends('layouts.app')

@section('title', 'Detail Resep')
@section('page-title', 'Detail Resep')
@section('page-subtitle', 'Proses dispensing obat untuk pasien')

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

        @if ($errors->any())
            <div class="alert alert-danger">
                <strong>Periksa kembali data yang dimasukkan:</strong>
                <ul class="mb-0 mt-2">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
                <h4 class="fw-bold mb-1">Resep #{{ $resep->id }}</h4>
                <p class="text-muted mb-0">Tanggal resep: {{ $resep->tanggal_resep->format('d-m-Y') }}</p>
            </div>

            <a href="{{ route('farmasi.resep.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Antrean
            </a>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white py-3">
                        <h6 class="fw-bold mb-0">Informasi Pasien</h6>
                    </div>

                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <small class="text-muted">Nama Pasien</small>
                                <div class="fw-semibold">{{ $resep->kunjungan->pasien->nama_pasien }}</div>
                            </div>

                            <div class="col-md-6">
                                <small class="text-muted">Nomor Rekam Medis</small>
                                <div class="fw-semibold">{{ $resep->kunjungan->pasien->nomor_rekam_medis }}</div>
                            </div>

                            <div class="col-md-6">
                                <small class="text-muted">Nomor Antrean</small>
                                <div>{{ $resep->kunjungan->nomor_antrean }}</div>
                            </div>

                            <div class="col-md-6">
                                <small class="text-muted">Dokter Penulis Resep</small>
                                <div>{{ $resep->dokter?->pengguna?->nama_pengguna ?? '-' }}</div>
                            </div>

                            <div class="col-12">
                                <small class="text-muted">Catatan Resep</small>
                                <div class="p-3 bg-light rounded mt-1">
                                    {{ $resep->catatan_resep ?: 'Tidak ada catatan resep.' }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold mb-0">Status Resep</h6>

                        <span class="badge {{ \App\Enums\StatusResep::badgeFor($resep->status_resep) }}">
                            {{ \App\Enums\StatusResep::labelFor($resep->status_resep) }}
                        </span>
                    </div>

                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Jumlah Item</span>
                            <span class="fw-semibold">{{ $resep->detailResep->count() }} obat</span>
                        </div>

                        <div class="d-flex justify-content-between mb-3">
                            <span class="text-muted">Total Biaya Obat</span>
                            <span class="fw-bold">
                                Rp {{ number_format($resep->totalBiaya(), 0, ',', '.') }}
                            </span>
                        </div>

                        <hr>

                        <div class="d-grid gap-2">
                            <a href="{{ route('tagihan.create', ['kunjungan_id' => $resep->kunjungan_id]) }}"
                                class="btn btn-outline-primary">
                                <i class="bi bi-receipt me-1"></i> Buat Tagihan Kunjungan
                            </a>

                            @if ($resep->status_resep === \App\Enums\StatusResep::Menunggu->value)
                                <form action="{{ route('farmasi.resep.siapkan', $resep->id) }}" method="POST">
                                    @csrf
                                    @method('PATCH')

                                    <button type="submit" class="btn btn-info text-white w-100">
                                        <i class="bi bi-box-seam me-1"></i> Siapkan Obat
                                    </button>
                                </form>
                            @endif

                            @if ($resep->status_resep === \App\Enums\StatusResep::Disiapkan->value)
                                <form action="{{ route('farmasi.resep.serahkan', $resep->id) }}" method="POST"
                                    onsubmit="return confirm('Serahkan obat ini? Stok akan otomatis berkurang.')">
                                    @csrf
                                    @method('PATCH')

                                    <button type="submit" class="btn btn-success w-100">
                                        <i class="bi bi-check2-circle me-1"></i> Serahkan Obat
                                    </button>
                                </form>
                            @endif

                            @if (in_array($resep->status_resep, [
                                \App\Enums\StatusResep::Menunggu->value,
                                \App\Enums\StatusResep::Disiapkan->value,
                            ], true))
                                <form action="{{ route('farmasi.resep.batalkan', $resep->id) }}" method="POST"
                                    onsubmit="return confirm('Batalkan resep ini?')">
                                    @csrf
                                    @method('PATCH')

                                    <button type="submit" class="btn btn-outline-danger w-100">
                                        <i class="bi bi-x-circle me-1"></i> Batalkan Resep
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0">Daftar Obat dalam Resep</h6>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Obat</th>
                                <th class="text-center">Stok Tersedia</th>
                                <th class="text-center">Jumlah</th>
                                <th>Dosis</th>
                                <th>Aturan Pakai</th>
                                <th>Catatan</th>
                                <th class="text-end">Harga Satuan</th>
                                <th class="text-end pe-3">Subtotal</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse ($resep->detailResep as $detail)
                                <tr>
                                    <td class="ps-3">
                                        <div class="fw-semibold">{{ $detail->obat?->nama_obat ?? '-' }}</div>
                                        <small class="text-muted">
                                            {{ $detail->obat?->kode_obat }} &middot; {{ $detail->obat?->satuan }}
                                        </small>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge {{ ($detail->obat?->stok ?? 0) < $detail->jumlah ? 'bg-danger' : 'bg-success' }}">
                                            {{ $detail->obat?->stok ?? 0 }}
                                        </span>
                                    </td>
                                    <td class="text-center">{{ $detail->jumlah }}</td>
                                    <td>{{ $detail->dosis }}</td>
                                    <td>{{ $detail->aturan_pakai }}</td>
                                    <td>{{ $detail->catatan ?: '-' }}</td>
                                    <td class="text-end">
                                        Rp {{ number_format((float) $detail->harga_satuan, 0, ',', '.') }}
                                    </td>
                                    <td class="text-end pe-3">
                                        Rp {{ number_format($detail->jumlah * (float) $detail->harga_satuan, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">
                                        Resep belum memiliki item obat.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>

                        @if ($resep->detailResep->isNotEmpty())
                            <tfoot>
                                <tr>
                                    <th colspan="7" class="text-end">Total Biaya Obat</th>
                                    <th class="text-end pe-3">
                                        Rp {{ number_format($resep->totalBiaya(), 0, ',', '.') }}
                                    </th>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>

    </div>
@endsection
