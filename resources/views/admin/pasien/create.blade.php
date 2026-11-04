@extends('layouts.app')

@section('title', 'Tambah Pasien')

@section('content')

<div class="mb-4">
    <h4 class="fw-bold mb-1">Tambah Pasien</h4>
    <p class="text-muted mb-0">
        Masukkan identitas pasien baru ke dalam sistem.
    </p>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-4">

        <form action="{{ route('pasien.store') }}" method="POST">
            @csrf

            <div class="row">

                <div class="col-md-6 mb-3">
                    <label class="form-label">NIK</label>
                    <input
                        type="text"
                        name="nik"
                        class="form-control @error('nik') is-invalid @enderror"
                        value="{{ old('nik') }}"
                        maxlength="16"
                        inputmode="numeric"
                        placeholder="Masukkan 16 digit NIK"
                    >

                    @error('nik')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                    <input
                        type="text"
                        name="nama_pasien"
                        class="form-control @error('nama_pasien') is-invalid @enderror"
                        value="{{ old('nama_pasien') }}"
                        placeholder="Masukkan nama pasien"
                        required
                    >

                    @error('nama_pasien')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Tanggal Lahir <span class="text-danger">*</span></label>
                    <input
                        type="date"
                        name="tanggal_lahir"
                        class="form-control @error('tanggal_lahir') is-invalid @enderror"
                        value="{{ old('tanggal_lahir') }}"
                        max="{{ date('Y-m-d') }}"
                        required
                    >

                    @error('tanggal_lahir')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Jenis Kelamin <span class="text-danger">*</span></label>
                    <select
                        name="jenis_kelamin"
                        class="form-select @error('jenis_kelamin') is-invalid @enderror"
                        required
                    >
                        <option value="">-- Pilih Jenis Kelamin --</option>
                        <option value="L" {{ old('jenis_kelamin') == 'L' ? 'selected' : '' }}>
                            Laki-laki
                        </option>
                        <option value="P" {{ old('jenis_kelamin') == 'P' ? 'selected' : '' }}>
                            Perempuan
                        </option>
                    </select>

                    @error('jenis_kelamin')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Nomor Telepon</label>
                    <input
                        type="text"
                        name="nomor_telepon"
                        class="form-control @error('nomor_telepon') is-invalid @enderror"
                        value="{{ old('nomor_telepon') }}"
                        placeholder="Contoh: 081234567890"
                    >

                    @error('nomor_telepon')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Pekerjaan</label>
                    <input
                        type="text"
                        name="pekerjaan"
                        class="form-control @error('pekerjaan') is-invalid @enderror"
                        value="{{ old('pekerjaan') }}"
                        placeholder="Masukkan pekerjaan"
                    >

                    @error('pekerjaan')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 mb-3">
                    <label class="form-label">Alamat</label>
                    <textarea
                        name="alamat"
                        class="form-control @error('alamat') is-invalid @enderror"
                        rows="3"
                        placeholder="Masukkan alamat lengkap"
                    >{{ old('alamat') }}</textarea>

                    @error('alamat')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

            </div>

            <hr>

            <div class="d-flex justify-content-end gap-2">
                <a href="{{ route('pasien.index') }}" class="btn btn-secondary">
                    Batal
                </a>

                <button type="submit" class="btn btn-primary">
                    Simpan Pasien
                </button>
            </div>

        </form>

    </div>
</div>

@endsection