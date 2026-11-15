@extends('layouts.app')

@section('title', 'Ganti Password')

@section('page-title', 'Ganti Password')
@section('page-subtitle', 'Perbarui kata sandi akun Anda')

@section('content')

    <div class="mb-4">
        <h4 class="fw-bold mb-1">Ganti Password</h4>
        <p class="text-muted mb-0">
            Password baru minimal {{ (int) config('security.password.min_length', 12) }} karakter
            dan harus memuat huruf besar, huruf kecil, angka, serta simbol.
        </p>
    </div>

    @if (session('error'))
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-circle me-2"></i>
            {{ session('error') }}
        </div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">

            <form action="{{ route('keamanan.password.update') }}" method="POST">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label for="password_lama" class="form-label">Password Lama</label>
                    <input type="password" name="password_lama" id="password_lama"
                        class="form-control @error('password_lama') is-invalid @enderror" required autofocus>

                    @error('password_lama')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Password Baru</label>
                    <input type="password" name="password" id="password"
                        class="form-control @error('password') is-invalid @enderror" required>

                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-4">
                    <label for="password_confirmation" class="form-label">Konfirmasi Password Baru</label>
                    <input type="password" name="password_confirmation" id="password_confirmation"
                        class="form-control" required>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check2-circle me-1"></i> Simpan Password
                    </button>

                    <a href="{{ route('keamanan.index') }}" class="btn btn-outline-secondary">
                        Batal
                    </a>
                </div>
            </form>

        </div>
    </div>

@endsection
