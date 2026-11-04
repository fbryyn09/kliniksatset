@extends('layouts.app')

@section('title', 'Detail Pasien')

@section('content')

    {{-- Header Halaman --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Detail Pasien</h4>
            <p class="text-muted mb-0">
                Informasi lengkap data identitas pasien klinik.
            </p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('pasien.index') }}" class="btn btn-outline-secondary px-3">
                <i class="bi bi-arrow-left me-2"></i>Kembali
            </a>

            @if ($pasien->nik)
                <a href="{{ route('kunjungan.create', ['nik' => $pasien->nik]) }}" class="btn btn-success px-3">
                    <i class="bi bi-calendar-plus me-2"></i>Daftarkan Kunjungan
                </a>
            @endif

            <a href="{{ route('pasien.edit', $pasien->id) }}" class="btn btn-primary px-3">
                <i class="bi bi-pencil-square me-2"></i>Edit Pasien
            </a>
        </div>
    </div>

    {{-- Profil Utama --}}
    <div class="card border-0 shadow-sm mb-4 overflow-hidden">
        <div style="height: 6px; background: #3457D5;"></div>

        <div class="card-body p-4">
            <div class="d-flex flex-wrap align-items-center gap-4">

                <div class="rounded-4 d-flex align-items-center justify-content-center flex-shrink-0"
                    style="width: 88px; height: 88px; background: #EEF2FF; color: #3457D5;">
                    <i class="bi bi-person-fill" style="font-size: 42px;"></i>
                </div>

                <div class="flex-grow-1">
                    <div class="text-muted small fw-semibold mb-2">
                        PROFIL PASIEN
                    </div>

                    <h3 class="fw-bold mb-2">
                        {{ $pasien->nama_pasien }}
                    </h3>

                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <span class="text-muted small">
                            <i class="bi bi-card-heading me-1"></i>
                            No. Rekam Medis
                        </span>

                        <span class="fw-semibold text-primary">
                            {{ $pasien->nomor_rekam_medis }}
                        </span>
                    </div>
                </div>

            </div>
        </div>
    </div>

    {{-- Informasi Pasien --}}
    <div class="row g-4">

        {{-- Identitas --}}
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm h-100">

                <div class="card-header bg-white border-0 px-4 pt-4 pb-2">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-3 d-flex align-items-center justify-content-center"
                            style="width: 42px; height: 42px; background: #EEF2FF; color: #3457D5;">
                            <i class="bi bi-person-vcard fs-5"></i>
                        </div>

                        <div>
                            <h6 class="fw-bold mb-1">Informasi Identitas</h6>
                            <small class="text-muted">Data pribadi pasien</small>
                        </div>
                    </div>
                </div>

                <div class="card-body p-4">
                    <div class="row g-4">

                        <div class="col-md-6">
                            <small class="text-muted d-block mb-2">NIK</small>
                            <div class="fw-semibold">
                                {{ $pasien->nik ?? '-' }}
                            </div>
                        </div>

                        <div class="col-md-6">
                            <small class="text-muted d-block mb-2">Nama Lengkap</small>
                            <div class="fw-semibold">
                                {{ $pasien->nama_pasien }}
                            </div>
                        </div>

                        <div class="col-md-6">
                            <small class="text-muted d-block mb-2">Tanggal Lahir</small>
                            <div class="fw-semibold">
                                {{ $pasien->tanggal_lahir ? \Carbon\Carbon::parse($pasien->tanggal_lahir)->format('d F Y') : '-' }}
                            </div>
                        </div>

                        <div class="col-md-6">
                            <small class="text-muted d-block mb-2">Jenis Kelamin</small>
                            <div class="fw-semibold">
                                {{ $pasien->jenis_kelamin === 'L' ? 'Laki-laki' : ($pasien->jenis_kelamin === 'P' ? 'Perempuan' : '-') }}
                            </div>
                        </div>

                        <div class="col-md-6">
                            <small class="text-muted d-block mb-2">Usia</small>
                            <div class="fw-semibold">
                                {{ $pasien->tanggal_lahir ? \Carbon\Carbon::parse($pasien->tanggal_lahir)->age . ' tahun' : '-' }}
                            </div>
                        </div>

                        <div class="col-md-6">
                            <small class="text-muted d-block mb-2">Pekerjaan</small>
                            <div class="fw-semibold">
                                {{ $pasien->pekerjaan ?? '-' }}
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>

        {{-- Kontak --}}
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm h-100">

                <div class="card-header bg-white border-0 px-4 pt-4 pb-2">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-3 d-flex align-items-center justify-content-center"
                            style="width: 42px; height: 42px; background: #EAF8F0; color: #198754;">
                            <i class="bi bi-telephone fs-5"></i>
                        </div>

                        <div>
                            <h6 class="fw-bold mb-1">Informasi Kontak</h6>
                            <small class="text-muted">Informasi komunikasi pasien</small>
                        </div>
                    </div>
                </div>

                <div class="card-body p-4">

                    <div class="mb-4">
                        <small class="text-muted d-block mb-2">
                            Nomor Telepon
                        </small>

                        <div class="fw-semibold">
                            <i class="bi bi-phone me-2 text-success"></i>
                            {{ $pasien->nomor_telepon ?? '-' }}
                        </div>
                    </div>

                    <hr class="border-light">

                    <div class="mt-4">
                        <small class="text-muted d-block mb-2">
                            Alamat Lengkap
                        </small>

                        <div class="fw-semibold" style="line-height: 1.8;">
                            <i class="bi bi-geo-alt me-2 text-success"></i>
                            {{ $pasien->alamat ?? '-' }}
                        </div>
                    </div>

                </div>
            </div>
        </div>

    </div>

    {{-- Riwayat Kunjungan --}}
    <div class="card border-0 shadow-sm mt-4">
        <div class="card-header bg-white border-0 px-4 pt-4 pb-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-3 d-flex align-items-center justify-content-center"
                    style="width: 42px; height: 42px; background: #EEF2FF; color: #3457D5;">
                    <i class="bi bi-clock-history fs-5"></i>
                </div>

                <div>
                    <h6 class="fw-bold mb-1">Riwayat Kunjungan</h6>
                    <small class="text-muted">Kunjungan dan pemeriksaan pasien</small>
                </div>
            </div>

            <span class="badge bg-primary-subtle text-primary px-3 py-2">
                Total: {{ $kunjungan->total() }} kunjungan
            </span>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Tanggal</th>
                            <th>Antrean</th>
                            <th>Dokter</th>
                            <th>Diagnosis</th>
                            <th>Status</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($kunjungan as $item)
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-semibold">
                                        {{ $item->tanggal_kunjungan->format('d-m-Y') }}
                                    </div>
                                    <small class="text-muted">
                                        {{ $item->created_at?->format('H:i') }} WIB
                                    </small>
                                </td>

                                <td>
                                    <span class="badge bg-primary-subtle text-primary">
                                        {{ $item->nomor_antrean }}
                                    </span>
                                </td>

                                <td>
                                    {{ $item->dokter?->pengguna?->nama_pengguna ?? '-' }}
                                </td>

                                <td style="max-width: 260px;">
                                    {{ $item->rekamMedis?->diagnosis ?? '-' }}
                                </td>

                                <td>
                                    <span class="badge {{ \App\Enums\StatusKunjungan::badgeFor($item->status_kunjungan) }}">
                                        {{ \App\Enums\StatusKunjungan::labelFor($item->status_kunjungan) }}
                                    </span>
                                </td>

                                <td class="text-center">
                                    <a href="{{ route('kunjungan.show', $item->id) }}"
                                        class="btn btn-sm btn-outline-primary">
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">
                                    Pasien ini belum memiliki riwayat kunjungan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if ($kunjungan->hasPages())
            <div class="card-footer bg-white">
                {{ $kunjungan->links() }}
            </div>
        @endif
    </div>

    {{-- Informasi Pencatatan --}}
    <div class="card border-0 shadow-sm mt-4">
        <div class="card-body p-4">

            <div class="d-flex align-items-center gap-3 mb-4">
                <div class="rounded-3 d-flex align-items-center justify-content-center"
                    style="width: 42px; height: 42px; background: #FFF5E8; color: #D97706;">
                    <i class="bi bi-clock-history fs-5"></i>
                </div>

                <div>
                    <h6 class="fw-bold mb-1">Informasi Pencatatan</h6>
                    <small class="text-muted">Riwayat pencatatan data pasien</small>
                </div>
            </div>

            <div class="row g-4">

                <div class="col-md-6">
                    <small class="text-muted d-block mb-2">
                        Tanggal Terdaftar
                    </small>

                    <div class="fw-semibold">
                        {{ $pasien->created_at->format('d F Y, H:i') }}
                    </div>
                </div>

                <div class="col-md-6">
                    <small class="text-muted d-block mb-2">
                        Terakhir Diperbarui
                    </small>

                    <div class="fw-semibold">
                        {{ $pasien->updated_at->format('d F Y, H:i') }}
                    </div>
                </div>

            </div>
        </div>
    </div>

@endsection
