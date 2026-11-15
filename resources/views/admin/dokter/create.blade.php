@extends('layouts.app')

@section('content')
<div class="container-fluid">

    <div class="mb-4">
        <a href="{{ route('dokter.index') }}" class="btn btn-light border mb-3">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>

        <h4 class="fw-bold mb-1">Tambah Dokter</h4>
        <p class="text-muted mb-0">
            Tambahkan informasi dokter dan buat akun login dokter.
        </p>
    </div>

    <form action="{{ route('dokter.store') }}" method="POST">
        @csrf

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0">
                    <i class="bi bi-person-circle me-2 text-primary"></i>
                    Informasi Akun
                </h6>
            </div>

            <div class="card-body">
                <div class="row g-3">

                    <div class="col-md-6">
                        <label class="form-label">Nama Lengkap Dokter</label>
                        <input type="text" name="nama_pengguna"
                            class="form-control @error('nama_pengguna') is-invalid @enderror"
                            value="{{ old('nama_pengguna') }}"
                            placeholder="Masukkan nama lengkap" required>
                        @error('nama_pengguna')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Email</label>
                        <input type="email" name="email"
                            class="form-control @error('email') is-invalid @enderror"
                            value="{{ old('email') }}"
                            placeholder="dokter@email.com" required>
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Password</label>
                        <input type="password" name="password"
                            class="form-control @error('password') is-invalid @enderror"
                            placeholder="Minimal {{ (int) config('security.password.min_length', 12) }} karakter" required>
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">
                            Wajib memuat huruf besar, huruf kecil, angka, dan simbol.
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Konfirmasi Password</label>
                        <input type="password" name="password_confirmation"
                            class="form-control"
                            placeholder="Ulangi password" required>
                    </div>

                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0">
                    <i class="bi bi-person-vcard me-2 text-primary"></i>
                    Informasi Profil Dokter
                </h6>
            </div>

            <div class="card-body">
                <div class="row g-3">

                    <div class="col-md-6">
                        <label class="form-label">Nomor STR</label>
                        <input type="text" name="nomor_str"
                            class="form-control @error('nomor_str') is-invalid @enderror"
                            value="{{ old('nomor_str') }}"
                            placeholder="Masukkan nomor STR">
                        @error('nomor_str')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Spesialisasi</label>
                        <input type="text" name="spesialisasi"
                            class="form-control @error('spesialisasi') is-invalid @enderror"
                            value="{{ old('spesialisasi') }}"
                            placeholder="Contoh: Dokter Umum">
                        @error('spesialisasi')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Nomor Telepon</label>
                        <input type="text" name="nomor_telepon"
                            class="form-control @error('nomor_telepon') is-invalid @enderror"
                            value="{{ old('nomor_telepon') }}"
                            placeholder="Masukkan nomor telepon">
                        @error('nomor_telepon')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-12">
                        <label class="form-label">Alamat</label>
                        <textarea name="alamat" rows="3"
                            class="form-control @error('alamat') is-invalid @enderror"
                            placeholder="Masukkan alamat dokter">{{ old('alamat') }}</textarea>
                        @error('alamat')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mb-4">
            <a href="{{ route('dokter.index') }}" class="btn btn-light border">
                Batal
            </a>

            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save me-1"></i> Simpan Dokter
            </button>
        </div>

    </form>
</div>
@endsection