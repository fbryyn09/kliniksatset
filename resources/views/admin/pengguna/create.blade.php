@extends('layouts.app')

@section('title', 'Tambah Pengguna')

@section('page-title', 'Tambah Pengguna')
@section('page-subtitle', 'Buat akun baru untuk dokter, petugas klinik, admin, atau super admin')

@section('content')

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">

            <form action="{{ route('pengguna.store') }}" method="POST">
                @csrf

                <div class="row">

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                        <input
                            type="text"
                            name="nama_pengguna"
                            class="form-control @error('nama_pengguna') is-invalid @enderror"
                            value="{{ old('nama_pengguna') }}"
                            placeholder="Masukkan nama lengkap"
                            required
                        >

                        @error('nama_pengguna')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Email <span class="text-danger">*</span></label>
                        <input
                            type="email"
                            name="email"
                            class="form-control @error('email') is-invalid @enderror"
                            value="{{ old('email') }}"
                            placeholder="nama@klinik.com"
                            required
                        >

                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Peran <span class="text-danger">*</span></label>
                        <select
                            name="peran"
                            class="form-select @error('peran') is-invalid @enderror"
                            required
                        >
                            <option value="">-- Pilih Peran --</option>

                            @foreach ($peranTersedia as $peran)
                                <option value="{{ $peran->value }}" @selected(old('peran') === $peran->value)>
                                    {{ $peran->label() }}
                                </option>
                            @endforeach
                        </select>

                        @error('peran')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6 mb-3 d-flex align-items-end">
                        <div class="form-check form-switch mb-2">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                id="status_aktif"
                                name="status_aktif"
                                value="1"
                                @checked(old('status_aktif', true))
                            >

                            <label class="form-check-label" for="status_aktif">
                                Akun langsung aktif
                            </label>
                        </div>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Password <span class="text-danger">*</span></label>
                        <input
                            type="password"
                            name="password"
                            class="form-control @error('password') is-invalid @enderror"
                            placeholder="Minimal {{ config('security.password.min_length', 12) }} karakter"
                            required
                        >

                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Konfirmasi Password <span class="text-danger">*</span></label>
                        <input
                            type="password"
                            name="password_confirmation"
                            class="form-control"
                            placeholder="Ulangi password"
                            required
                        >
                    </div>

                </div>

                <div class="alert alert-info">
                    <i class="bi bi-info-circle me-1"></i>
                    Akun dengan peran admin dan super admin wajib mengaktifkan 2FA saat login pertama.
                    Password harus memakai huruf besar, huruf kecil, angka, dan simbol.
                </div>

                <hr>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('pengguna.index') }}" class="btn btn-secondary">
                        Batal
                    </a>

                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-person-plus me-1"></i> Simpan Pengguna
                    </button>
                </div>

            </form>

        </div>
    </div>

@endsection
