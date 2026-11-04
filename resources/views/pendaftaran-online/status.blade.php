@extends('layouts.public')

@section('title', 'Cek Status Pendaftaran - Klinik Umum')

@section('content')

    <section class="public-hero public-hero-compact">
        <span class="public-eyebrow">
            <i class="bi bi-clipboard2-check"></i>
            Cek status pendaftaran
        </span>

        <h1>Pantau status pendaftaran online Anda.</h1>

        <p>
            Masukkan NIK dan tanggal lahir yang digunakan saat mendaftar untuk melihat
            status verifikasi petugas.
        </p>
    </section>

    <div class="row g-4 align-items-start">

        <div class="col-lg-5">
            <div class="public-card">

                <div class="public-card-header">
                    <div>
                        <h2>Cari Pendaftaran</h2>
                        <p>Data harus sama dengan saat mendaftar.</p>
                    </div>
                </div>

                @if ($errors->any())
                    <div class="alert alert-danger">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form action="{{ route('pendaftaran-online.status') }}" method="GET">
                    <div class="mb-3">
                        <label for="nik" class="form-label">NIK</label>
                        <input type="text" name="nik" id="nik" class="form-control"
                            value="{{ old('nik', $filter['nik']) }}" inputmode="numeric" maxlength="16"
                            placeholder="16 digit NIK" required>
                    </div>

                    <div class="mb-4">
                        <label for="tanggal_lahir" class="form-label">Tanggal Lahir</label>
                        <input type="date" name="tanggal_lahir" id="tanggal_lahir" class="form-control"
                            value="{{ old('tanggal_lahir', $filter['tanggal_lahir']) }}"
                            max="{{ now()->toDateString() }}" required>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search me-1"></i> Cek Status
                    </button>
                </form>

                <hr class="my-4">

                <a href="{{ route('pendaftaran-online.create') }}" class="btn btn-outline-secondary w-100">
                    <i class="bi bi-plus-circle me-1"></i> Buat Pendaftaran Baru
                </a>

            </div>
        </div>

        <div class="col-lg-7">

            @if ($hasil->isNotEmpty())
                @foreach ($hasil as $item)
                    <div class="public-result-card mb-3">

                        <div class="d-flex flex-column flex-sm-row justify-content-between gap-3">
                            <div>
                                <span class="text-muted small">Pendaftaran #{{ $item->id }}</span>
                                <h2 class="h5 fw-bold mb-1 mt-1">{{ $item->nama_pasien }}</h2>
                                <span class="text-muted small">
                                    NIK {{ $item->nik }}
                                    @if ($item->pasien)
                                        &middot; {{ $item->pasien->nomor_rekam_medis }}
                                    @endif
                                </span>
                            </div>

                            <div>
                                <span
                                    class="badge {{ \App\Enums\StatusPendaftaranOnline::badgeFor($item->status_pendaftaran) }} px-3 py-2">
                                    {{ \App\Enums\StatusPendaftaranOnline::labelFor($item->status_pendaftaran) }}
                                </span>
                            </div>
                        </div>

                        <div class="row g-3 mt-1">
                            <div class="col-sm-6">
                                <span class="public-result-label">Dokter</span>
                                <strong>{{ $item->dokter?->pengguna?->nama_pengguna ?? '-' }}</strong>
                                <div class="text-muted small">
                                    {{ $item->dokter?->spesialisasi ?? 'Dokter Umum' }}
                                </div>
                            </div>

                            <div class="col-sm-6">
                                <span class="public-result-label">Tanggal Kunjungan</span>
                                <strong>{{ $item->tanggal_kunjungan?->format('d F Y') }}</strong>
                                <div class="text-muted small">
                                    Dikirim {{ $item->created_at?->format('d-m-Y H:i') }}
                                </div>
                            </div>

                            @if ($item->keluhan_awal)
                                <div class="col-12">
                                    <span class="public-result-label">Keluhan Awal</span>
                                    <p class="mb-0">{{ $item->keluhan_awal }}</p>
                                </div>
                            @endif

                            @if ($item->status_pendaftaran === \App\Enums\StatusPendaftaranOnline::Ditolak->value && $item->alasan_penolakan)
                                <div class="col-12">
                                    <div class="alert alert-danger mb-0">
                                        <strong>Alasan penolakan:</strong>
                                        {{ $item->alasan_penolakan }}
                                    </div>
                                </div>
                            @endif

                            @if ($item->status_pendaftaran === \App\Enums\StatusPendaftaranOnline::MenungguVerifikasi->value)
                                <div class="col-12">
                                    <div class="alert alert-warning mb-0">
                                        <i class="bi bi-hourglass-split me-1"></i>
                                        Pendaftaran sedang menunggu verifikasi petugas. Silakan cek kembali
                                        secara berkala.
                                    </div>
                                </div>
                            @endif
                        </div>

                    </div>
                @endforeach
            @elseif (filled($filter['nik']) && filled($filter['tanggal_lahir']))
                <div class="public-card text-center py-5">
                    <i class="bi bi-inbox display-4 text-muted"></i>
                    <h2 class="h5 fw-bold mt-3">Pendaftaran tidak ditemukan</h2>
                    <p class="text-muted mb-0">
                        Pastikan NIK dan tanggal lahir sama dengan data saat mendaftar.
                    </p>
                </div>
            @else
                <div class="public-side-card h-100 d-flex flex-column justify-content-center">
                    <span class="public-side-icon">
                        <i class="bi bi-shield-check"></i>
                    </span>

                    <h2>Status pendaftaran Anda</h2>

                    <p class="text-muted mb-3">
                        Setelah formulir dikirim, status awal adalah
                        <strong>menunggu verifikasi</strong>. Petugas akan menerima atau menolak
                        pendaftaran, lalu mengonversinya menjadi nomor antrean saat Anda hadir.
                    </p>

                    <div class="d-flex flex-wrap gap-2">
                        <span class="badge bg-warning text-dark">Menunggu Verifikasi</span>
                        <span class="badge bg-info text-dark">Diterima</span>
                        <span class="badge bg-success">Hadir</span>
                        <span class="badge bg-danger">Ditolak</span>
                    </div>
                </div>
            @endif

        </div>

    </div>

@endsection
