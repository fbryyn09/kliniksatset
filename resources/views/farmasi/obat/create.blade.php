@extends('layouts.app')

@section('title', 'Tambah Obat')
@section('page-title', 'Tambah Obat')
@section('page-subtitle', 'Daftarkan obat baru beserta stok awal')

@section('content')
    <div class="container-fluid py-4">

        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold mb-1">Tambah Obat</h4>
                <p class="text-muted mb-0">Lengkapi data obat dan stok awal.</p>
            </div>

            <a href="{{ route('obat.index') }}" class="btn btn-outline-secondary">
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

        <form action="{{ route('obat.store') }}" method="POST">
            @csrf

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0">Informasi Obat</h6>
                </div>

                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="kode_obat" class="form-label">Kode Obat <span class="text-danger">*</span></label>
                            <input type="text" name="kode_obat" id="kode_obat" class="form-control"
                                value="{{ old('kode_obat') }}" placeholder="Contoh: OBT-0001" required>
                        </div>

                        <div class="col-md-8">
                            <label for="nama_obat" class="form-label">Nama Obat <span class="text-danger">*</span></label>
                            <input type="text" name="nama_obat" id="nama_obat" class="form-control"
                                value="{{ old('nama_obat') }}" required>
                        </div>

                        <div class="col-md-4">
                            <label for="kategori" class="form-label">Kategori</label>
                            <input type="text" name="kategori" id="kategori" class="form-control"
                                value="{{ old('kategori') }}" placeholder="Analgesik, Antibiotik, ...">
                        </div>

                        <div class="col-md-4">
                            <label for="satuan" class="form-label">Satuan <span class="text-danger">*</span></label>
                            <input type="text" name="satuan" id="satuan" class="form-control"
                                value="{{ old('satuan') }}" placeholder="Tablet, Kapsul, Botol" required>
                        </div>

                        <div class="col-md-4">
                            <label for="tanggal_kedaluwarsa" class="form-label">Tanggal Kedaluwarsa</label>
                            <input type="date" name="tanggal_kedaluwarsa" id="tanggal_kedaluwarsa" class="form-control"
                                value="{{ old('tanggal_kedaluwarsa') }}">
                        </div>

                        <div class="col-md-4">
                            <label for="stok" class="form-label">Stok Awal</label>
                            <input type="number" name="stok" id="stok" class="form-control"
                                value="{{ old('stok', 0) }}" min="0">
                        </div>

                        <div class="col-md-4">
                            <label for="stok_minimum" class="form-label">Stok Minimum <span class="text-danger">*</span></label>
                            <input type="number" name="stok_minimum" id="stok_minimum" class="form-control"
                                value="{{ old('stok_minimum', 5) }}" min="0" required>
                        </div>

                        <div class="col-md-4">
                            <label for="status_aktif" class="form-label">Status</label>
                            <select name="status_aktif" id="status_aktif" class="form-select">
                                <option value="1" @selected(old('status_aktif', '1') == '1')>Aktif</option>
                                <option value="0" @selected(old('status_aktif') == '0')>Nonaktif</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="harga_beli" class="form-label">Harga Beli <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="number" name="harga_beli" id="harga_beli" class="form-control"
                                    value="{{ old('harga_beli', 0) }}" min="0" step="0.01" required>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label for="harga_jual" class="form-label">Harga Jual <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="number" name="harga_jual" id="harga_jual" class="form-control"
                                    value="{{ old('harga_jual', 0) }}" min="0" step="0.01" required>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card-footer bg-white d-flex justify-content-end gap-2">
                    <a href="{{ route('obat.index') }}" class="btn btn-outline-secondary">Batal</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i> Simpan Obat
                    </button>
                </div>
            </div>
        </form>

    </div>
@endsection
