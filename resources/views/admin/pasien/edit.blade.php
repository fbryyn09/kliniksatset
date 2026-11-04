
@extends('layouts.app')

@section('title', 'Edit Data Pasien')

@section('content')

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Edit Data Pasien</h4>
        <p class="text-muted mb-0">
            Perbarui informasi identitas pasien.
        </p>
    </div>

    <a href="{{ route('pasien.show', $pasien->id) }}"
       class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-2"></i>Kembali
    </a>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-4">

        <div class="d-flex align-items-center gap-3 mb-4">
            <div class="rounded-3 d-flex align-items-center justify-content-center"
                 style="width: 45px; height: 45px; background: #EEF2FF; color: #3457D5;">
                <i class="bi bi-pencil-square fs-5"></i>
            </div>

            <div>
                <h6 class="fw-bold mb-1">Formulir Edit Pasien</h6>
                <small class="text-muted">
                    No. Rekam Medis: {{ $pasien->nomor_rekam_medis }}
                </small>
            </div>
        </div>

        <hr class="mb-4">

        <form action="{{ route('pasien.update', $pasien->id) }}"
              method="POST">

            @csrf
            @method('PUT')

            <div class="row g-4">

                <div class="col-md-6">
                    <label class="form-label fw-semibold">NIK</label>
                    <input type="text"
                           name="nik"
                           class="form-control @error('nik') is-invalid @enderror"
                           value="{{ old('nik', $pasien->nik) }}"
                           maxlength="16"
                           inputmode="numeric">

                    @error('nik')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text"
                           name="nama_pasien"
                           class="form-control @error('nama_pasien') is-invalid @enderror"
                           value="{{ old('nama_pasien', $pasien->nama_pasien) }}"
                           required>

                    @error('nama_pasien')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">Tanggal Lahir <span class="text-danger">*</span></label>
                    <input type="date"
                           name="tanggal_lahir"
                           class="form-control @error('tanggal_lahir') is-invalid @enderror"
                           value="{{ old('tanggal_lahir', $pasien->tanggal_lahir ? \Carbon\Carbon::parse($pasien->tanggal_lahir)->format('Y-m-d') : '') }}"
                           max="{{ date('Y-m-d') }}"
                           required>

                    @error('tanggal_lahir')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">Jenis Kelamin <span class="text-danger">*</span></label>
                    <select name="jenis_kelamin"
                            class="form-select @error('jenis_kelamin') is-invalid @enderror"
                            required>

                        <option value="">Pilih Jenis Kelamin</option>
                        <option value="L" {{ old('jenis_kelamin', $pasien->jenis_kelamin) == 'L' ? 'selected' : '' }}>Laki-laki</option>
                        <option value="P" {{ old('jenis_kelamin', $pasien->jenis_kelamin) == 'P' ? 'selected' : '' }}>Perempuan</option>
                    </select>

                    @error('jenis_kelamin')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">Nomor Telepon</label>
                    <input type="text"
                           name="nomor_telepon"
                           class="form-control @error('nomor_telepon') is-invalid @enderror"
                           value="{{ old('nomor_telepon', $pasien->nomor_telepon) }}"
                           maxlength="20">

                    @error('nomor_telepon')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">Pekerjaan</label>
                    <input type="text"
                           name="pekerjaan"
                           class="form-control @error('pekerjaan') is-invalid @enderror"
                           value="{{ old('pekerjaan', $pasien->pekerjaan) }}"
                           maxlength="100">

                    @error('pekerjaan')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12">
                    <label class="form-label fw-semibold">Alamat Lengkap</label>
                    <textarea name="alamat"
                              rows="3"
                              class="form-control @error('alamat') is-invalid @enderror">{{ old('alamat', $pasien->alamat) }}</textarea>

                    @error('alamat')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

            </div>

            <hr class="my-4">

            <div class="d-flex justify-content-end gap-2">
                <a href="{{ route('pasien.show', $pasien->id) }}"
                   class="btn btn-light border px-4">
                    Batal
                </a>

                <button type="submit" class="btn btn-primary px-4">
                    <i class="bi bi-save me-2"></i>Simpan Perubahan
                </button>
            </div>

        </form>
    </div>
</div>

@endsection