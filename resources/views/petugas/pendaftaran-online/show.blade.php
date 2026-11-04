@extends('layouts.app')

@section('title', 'Detail Pendaftaran Online')
@section('page-title', 'Detail Pendaftaran Online')
@section('page-subtitle', 'Verifikasi data pasien sebelum membuat kunjungan')

@section('content')

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle me-2"></i>
            {{ session('success') }}

            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-circle me-2"></i>
            {{ session('error') }}

            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            <strong>Proses belum berhasil.</strong>

            <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
        <div>
            <a href="{{ route('petugas.pendaftaran-online.index') }}"
                class="btn btn-sm btn-outline-secondary mb-3">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>

            <h4 class="fw-bold mb-1">Pendaftaran #{{ $pendaftaran->id }}</h4>
            <p class="text-muted mb-0">
                Dikirim {{ $pendaftaran->created_at?->format('d-m-Y H:i') }} oleh pasien melalui halaman publik.
            </p>
        </div>

        <span
            class="badge {{ \App\Enums\StatusPendaftaranOnline::badgeFor($pendaftaran->status_pendaftaran) }} fs-6 px-3 py-2">
            {{ \App\Enums\StatusPendaftaranOnline::labelFor($pendaftaran->status_pendaftaran) }}
        </span>
    </div>

    <div class="row g-4">

        <div class="col-xl-8">

            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-1">
                        <i class="bi bi-person-vcard me-2"></i>Identitas Pasien
                    </h6>
                </div>

                <div class="card-body">
                    <div class="row g-4">
                        <div class="col-md-6">
                            <span class="detail-label">Nama Lengkap</span>
                            <div class="detail-value">{{ $pendaftaran->nama_pasien }}</div>
                        </div>

                        <div class="col-md-6">
                            <span class="detail-label">NIK</span>
                            <div class="detail-value font-monospace">{{ $pendaftaran->nik }}</div>
                        </div>

                        <div class="col-md-6">
                            <span class="detail-label">Tanggal Lahir</span>
                            <div class="detail-value">
                                {{ $pendaftaran->tanggal_lahir?->format('d-m-Y') ?? '-' }}
                            </div>
                        </div>

                        <div class="col-md-6">
                            <span class="detail-label">Jenis Kelamin</span>
                            <div class="detail-value">
                                {{ $pendaftaran->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}
                            </div>
                        </div>

                        <div class="col-md-6">
                            <span class="detail-label">Nomor Telepon</span>
                            <div class="detail-value">{{ $pendaftaran->nomor_telepon }}</div>
                        </div>

                        <div class="col-md-6">
                            <span class="detail-label">Pasien Terdaftar</span>
                            <div class="detail-value">
                                @if ($pendaftaran->pasien)
                                    {{ $pendaftaran->pasien->nomor_rekam_medis }}
                                    <span class="badge bg-success-subtle text-success ms-1">Pasien lama</span>
                                @else
                                    <span class="text-muted">Belum terdaftar</span>
                                    <span class="badge bg-warning text-dark ms-1">Pasien baru</span>
                                @endif
                            </div>
                        </div>

                        <div class="col-12">
                            <span class="detail-label">Alamat</span>
                            <div class="detail-value">
                                {{ $pendaftaran->alamat ?: '-' }}
                            </div>
                        </div>

                        <div class="col-12">
                            <span class="detail-label">Keluhan Awal</span>
                            <div class="detail-value">
                                {{ $pendaftaran->keluhan_awal ?: '-' }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-1">
                        <i class="bi bi-calendar2-check me-2"></i>Jadwal yang Diminta
                    </h6>
                </div>

                <div class="card-body">
                    <div class="row g-4">
                        <div class="col-md-6">
                            <span class="detail-label">Dokter</span>
                            <div class="detail-value">
                                {{ $pendaftaran->dokter?->pengguna?->nama_pengguna ?? '-' }}
                            </div>
                            <small class="text-muted">
                                {{ $pendaftaran->dokter?->spesialisasi ?? 'Dokter Umum' }}
                            </small>
                        </div>

                        <div class="col-md-6">
                            <span class="detail-label">Tanggal Kunjungan</span>
                            <div class="detail-value">
                                {{ $pendaftaran->tanggal_kunjungan?->format('d F Y') }}
                            </div>
                        </div>

                        @if ($pendaftaran->alasan_penolakan)
                            <div class="col-12">
                                <div class="alert alert-danger mb-0">
                                    <strong>Alasan penolakan:</strong>
                                    {{ $pendaftaran->alasan_penolakan }}
                                </div>
                            </div>
                        @endif

                        @if ($kunjungan)
                            <div class="col-12">
                                <div class="alert alert-success mb-0 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
                                    <div>
                                        <strong>Sudah dikonversi menjadi kunjungan.</strong>
                                        <div class="small">
                                            Nomor antrean {{ $kunjungan->nomor_antrean }} &middot;
                                            Status: {{ \App\Enums\StatusKunjungan::labelFor($kunjungan->status_kunjungan) }}
                                        </div>
                                    </div>

                                    @if (auth()->user()->peran->nama_peran === 'admin')
                                        <a href="{{ route('kunjungan.show', $kunjungan->id) }}"
                                            class="btn btn-sm btn-success">
                                            <i class="bi bi-box-arrow-up-right me-1"></i> Buka Kunjungan
                                        </a>
                                    @else
                                        <span class="badge bg-success-subtle text-success">
                                            <i class="bi bi-ticket-perforated me-1"></i>
                                            Antrean {{ $kunjungan->nomor_antrean }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

        </div>

        <div class="col-xl-4">

            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0">
                        <i class="bi bi-lightning-charge me-2"></i>Tindakan Petugas
                    </h6>
                </div>

                <div class="card-body">
                    <div class="d-grid gap-2">

                        @if ($pendaftaran->status_pendaftaran === \App\Enums\StatusPendaftaranOnline::MenungguVerifikasi->value)
                            <form action="{{ route('petugas.pendaftaran-online.terima', $pendaftaran->id) }}"
                                method="POST">
                                @csrf
                                @method('PATCH')

                                <button type="submit" class="btn btn-success w-100">
                                    <i class="bi bi-check2-circle me-1"></i> Terima Pendaftaran
                                </button>
                            </form>
                        @endif

                        @if ($pendaftaran->status_pendaftaran === \App\Enums\StatusPendaftaranOnline::Diterima->value)
                            <form action="{{ route('petugas.pendaftaran-online.konversi', $pendaftaran->id) }}"
                                method="POST"
                                onsubmit="return confirm('Konversi pendaftaran ini menjadi kunjungan dan buat nomor antrean?')">
                                @csrf

                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="bi bi-ticket-perforated me-1"></i> Konversi ke Kunjungan
                                </button>
                            </form>
                        @endif

                        @if (in_array($pendaftaran->status_pendaftaran, [
                            \App\Enums\StatusPendaftaranOnline::MenungguVerifikasi->value,
                            \App\Enums\StatusPendaftaranOnline::Diterima->value,
                        ], true))
                            <form action="{{ route('petugas.pendaftaran-online.tolak', $pendaftaran->id) }}"
                                method="POST" class="form-tolak">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="alasan_penolakan" class="input-alasan">

                                <button type="submit" class="btn btn-outline-danger w-100">
                                    <i class="bi bi-x-circle me-1"></i> Tolak Pendaftaran
                                </button>
                            </form>
                        @endif

                        @if ($pendaftaran->status_pendaftaran === \App\Enums\StatusPendaftaranOnline::Hadir->value)
                            <div class="alert alert-success mb-0 text-center">
                                <i class="bi bi-check-circle me-1"></i>
                                Pasien sudah hadir dan masuk antrean.
                            </div>
                        @endif

                        @if ($pendaftaran->status_pendaftaran === \App\Enums\StatusPendaftaranOnline::Ditolak->value)
                            <div class="alert alert-danger mb-0 text-center">
                                <i class="bi bi-x-octagon me-1"></i>
                                Pendaftaran sudah ditolak.
                            </div>
                        @endif

                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0">
                        <i class="bi bi-clock-history me-2"></i>Riwayat Verifikasi
                    </h6>
                </div>

                <div class="card-body">
                    <ul class="list-unstyled timeline mb-0">
                        <li class="timeline-item">
                            <span class="timeline-dot bg-primary"></span>
                            <div>
                                <strong>Pendaftaran dikirim</strong>
                                <div class="small text-muted">
                                    {{ $pendaftaran->created_at?->format('d-m-Y H:i') }}
                                </div>
                            </div>
                        </li>

                        @if ($pendaftaran->diverifikasi_pada)
                            <li class="timeline-item">
                                <span
                                    class="timeline-dot {{ $pendaftaran->status_pendaftaran === \App\Enums\StatusPendaftaranOnline::Ditolak->value ? 'bg-danger' : 'bg-success' }}"></span>
                                <div>
                                    <strong>
                                        {{ \App\Enums\StatusPendaftaranOnline::labelFor($pendaftaran->status_pendaftaran) }}
                                    </strong>
                                    <div class="small text-muted">
                                        {{ $pendaftaran->diverifikasi_pada?->format('d-m-Y H:i') }}
                                        &middot; {{ $pendaftaran->admin?->nama_pengguna ?? 'Petugas' }}
                                    </div>
                                </div>
                            </li>
                        @endif

                        @if ($kunjungan)
                            <li class="timeline-item">
                                <span class="timeline-dot bg-info"></span>
                                <div>
                                    <strong>Konversi kunjungan</strong>
                                    <div class="small text-muted">
                                        Nomor antrean {{ $kunjungan->nomor_antrean }}
                                        &middot; {{ $kunjungan->waktu_daftar?->format('d-m-Y H:i') }}
                                    </div>
                                </div>
                            </li>
                        @endif
                    </ul>
                </div>
            </div>

        </div>

    </div>

@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.form-tolak').forEach(function(form) {
                form.addEventListener('submit', function(event) {
                    const alasan = window.prompt('Alasan penolakan pendaftaran:');

                    if (alasan === null) {
                        event.preventDefault();

                        return;
                    }

                    if (alasan.trim() === '') {
                        event.preventDefault();
                        window.alert('Alasan penolakan wajib diisi.');

                        return;
                    }

                    form.querySelector('.input-alasan').value = alasan.trim();
                });
            });
        });
    </script>
@endpush
