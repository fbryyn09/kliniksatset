@extends('layouts.app')

@section('content')
    <div class="container-fluid py-4">

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle me-2"></i>
                {{ session('success') }}

                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-circle me-2"></i>
                {{ session('error') }}

                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold mb-1">Detail Kunjungan Pasien</h4>
                <p class="text-muted mb-0">Informasi pasien dan kunjungan pemeriksaan.</p>
            </div>

            <a href="{{ route('dokter.antrean') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Antrean
            </a>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0 fw-semibold">
                    <i class="bi bi-person-circle me-2"></i>Identitas Pasien
                </h5>
            </div>

            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <small class="text-muted">Nomor Rekam Medis</small>
                        <div class="fw-semibold">{{ $kunjungan->pasien->nomor_rekam_medis }}</div>
                    </div>

                    <div class="col-md-6">
                        <small class="text-muted">Nama Pasien</small>
                        <div class="fw-semibold">{{ $kunjungan->pasien->nama_pasien }}</div>
                    </div>

                    <div class="col-md-6">
                        <small class="text-muted">NIK</small>
                        <div>{{ $kunjungan->pasien->nik ?? '-' }}</div>
                    </div>

                    <div class="col-md-6">
                        <small class="text-muted">Tanggal Lahir</small>
                        <div>
                            {{ $kunjungan->pasien->tanggal_lahir ? $kunjungan->pasien->tanggal_lahir->format('d-m-Y') : '-' }}
                        </div>
                    </div>

                    <div class="col-md-6">
                        <small class="text-muted">Jenis Kelamin</small>
                        <div>
                            {{ $kunjungan->pasien->jenis_kelamin == 'L' ? 'Laki-laki' : ($kunjungan->pasien->jenis_kelamin == 'P' ? 'Perempuan' : '-') }}
                        </div>
                    </div>

                    <div class="col-md-6">
                        <small class="text-muted">Nomor Telepon</small>
                        <div>{{ $kunjungan->pasien->nomor_telepon ?? '-' }}</div>
                    </div>

                    <div class="col-12">
                        <small class="text-muted">Alamat</small>
                        <div>{{ $kunjungan->pasien->alamat ?? '-' }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0 fw-semibold">
                    <i class="bi bi-clipboard2-pulse me-2 text-primary"></i>
                    Informasi Kunjungan
                </h5>
            </div>

            <div class="card-body p-4">
                <div class="row g-4">

                    <div class="col-md-4">
                        <div class="p-3 bg-light rounded h-100">
                            <small class="text-muted d-block mb-2">Nomor Antrean</small>
                            <div class="fw-bold fs-4 text-primary">
                                {{ $kunjungan->nomor_antrean }}
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="p-3 bg-light rounded h-100">
                            <small class="text-muted d-block mb-2">Tanggal Kunjungan</small>
                            <div class="fw-semibold">
                                <i class="bi bi-calendar3 me-2 text-secondary"></i>
                                {{ $kunjungan->tanggal_kunjungan->format('d-m-Y') }}
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="p-3 bg-light rounded h-100">
                            <small class="text-muted d-block mb-2">Status Kunjungan</small>
                            <span class="badge {{ \App\Enums\StatusKunjungan::badgeFor($kunjungan->status_kunjungan) }} px-3 py-2">
                                {{ \App\Enums\StatusKunjungan::labelFor($kunjungan->status_kunjungan) }}
                            </span>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="p-3 border rounded h-100">
                            <small class="text-muted d-block mb-2">Dokter Pemeriksa</small>
                            <div class="fw-semibold">
                                <i class="bi bi-person-badge me-2 text-primary"></i>
                                {{ $kunjungan->dokter->pengguna->nama_pengguna ?? '-' }}
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="p-3 border rounded h-100">
                            <small class="text-muted d-block mb-2">Asal Pendaftaran</small>
                            <div class="fw-semibold">
                                <i class="bi bi-clipboard-check me-2 text-primary"></i>
                                {{ ucfirst($kunjungan->asal_pendaftaran) }}
                            </div>
                        </div>
                    </div>

                    <div class="col-12">
                        <div class="p-3 border rounded">
                            <small class="text-muted d-block mb-2">Keluhan Awal Pasien</small>
                            <div class="text-dark">
                                {{ $kunjungan->keluhan_awal ?: 'Tidak ada keluhan yang dicatat.' }}
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        @if ($kunjungan->rekamMedis)
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0 fw-semibold">
                        <i class="bi bi-clipboard2-check text-success me-2"></i>
                        Hasil Pemeriksaan Medis
                    </h5>
                </div>

                <div class="card-body p-4">

                    <div class="mb-4">
                        <small class="text-muted d-block mb-2">Keluhan Pasien</small>
                        <div class="p-3 bg-light rounded">
                            {{ $kunjungan->rekamMedis->keluhan }}
                        </div>
                    </div>

                    <h6 class="fw-bold mb-3">Tanda-Tanda Vital</h6>

                    <div class="row g-3 mb-4">
                        <div class="col-md-3">
                            <div class="p-3 bg-light rounded h-100">
                                <small class="text-muted d-block mb-2">Berat Badan</small>
                                <div class="fw-bold">
                                    {{ $kunjungan->rekamMedis->berat_badan !== null ? $kunjungan->rekamMedis->berat_badan . ' kg' : '-' }}
                                </div>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="p-3 bg-light rounded h-100">
                                <small class="text-muted d-block mb-2">Tinggi Badan</small>
                                <div class="fw-bold">
                                    {{ $kunjungan->rekamMedis->tinggi_badan !== null ? $kunjungan->rekamMedis->tinggi_badan . ' cm' : '-' }}
                                </div>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="p-3 bg-light rounded h-100">
                                <small class="text-muted d-block mb-2">Suhu Tubuh</small>
                                <div class="fw-bold">
                                    {{ $kunjungan->rekamMedis->suhu_tubuh !== null ? $kunjungan->rekamMedis->suhu_tubuh . ' °C' : '-' }}
                                </div>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="p-3 bg-light rounded h-100">
                                <small class="text-muted d-block mb-2">Tekanan Darah</small>
                                <div class="fw-bold">
                                    {{ $kunjungan->rekamMedis->tekanan_darah ?: '-' }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <small class="text-muted d-block mb-2">Hasil Pemeriksaan</small>
                        <div class="p-3 border rounded">
                            {{ $kunjungan->rekamMedis->hasil_pemeriksaan }}
                        </div>
                    </div>

                    <div class="mb-4">
                        <small class="text-muted d-block mb-2">Diagnosis</small>
                        <div class="p-3 bg-light rounded fw-semibold">
                            {{ $kunjungan->rekamMedis->diagnosis }}
                        </div>
                    </div>

                    <div>
                        <small class="text-muted d-block mb-2">Catatan Dokter</small>
                        <div class="p-3 border rounded">
                            {{ $kunjungan->rekamMedis->catatan_dokter ?: '-' }}
                        </div>
                    </div>

                    <div class="mt-4 text-muted small">
                        <i class="bi bi-clock me-1"></i>
                        Pemeriksaan disimpan pada:
                        {{ $kunjungan->rekamMedis->created_at->format('d-m-Y H:i') }}
                    </div>

                </div>
            </div>
        @endif

        @if ($kunjungan->resep)
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-semibold">
                        <i class="bi bi-capsule me-2 text-primary"></i>
                        Resep Obat
                    </h5>

                    <span class="badge {{ \App\Enums\StatusResep::badgeFor($kunjungan->resep->status_resep) }}">
                        {{ \App\Enums\StatusResep::labelFor($kunjungan->resep->status_resep) }}
                    </span>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Obat</th>
                                    <th class="text-center">Jumlah</th>
                                    <th>Dosis</th>
                                    <th>Aturan Pakai</th>
                                    <th class="text-end pe-4">Subtotal</th>
                                </tr>
                            </thead>

                            <tbody>
                                @forelse ($kunjungan->resep->detailResep as $detail)
                                    <tr>
                                        <td class="ps-4">{{ $detail->obat?->nama_obat ?? '-' }}</td>
                                        <td class="text-center">{{ $detail->jumlah }}</td>
                                        <td>{{ $detail->dosis }}</td>
                                        <td>{{ $detail->aturan_pakai }}</td>
                                        <td class="text-end pe-4">
                                            Rp {{ number_format($detail->jumlah * (float) $detail->harga_satuan, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">
                                            Resep belum memiliki item obat.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>

                            @if ($kunjungan->resep->detailResep->isNotEmpty())
                                <tfoot>
                                    <tr>
                                        <th colspan="4" class="text-end">Total Biaya Obat</th>
                                        <th class="text-end pe-4">
                                            Rp {{ number_format($kunjungan->resep->totalBiaya(), 0, ',', '.') }}
                                        </th>
                                    </tr>
                                </tfoot>
                            @endif
                        </table>
                    </div>
                </div>
            </div>
        @elseif ($kunjungan->rekamMedis && ! in_array($kunjungan->status_kunjungan, [
            \App\Enums\StatusKunjungan::Batal->value,
            \App\Enums\StatusKunjungan::TidakHadir->value,
        ], true))
            <div class="alert alert-info d-flex justify-content-between align-items-center">
                <span>
                    <i class="bi bi-info-circle me-1"></i>
                    Resep belum dibuat untuk kunjungan ini.
                </span>

                <a href="{{ route('dokter.resep.create', $kunjungan->id) }}" class="btn btn-sm btn-primary">
                    <i class="bi bi-plus-circle me-1"></i> Buat Resep
                </a>
            </div>
        @endif

        @if ($kunjungan->tagihan)
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-semibold">
                        <i class="bi bi-receipt me-2 text-primary"></i>
                        Tagihan
                    </h5>

                    <span class="badge {{ \App\Enums\StatusTagihan::badgeFor($kunjungan->tagihan->status_tagihan) }}">
                        {{ \App\Enums\StatusTagihan::labelFor($kunjungan->tagihan->status_tagihan) }}
                    </span>
                </div>

                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <small class="text-muted d-block mb-1">Nomor Tagihan</small>
                            <div class="fw-semibold">{{ $kunjungan->tagihan->nomor_tagihan }}</div>
                        </div>

                        <div class="col-md-4">
                            <small class="text-muted d-block mb-1">Total Tagihan</small>
                            <div class="fw-bold">
                                Rp {{ number_format((float) $kunjungan->tagihan->total_tagihan, 0, ',', '.') }}
                            </div>
                        </div>

                        <div class="col-md-4">
                            <small class="text-muted d-block mb-1">Sisa Tagihan</small>
                            <div class="fw-bold text-danger">
                                Rp {{ number_format($kunjungan->tagihan->sisaTagihan(), 0, ',', '.') }}
                            </div>
                        </div>
                    </div>

                    <a href="{{ route('tagihan.show', $kunjungan->tagihan->id) }}"
                        class="btn btn-sm btn-outline-primary mt-3">
                        <i class="bi bi-eye me-1"></i> Lihat Detail Tagihan
                    </a>
                </div>
            </div>
        @endif

        <div class="d-flex flex-wrap justify-content-end gap-2">
            @if (in_array($kunjungan->status_kunjungan, \App\Enums\StatusKunjungan::aktif(), true))
                @if (! $kunjungan->rekamMedis)
                    <a href="{{ route('dokter.pemeriksaan.create', $kunjungan->id) }}" class="btn btn-primary">
                        <i class="bi bi-clipboard2-plus me-1"></i>
                        Mulai Pemeriksaan
                    </a>
                @endif

                @if ($kunjungan->rekamMedis && ! $kunjungan->resep)
                    <a href="{{ route('dokter.resep.create', $kunjungan->id) }}" class="btn btn-outline-primary">
                        <i class="bi bi-capsule me-1"></i>
                        Buat Resep
                    </a>
                @endif

                <form action="{{ route('dokter.kunjungan.selesai', $kunjungan->id) }}" method="POST"
                    onsubmit="return confirm('Selesaikan pemeriksaan pasien ini?')">
                    @csrf
                    @method('PATCH')

                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-check2-circle me-1"></i>
                        Selesai Pemeriksaan
                    </button>
                </form>
            @elseif ($kunjungan->status_kunjungan === \App\Enums\StatusKunjungan::Selesai->value)
                @if (! $kunjungan->rekamMedis)
                    <a href="{{ route('dokter.pemeriksaan.create', $kunjungan->id) }}" class="btn btn-primary">
                        <i class="bi bi-clipboard2-plus me-1"></i>
                        Lengkapi Rekam Medis
                    </a>
                @elseif (! $kunjungan->resep)
                    <a href="{{ route('dokter.resep.create', $kunjungan->id) }}" class="btn btn-outline-primary">
                        <i class="bi bi-capsule me-1"></i>
                        Buat Resep
                    </a>
                @endif

                <span class="badge bg-success px-3 py-2">
                    <i class="bi bi-check-circle me-1"></i>
                    Pemeriksaan Selesai
                </span>
            @endif
        </div>

    </div>
@endsection
