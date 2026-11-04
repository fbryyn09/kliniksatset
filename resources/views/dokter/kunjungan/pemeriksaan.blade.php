@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1">Pemeriksaan Pasien</h4>
            <p class="text-muted mb-0">Formulir pemeriksaan dan pencatatan rekam medis.</p>
        </div>

        <a href="{{ route('dokter.kunjungan.show', $kunjungan->id) }}"
            class="btn btn-outline-secondary">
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

    @if (session('error'))
        <div class="alert alert-danger">
            {{ session('error') }}
        </div>
    @endif

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h5 class="mb-0 fw-semibold">
                <i class="bi bi-person-circle text-primary me-2"></i>
                Identitas Pasien
            </h5>
        </div>

        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <small class="text-muted">Nomor Rekam Medis</small>
                    <div class="fw-semibold">
                        {{ $kunjungan->pasien->nomor_rekam_medis }}
                    </div>
                </div>

                <div class="col-md-4">
                    <small class="text-muted">Nama Pasien</small>
                    <div class="fw-semibold">
                        {{ $kunjungan->pasien->nama_pasien }}
                    </div>
                </div>

                <div class="col-md-4">
                    <small class="text-muted">Nomor Antrean</small>
                    <div class="fw-bold text-primary">
                        {{ $kunjungan->nomor_antrean }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <form action="{{ route('dokter.pemeriksaan.store', $kunjungan->id) }}"
        method="POST">

        @csrf

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0 fw-semibold">
                    <i class="bi bi-clipboard2-pulse text-primary me-2"></i>
                    Data Pemeriksaan
                </h5>
            </div>

            <div class="card-body p-4">

                <div class="mb-4">
                    <label class="form-label fw-semibold">
                        Keluhan Pasien <span class="text-danger">*</span>
                    </label>
                    <textarea name="keluhan" rows="3"
                        class="form-control @error('keluhan') is-invalid @enderror"
                        placeholder="Tuliskan keluhan yang disampaikan pasien..."
                        required>{{ old('keluhan', $kunjungan->keluhan_awal) }}</textarea>
                    @error('keluhan')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <h6 class="fw-bold mb-3">Tanda-Tanda Vital</h6>

                <div class="row g-3 mb-4">
                    <div class="col-md-3">
                        <label class="form-label">Berat Badan (kg)</label>
                        <input type="number" step="0.01" min="0" max="500"
                            name="berat_badan"
                            value="{{ old('berat_badan') }}"
                            class="form-control @error('berat_badan') is-invalid @enderror"
                            placeholder="Contoh: 55">
                        @error('berat_badan')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Tinggi Badan (cm)</label>
                        <input type="number" step="0.01" min="0" max="300"
                            name="tinggi_badan"
                            value="{{ old('tinggi_badan') }}"
                            class="form-control @error('tinggi_badan') is-invalid @enderror"
                            placeholder="Contoh: 165">
                        @error('tinggi_badan')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Suhu Tubuh (°C)</label>
                        <input type="number" step="0.1" min="20" max="50"
                            name="suhu_tubuh"
                            value="{{ old('suhu_tubuh') }}"
                            class="form-control @error('suhu_tubuh') is-invalid @enderror"
                            placeholder="Contoh: 36.5">
                        @error('suhu_tubuh')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Tekanan Darah</label>
                        <input type="text" name="tekanan_darah"
                            value="{{ old('tekanan_darah') }}"
                            class="form-control @error('tekanan_darah') is-invalid @enderror"
                            placeholder="Contoh: 120/80">
                        @error('tekanan_darah')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-semibold">
                        Hasil Pemeriksaan <span class="text-danger">*</span>
                    </label>
                    <textarea name="hasil_pemeriksaan" rows="4"
                        class="form-control @error('hasil_pemeriksaan') is-invalid @enderror"
                        placeholder="Tuliskan hasil pemeriksaan fisik dan klinis..."
                        required>{{ old('hasil_pemeriksaan') }}</textarea>
                    @error('hasil_pemeriksaan')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-4">
                    <label class="form-label fw-semibold">
                        Diagnosis <span class="text-danger">*</span>
                    </label>
                    <textarea name="diagnosis" rows="3"
                        class="form-control @error('diagnosis') is-invalid @enderror"
                        placeholder="Tuliskan diagnosis pasien..."
                        required>{{ old('diagnosis') }}</textarea>
                    @error('diagnosis')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-2">
                    <label class="form-label fw-semibold">
                        Catatan Dokter
                    </label>
                    <textarea name="catatan_dokter" rows="3"
                        class="form-control @error('catatan_dokter') is-invalid @enderror"
                        placeholder="Catatan tambahan, anjuran, atau tindak lanjut...">{{ old('catatan_dokter') }}</textarea>
                    @error('catatan_dokter')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

            </div>
        </div>

        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('dokter.kunjungan.show', $kunjungan->id) }}"
                class="btn btn-outline-secondary">
                Batal
            </a>

            <button type="submit" class="btn btn-primary"
                onclick="return confirm('Apakah Anda yakin ingin menyimpan hasil pemeriksaan ini?')">
                <i class="bi bi-save me-1"></i>
                Simpan Pemeriksaan
            </button>
        </div>

    </form>

</div>
@endsection