@extends('layouts.app')

@section('content')
    <div class="container-fluid">

        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold mb-1">Detail Dokter</h4>
                <p class="text-muted mb-0">Informasi lengkap dokter klinik.</p>
            </div>

            <div class="d-flex gap-2">
                <a href="{{ route('dokter.index') }}" class="btn btn-light border">
                    <i class="bi bi-arrow-left me-1"></i> Kembali
                </a>

                <a href="{{ route('dokter.edit', $dokter->id) }}" class="btn btn-primary">
                    <i class="bi bi-pencil-square me-1"></i> Edit Dokter
                </a>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-primary-subtle text-primary d-flex align-items-center justify-content-center"
                        style="width: 65px; height: 65px;">
                        <i class="bi bi-person-badge fs-2"></i>
                    </div>

                    <div>
                        <h5 class="fw-bold mb-1">
                            {{ $dokter->pengguna->nama_pengguna }}
                        </h5>

                        <p class="text-muted mb-2">
                            {{ $dokter->spesialisasi ?? 'Spesialisasi belum diisi' }}
                        </p>

                        @if ($dokter->pengguna->status_aktif)
                            <span class="badge bg-success-subtle text-success">Aktif</span>
                        @else
                            <span class="badge bg-danger-subtle text-danger">Tidak Aktif</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">

            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white py-3">
                        <h6 class="fw-bold mb-0">
                            <i class="bi bi-person-circle me-2 text-primary"></i>
                            Informasi Akun
                        </h6>
                    </div>

                    <div class="card-body">
                        <div class="mb-3">
                            <small class="text-muted d-block mb-1">Nama Lengkap</small>
                            <span class="fw-semibold">{{ $dokter->pengguna->nama_pengguna }}</span>
                        </div>

                        <div class="mb-3">
                            <small class="text-muted d-block mb-1">Email</small>
                            <span class="fw-semibold">{{ $dokter->pengguna->email }}</span>
                        </div>

                        <div>
                            <small class="text-muted d-block mb-1">Status Akun</small>

                            @if ($dokter->pengguna->status_aktif)
                                <span class="badge bg-success-subtle text-success">Aktif</span>
                            @else
                                <span class="badge bg-danger-subtle text-danger">Tidak Aktif</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white py-3">
                        <h6 class="fw-bold mb-0">
                            <i class="bi bi-clipboard2-pulse me-2 text-primary"></i>
                            Informasi Profil Dokter
                        </h6>
                    </div>

                    <div class="card-body">
                        <div class="mb-3">
                            <small class="text-muted d-block mb-1">Nomor STR</small>
                            <span class="fw-semibold">{{ $dokter->nomor_str ?? '-' }}</span>
                        </div>

                        <div class="mb-3">
                            <small class="text-muted d-block mb-1">Spesialisasi</small>
                            <span class="fw-semibold">{{ $dokter->spesialisasi ?? '-' }}</span>
                        </div>

                        <div class="mb-3">
                            <small class="text-muted d-block mb-1">Nomor Telepon</small>
                            <span class="fw-semibold">{{ $dokter->nomor_telepon ?? '-' }}</span>
                        </div>

                        <div>
                            <small class="text-muted d-block mb-1">Alamat</small>
                            <span class="fw-semibold">{{ $dokter->alamat ?? '-' }}</span>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <div class="card border-0 shadow-sm mt-4">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6 mb-3 mb-md-0">
                        <small class="text-muted d-block mb-1">Tanggal Dibuat</small>
                        <span class="fw-semibold">
                            {{ $dokter->created_at?->format('d F Y, H:i') ?? '-' }}
                        </span>
                    </div>

                    <div class="col-md-6">
                        <small class="text-muted d-block mb-1">Terakhir Diperbarui</small>
                        <span class="fw-semibold">
                            {{ $dokter->updated_at?->format('d F Y, H:i') ?? '-' }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

    </div>
@endsection
