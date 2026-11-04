@extends('layouts.app')

@section('content')
    <div class="container-fluid">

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

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
                <h4 class="fw-bold mb-1">Detail Kunjungan</h4>
                <p class="text-muted mb-0">Informasi lengkap pendaftaran kunjungan pasien.</p>
            </div>

            <div class="d-flex gap-2">
                <a href="{{ route('kunjungan.tiket', $kunjungan->id) }}" target="_blank"
                    class="btn btn-outline-secondary">
                    <i class="bi bi-printer me-1"></i> Cetak Tiket
                </a>

                <a href="{{ route('kunjungan.index') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i> Kembali
                </a>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <div class="row g-4">

                    <div class="col-md-3">
                        <div class="text-muted small mb-1">Nomor Antrean</div>
                        <h3 class="fw-bold text-primary mb-0">
                            {{ $kunjungan->nomor_antrean }}
                        </h3>
                    </div>

                    <div class="col-md-3">
                        <div class="text-muted small mb-1">Status Kunjungan</div>
                        <span class="badge {{ \App\Enums\StatusKunjungan::badgeFor($kunjungan->status_kunjungan) }} fs-6">
                            {{ \App\Enums\StatusKunjungan::labelFor($kunjungan->status_kunjungan) }}
                        </span>
                    </div>

                    <div class="col-md-3">
                        <div class="text-muted small mb-1">Tanggal Kunjungan</div>
                        <div class="fw-semibold">
                            {{ $kunjungan->tanggal_kunjungan->format('d-m-Y') }}
                        </div>
                    </div>

                    <div class="col-md-3">
                        <div class="text-muted small mb-1">Asal Pendaftaran</div>
                        <div class="fw-semibold">
                            {{ ucfirst($kunjungan->asal_pendaftaran) }}
                        </div>
                    </div>

                </div>

                <hr class="my-4">

                <div class="row g-4">
                    <div class="col-6 col-md-3">
                        <div class="text-muted small mb-1">Waktu Daftar</div>
                        <div class="fw-semibold">
                            {{ $kunjungan->waktu_daftar?->format('d-m-Y H:i') ?? '-' }}
                        </div>
                    </div>

                    <div class="col-6 col-md-3">
                        <div class="text-muted small mb-1">Waktu Dipanggil</div>
                        <div class="fw-semibold">
                            {{ $kunjungan->waktu_dipanggil?->format('d-m-Y H:i') ?? '-' }}
                        </div>
                    </div>

                    <div class="col-6 col-md-3">
                        <div class="text-muted small mb-1">Waktu Selesai</div>
                        <div class="fw-semibold">
                            {{ $kunjungan->waktu_selesai?->format('d-m-Y H:i') ?? '-' }}
                        </div>
                    </div>

                    <div class="col-6 col-md-3">
                        <div class="text-muted small mb-1">Terakhir Diperbarui</div>
                        <div class="fw-semibold">
                            {{ $kunjungan->updated_at?->format('d-m-Y H:i') ?? '-' }}
                        </div>
                    </div>
                </div>

                @if ($kunjungan->alasan_batal)
                    <div class="alert alert-danger mt-4 mb-0">
                        <strong>Alasan pembatalan:</strong>
                        {{ $kunjungan->alasan_batal }}
                    </div>
                @endif
            </div>
        </div>

        @if (in_array($kunjungan->status_kunjungan, [
            \App\Enums\StatusKunjungan::Menunggu->value,
            \App\Enums\StatusKunjungan::Dipanggil->value,
        ], true))
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body d-flex flex-wrap gap-2 align-items-center">
                    <span class="text-muted me-2">Tindakan:</span>

                    @if ($kunjungan->status_kunjungan === \App\Enums\StatusKunjungan::Menunggu->value)
                        <form action="{{ route('kunjungan.status', $kunjungan->id) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="dipanggil">

                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-megaphone me-1"></i> Panggil Pasien
                            </button>
                        </form>
                    @endif

                    <form action="{{ route('kunjungan.status', $kunjungan->id) }}" method="POST"
                        onsubmit="return confirm('Tandai pasien ini sebagai tidak hadir?')">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="tidak_hadir">

                        <button type="submit" class="btn btn-outline-warning">
                            Tidak Hadir
                        </button>
                    </form>

                    <form action="{{ route('kunjungan.status', $kunjungan->id) }}" method="POST" class="form-batal">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="batal">
                        <input type="hidden" name="alasan_batal" class="input-alasan">

                        <button type="submit" class="btn btn-outline-danger">
                            Batalkan Kunjungan
                        </button>
                    </form>
                </div>
            </div>
        @endif

        <div class="row g-4">

            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white py-3">
                        <h5 class="fw-bold mb-0">
                            <i class="bi bi-person-circle me-2 text-primary"></i>
                            Identitas Pasien
                        </h5>
                    </div>

                    <div class="card-body">
                        <table class="table table-borderless mb-0">
                            <tr>
                                <th width="40%">Nomor Rekam Medis</th>
                                <td>{{ $kunjungan->pasien->nomor_rekam_medis }}</td>
                            </tr>
                            <tr>
                                <th>NIK</th>
                                <td>{{ $kunjungan->pasien->nik ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th>Nama Pasien</th>
                                <td>{{ $kunjungan->pasien->nama_pasien }}</td>
                            </tr>
                            <tr>
                                <th>Tanggal Lahir</th>
                                <td>
                                    {{ $kunjungan->pasien->tanggal_lahir?->format('d-m-Y') ?? '-' }}
                                </td>
                            </tr>
                            <tr>
                                <th>Jenis Kelamin</th>
                                <td>
                                    {{ $kunjungan->pasien->jenis_kelamin == 'L' ? 'Laki-laki' : ($kunjungan->pasien->jenis_kelamin == 'P' ? 'Perempuan' : '-') }}
                                </td>
                            </tr>
                            <tr>
                                <th>Nomor Telepon</th>
                                <td>{{ $kunjungan->pasien->nomor_telepon ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th>Alamat</th>
                                <td>{{ $kunjungan->pasien->alamat ?? '-' }}</td>
                            </tr>
                        </table>

                        <a href="{{ route('pasien.show', $kunjungan->pasien->id) }}"
                            class="btn btn-sm btn-outline-primary mt-3">
                            Lihat Profil Pasien
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white py-3">
                        <h5 class="fw-bold mb-0">
                            <i class="bi bi-person-badge me-2 text-primary"></i>
                            Informasi Dokter
                        </h5>
                    </div>

                    <div class="card-body">
                        <table class="table table-borderless mb-0">
                            <tr>
                                <th width="40%">Nama Dokter</th>
                                <td>
                                    {{ $kunjungan->dokter?->pengguna?->nama_pengguna ?? 'Belum ditentukan' }}
                                </td>
                            </tr>
                            <tr>
                                <th>Spesialisasi</th>
                                <td>{{ $kunjungan->dokter?->spesialisasi ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th>Nomor Telepon</th>
                                <td>{{ $kunjungan->dokter?->nomor_telepon ?? '-' }}</td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>

        </div>

        <div class="card border-0 shadow-sm mt-4">
            <div class="card-header bg-white py-3">
                <h5 class="fw-bold mb-0">
                    <i class="bi bi-chat-left-text me-2 text-primary"></i>
                    Keluhan Awal
                </h5>
            </div>

            <div class="card-body">
                {{ $kunjungan->keluhan_awal ?: 'Belum ada keluhan yang dicatat.' }}
            </div>
        </div>

        @if ($kunjungan->rekamMedis)
            <div class="card border-0 shadow-sm mt-4">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0">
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
                        <div class="col-6 col-md-3">
                            <div class="p-3 bg-light rounded h-100">
                                <small class="text-muted d-block mb-2">Berat Badan</small>
                                <div class="fw-bold">
                                    {{ $kunjungan->rekamMedis->berat_badan !== null ? $kunjungan->rekamMedis->berat_badan.' kg' : '-' }}
                                </div>
                            </div>
                        </div>

                        <div class="col-6 col-md-3">
                            <div class="p-3 bg-light rounded h-100">
                                <small class="text-muted d-block mb-2">Tinggi Badan</small>
                                <div class="fw-bold">
                                    {{ $kunjungan->rekamMedis->tinggi_badan !== null ? $kunjungan->rekamMedis->tinggi_badan.' cm' : '-' }}
                                </div>
                            </div>
                        </div>

                        <div class="col-6 col-md-3">
                            <div class="p-3 bg-light rounded h-100">
                                <small class="text-muted d-block mb-2">Suhu Tubuh</small>
                                <div class="fw-bold">
                                    {{ $kunjungan->rekamMedis->suhu_tubuh !== null ? $kunjungan->rekamMedis->suhu_tubuh.' °C' : '-' }}
                                </div>
                            </div>
                        </div>

                        <div class="col-6 col-md-3">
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
        @elseif ($kunjungan->status_kunjungan === \App\Enums\StatusKunjungan::Selesai->value)
            <div class="alert alert-warning mt-4">
                Kunjungan sudah berstatus selesai, tetapi rekam medis belum tersedia.
            </div>
        @else
            <div class="alert alert-info mt-4">
                Rekam medis akan muncul setelah dokter menyimpan hasil pemeriksaan.
            </div>
        @endif

        @if ($kunjungan->resep)
            <div class="card border-0 shadow-sm mt-4">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0">
                        <i class="bi bi-capsule me-2 text-primary"></i>
                        Resep Obat
                    </h5>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Obat</th>
                                    <th>Jumlah</th>
                                    <th>Dosis</th>
                                    <th>Aturan Pakai</th>
                                    <th class="text-end pe-4">Subtotal</th>
                                </tr>
                            </thead>

                            <tbody>
                                @forelse ($kunjungan->resep->detailResep as $detail)
                                    <tr>
                                        <td class="ps-4">{{ $detail->obat?->nama_obat ?? '-' }}</td>
                                        <td>{{ $detail->jumlah }}</td>
                                        <td>{{ $detail->dosis }}</td>
                                        <td>{{ $detail->aturan_pakai }}</td>
                                        <td class="text-end pe-4">
                                            Rp {{ number_format($detail->jumlah * $detail->harga_satuan, 0, ',', '.') }}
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
                        </table>
                    </div>
                </div>
            </div>
        @endif

        @if ($kunjungan->tagihan)
            <div class="card border-0 shadow-sm mt-4">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0">
                        <i class="bi bi-receipt me-2 text-primary"></i>
                        Tagihan
                    </h5>

                    <span class="badge bg-secondary">
                        {{ ucfirst(str_replace('_', ' ', $kunjungan->tagihan->status_tagihan)) }}
                    </span>
                </div>

                <div class="card-body">
                    <table class="table table-borderless mb-0">
                        <tr>
                            <th width="60%">Biaya Pemeriksaan</th>
                            <td class="text-end">Rp {{ number_format($kunjungan->tagihan->biaya_pemeriksaan, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <th>Biaya Obat</th>
                            <td class="text-end">Rp {{ number_format($kunjungan->tagihan->biaya_obat, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <th>Biaya Tindakan</th>
                            <td class="text-end">Rp {{ number_format($kunjungan->tagihan->biaya_tindakan, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <th>Biaya Lainnya</th>
                            <td class="text-end">Rp {{ number_format($kunjungan->tagihan->biaya_lainnya, 0, ',', '.') }}</td>
                        </tr>
                        <tr class="border-top">
                            <th class="fs-5">Total Tagihan</th>
                            <td class="text-end fs-5 fw-bold">
                                Rp {{ number_format($kunjungan->tagihan->total_tagihan, 0, ',', '.') }}
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        @endif

    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.form-batal').forEach(function(form) {
                form.addEventListener('submit', function(event) {
                    const alasan = window.prompt('Alasan pembatalan kunjungan:');

                    if (alasan === null) {
                        event.preventDefault();

                        return;
                    }

                    if (alasan.trim() === '') {
                        event.preventDefault();
                        window.alert('Alasan pembatalan wajib diisi.');

                        return;
                    }

                    form.querySelector('.input-alasan').value = alasan.trim();
                });
            });
        });
    </script>
@endpush
