@extends('layouts.app')

@section('title', 'Detail Tagihan')
@section('page-title', 'Detail Tagihan')
@section('page-subtitle', 'Rincian tagihan dan riwayat pembayaran')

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
                <h4 class="fw-bold mb-1">Tagihan {{ $tagihan->nomor_tagihan }}</h4>
                <p class="text-muted mb-0">
                    Dibuat pada {{ $tagihan->created_at->format('d-m-Y H:i') }}
                </p>
            </div>

            <a href="{{ route('tagihan.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
        </div>

        <div class="row g-4">

            <div class="col-lg-7">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold mb-0">Rincian Tagihan</h6>

                        <span class="badge {{ \App\Enums\StatusTagihan::badgeFor($tagihan->status_tagihan) }}">
                            {{ \App\Enums\StatusTagihan::labelFor($tagihan->status_tagihan) }}
                        </span>
                    </div>

                    <div class="card-body p-0">
                        <table class="table table-borderless mb-0">
                            <tbody>
                                <tr>
                                    <th class="ps-4" width="55%">Biaya Pemeriksaan</th>
                                    <td class="text-end pe-4">
                                        Rp {{ number_format((float) $tagihan->biaya_pemeriksaan, 0, ',', '.') }}
                                    </td>
                                </tr>
                                <tr>
                                    <th class="ps-4">Biaya Obat</th>
                                    <td class="text-end pe-4">
                                        Rp {{ number_format((float) $tagihan->biaya_obat, 0, ',', '.') }}
                                    </td>
                                </tr>
                                <tr>
                                    <th class="ps-4">Biaya Tindakan</th>
                                    <td class="text-end pe-4">
                                        Rp {{ number_format((float) $tagihan->biaya_tindakan, 0, ',', '.') }}
                                    </td>
                                </tr>
                                <tr>
                                    <th class="ps-4">Biaya Lainnya</th>
                                    <td class="text-end pe-4">
                                        Rp {{ number_format((float) $tagihan->biaya_lainnya, 0, ',', '.') }}
                                    </td>
                                </tr>
                                <tr class="border-top">
                                    <th class="ps-4 fs-5">Total Tagihan</th>
                                    <td class="text-end pe-4 fs-5 fw-bold">
                                        Rp {{ number_format((float) $tagihan->total_tagihan, 0, ',', '.') }}
                                    </td>
                                </tr>
                                <tr>
                                    <th class="ps-4">Total Dibayar</th>
                                    <td class="text-end pe-4 text-success">
                                        Rp {{ number_format($tagihan->totalDibayar(), 0, ',', '.') }}
                                    </td>
                                </tr>
                                <tr>
                                    <th class="ps-4">Sisa Tagihan</th>
                                    <td class="text-end pe-4 fw-bold text-danger">
                                        Rp {{ number_format($tagihan->sisaTagihan(), 0, ',', '.') }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                @if ($tagihan->kunjungan->resep)
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white py-3">
                            <h6 class="fw-bold mb-0">Obat pada Resep</h6>
                        </div>

                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="ps-3">Obat</th>
                                            <th class="text-center">Jumlah</th>
                                            <th class="text-end">Harga Satuan</th>
                                            <th class="text-end pe-3">Subtotal</th>
                                        </tr>
                                    </thead>

                                    <tbody>
                                        @forelse ($tagihan->kunjungan->resep->detailResep as $detail)
                                            <tr>
                                                <td class="ps-3">{{ $detail->obat?->nama_obat ?? '-' }}</td>
                                                <td class="text-center">{{ $detail->jumlah }}</td>
                                                <td class="text-end">
                                                    Rp {{ number_format((float) $detail->harga_satuan, 0, ',', '.') }}
                                                </td>
                                                <td class="text-end pe-3">
                                                    Rp {{ number_format($detail->jumlah * (float) $detail->harga_satuan, 0, ',', '.') }}
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="text-center text-muted py-4">
                                                    Resep belum memiliki item obat.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            <div class="col-lg-5">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white py-3">
                        <h6 class="fw-bold mb-0">Informasi Pasien</h6>
                    </div>

                    <div class="card-body">
                        <table class="table table-borderless mb-0">
                            <tr>
                                <th width="45%">Nama Pasien</th>
                                <td>{{ $tagihan->kunjungan->pasien->nama_pasien }}</td>
                            </tr>
                            <tr>
                                <th>Nomor RM</th>
                                <td>{{ $tagihan->kunjungan->pasien->nomor_rekam_medis }}</td>
                            </tr>
                            <tr>
                                <th>Tanggal Kunjungan</th>
                                <td>{{ $tagihan->kunjungan->tanggal_kunjungan->format('d-m-Y') }}</td>
                            </tr>
                            <tr>
                                <th>Dokter</th>
                                <td>{{ $tagihan->kunjungan->dokter?->pengguna?->nama_pengguna ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th>Antrean</th>
                                <td>{{ $tagihan->kunjungan->nomor_antrean }}</td>
                            </tr>
                        </table>
                    </div>
                </div>

                @if ($tagihan->sisaTagihan() > 0)
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white py-3">
                            <h6 class="fw-bold mb-0">Catat Pembayaran</h6>
                        </div>

                        <div class="card-body">
                            <form action="{{ route('tagihan.bayar', $tagihan->id) }}" method="POST">
                                @csrf

                                <div class="mb-3">
                                    <label for="jumlah_bayar" class="form-label">
                                        Jumlah Bayar <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text">Rp</span>
                                        <input type="number" name="jumlah_bayar" id="jumlah_bayar"
                                            class="form-control" value="{{ old('jumlah_bayar', $tagihan->sisaTagihan()) }}"
                                            min="0.01" max="{{ $tagihan->sisaTagihan() }}" step="0.01" required>
                                    </div>
                                    <small class="text-muted">
                                        Sisa tagihan: Rp {{ number_format($tagihan->sisaTagihan(), 0, ',', '.') }}
                                    </small>
                                </div>

                                <div class="mb-3">
                                    <label for="metode_pembayaran" class="form-label">
                                        Metode Pembayaran <span class="text-danger">*</span>
                                    </label>
                                    <select name="metode_pembayaran" id="metode_pembayaran" class="form-select" required>
                                        <option value="tunai" @selected(old('metode_pembayaran') === 'tunai')>Tunai</option>
                                        <option value="transfer" @selected(old('metode_pembayaran') === 'transfer')>Transfer</option>
                                        <option value="debit" @selected(old('metode_pembayaran') === 'debit')>Kartu Debit</option>
                                        <option value="kredit" @selected(old('metode_pembayaran') === 'kredit')>Kartu Kredit</option>
                                        <option value="qris" @selected(old('metode_pembayaran') === 'qris')>QRIS</option>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label for="keterangan" class="form-label">Keterangan</label>
                                    <textarea name="keterangan" id="keterangan" class="form-control" rows="2"
                                        placeholder="Opsional">{{ old('keterangan') }}</textarea>
                                </div>

                                <button type="submit" class="btn btn-success w-100">
                                    <i class="bi bi-cash-coin me-1"></i> Simpan Pembayaran
                                </button>
                            </form>
                        </div>
                    </div>
                @else
                    <div class="alert alert-success">
                        <i class="bi bi-check-circle me-1"></i>
                        Tagihan ini sudah lunas.
                    </div>
                @endif
            </div>

        </div>

        <div class="card border-0 shadow-sm mt-4">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0">Riwayat Pembayaran</h6>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Nomor Pembayaran</th>
                                <th>Tanggal</th>
                                <th>Metode</th>
                                <th class="text-end">Jumlah</th>
                                <th>Petugas</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse ($tagihan->pembayaran as $pembayaran)
                                <tr>
                                    <td class="ps-3">{{ $pembayaran->nomor_pembayaran }}</td>
                                    <td>{{ $pembayaran->tanggal_pembayaran->format('d-m-Y H:i') }}</td>
                                    <td>{{ ucfirst($pembayaran->metode_pembayaran) }}</td>
                                    <td class="text-end fw-semibold">
                                        Rp {{ number_format((float) $pembayaran->jumlah_bayar, 0, ',', '.') }}
                                    </td>
                                    <td>{{ $pembayaran->pengguna?->nama_pengguna ?? '-' }}</td>
                                    <td>{{ $pembayaran->keterangan ?: '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">
                                        Belum ada pembayaran yang tercatat.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
@endsection
