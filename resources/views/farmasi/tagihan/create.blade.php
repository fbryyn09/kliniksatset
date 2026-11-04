@extends('layouts.app')

@section('title', 'Buat Tagihan')
@section('page-title', 'Buat Tagihan')
@section('page-subtitle', 'Buat tagihan kunjungan pasien')

@section('content')
    <div class="container-fluid py-4">

        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold mb-1">Buat Tagihan</h4>
                <p class="text-muted mb-0">Pilih kunjungan pasien lalu lengkapi komponen biaya.</p>
            </div>

            <a href="{{ route('tagihan.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
        </div>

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

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0">Pilih Kunjungan</h6>
            </div>

            <div class="card-body">
                <form action="{{ route('tagihan.create') }}" method="GET" class="row g-2 align-items-end">
                    <div class="col-12 col-lg-9">
                        <label for="kunjungan_id" class="form-label small text-muted mb-1">
                            Kunjungan yang Belum Memiliki Tagihan
                        </label>

                        <select name="kunjungan_id" id="kunjungan_id" class="form-select" required>
                            <option value="">-- Pilih kunjungan pasien --</option>

                            @foreach ($daftarKunjungan as $item)
                                <option value="{{ $item->id }}" @selected(($kunjunganTerpilih?->id ?? null) == $item->id)>
                                    {{ $item->tanggal_kunjungan->format('d-m-Y') }}
                                    &middot; {{ $item->pasien->nama_pasien }}
                                    ({{ $item->pasien->nomor_rekam_medis }})
                                    &middot; Antrean {{ $item->nomor_antrean }}
                                </option>
                            @endforeach
                        </select>

                        @if ($daftarKunjungan->isEmpty())
                            <small class="text-muted">
                                Semua kunjungan aktif sudah memiliki tagihan.
                            </small>
                        @endif
                    </div>

                    <div class="col-12 col-lg-3">
                        <button type="submit" class="btn btn-primary w-100" @disabled($daftarKunjungan->isEmpty())>
                            <i class="bi bi-search me-1"></i> Tampilkan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        @if ($kunjunganTerpilih)
            <form action="{{ route('tagihan.store') }}" method="POST">
                @csrf

                <input type="hidden" name="kunjungan_id" value="{{ $kunjunganTerpilih->id }}">

                <div class="row g-4">
                    <div class="col-lg-7">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-header bg-white py-3">
                                <h6 class="fw-bold mb-0">Komponen Biaya</h6>
                            </div>

                            <div class="card-body">
                                <div class="mb-3">
                                    <label for="biaya_pemeriksaan" class="form-label">
                                        Biaya Pemeriksaan <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text">Rp</span>
                                        <input type="number" name="biaya_pemeriksaan" id="biaya_pemeriksaan"
                                            class="form-control"
                                            value="{{ old('biaya_pemeriksaan', $biayaPemeriksaanDefault) }}"
                                            min="0" step="0.01" required>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Biaya Obat (dari resep)</label>
                                    <div class="input-group">
                                        <span class="input-group-text">Rp</span>
                                        <input type="text" class="form-control"
                                            value="{{ number_format($biayaObat, 0, ',', '.') }}" disabled>
                                    </div>
                                    <small class="text-muted">
                                        Dihitung otomatis dari resep yang tidak dibatalkan.
                                    </small>
                                </div>

                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="biaya_tindakan" class="form-label">Biaya Tindakan</label>
                                        <div class="input-group">
                                            <span class="input-group-text">Rp</span>
                                            <input type="number" name="biaya_tindakan" id="biaya_tindakan"
                                                class="form-control" value="{{ old('biaya_tindakan', 0) }}"
                                                min="0" step="0.01">
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <label for="biaya_lainnya" class="form-label">Biaya Lainnya</label>
                                        <div class="input-group">
                                            <span class="input-group-text">Rp</span>
                                            <input type="number" name="biaya_lainnya" id="biaya_lainnya"
                                                class="form-control" value="{{ old('biaya_lainnya', 0) }}"
                                                min="0" step="0.01">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="card-footer bg-white d-flex justify-content-end gap-2">
                                <a href="{{ route('tagihan.index') }}" class="btn btn-outline-secondary">Batal</a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-save me-1"></i> Simpan Tagihan
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-5">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-header bg-white py-3">
                                <h6 class="fw-bold mb-0">Detail Kunjungan</h6>
                            </div>

                            <div class="card-body">
                                <table class="table table-borderless mb-0">
                                    <tr>
                                        <th width="45%">Pasien</th>
                                        <td>{{ $kunjunganTerpilih->pasien->nama_pasien }}</td>
                                    </tr>
                                    <tr>
                                        <th>Nomor RM</th>
                                        <td>{{ $kunjunganTerpilih->pasien->nomor_rekam_medis }}</td>
                                    </tr>
                                    <tr>
                                        <th>Tanggal Kunjungan</th>
                                        <td>{{ $kunjunganTerpilih->tanggal_kunjungan->format('d-m-Y') }}</td>
                                    </tr>
                                    <tr>
                                        <th>Nomor Antrean</th>
                                        <td>{{ $kunjunganTerpilih->nomor_antrean }}</td>
                                    </tr>
                                    <tr>
                                        <th>Status Kunjungan</th>
                                        <td>
                                            <span class="badge {{ \App\Enums\StatusKunjungan::badgeFor($kunjunganTerpilih->status_kunjungan) }}">
                                                {{ \App\Enums\StatusKunjungan::labelFor($kunjunganTerpilih->status_kunjungan) }}
                                            </span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>Resep</th>
                                        <td>
                                            @if ($kunjunganTerpilih->resep)
                                                <span class="badge {{ \App\Enums\StatusResep::badgeFor($kunjunganTerpilih->resep->status_resep) }}">
                                                    {{ \App\Enums\StatusResep::labelFor($kunjunganTerpilih->resep->status_resep) }}
                                                </span>
                                            @else
                                                <span class="text-muted">Tidak ada resep</span>
                                            @endif
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        @endif

    </div>
@endsection
