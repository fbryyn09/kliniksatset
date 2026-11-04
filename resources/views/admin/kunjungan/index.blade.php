@extends('layouts.app')

@section('title', 'Pendaftaran Kunjungan')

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

        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
            <div>
                <h4 class="fw-bold mb-1">Pendaftaran Kunjungan</h4>
                <p class="text-muted mb-0">
                    Kelola pendaftaran dan antrean kunjungan pasien klinik.
                </p>
            </div>

            <div class="mt-3 mt-md-0">
                <a href="{{ route('kunjungan.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-circle me-1"></i>
                    Daftarkan Pasien
                </a>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <form action="{{ route('kunjungan.index') }}" method="GET" class="row g-2 align-items-end">
                    <div class="col-12 col-lg-3">
                        <label for="q" class="form-label small text-muted mb-1">Cari Pasien</label>
                        <input type="text" name="q" id="q" class="form-control"
                            value="{{ $filter['q'] ?? '' }}"
                            placeholder="Nama, NIK, atau nomor RM">
                    </div>

                    <div class="col-6 col-lg-2">
                        <label for="tanggal" class="form-label small text-muted mb-1">Tanggal</label>
                        <input type="date" name="tanggal" id="tanggal" class="form-control"
                            value="{{ $filter['tanggal'] ?? '' }}">
                    </div>

                    <div class="col-6 col-lg-2">
                        <label for="dokter_id" class="form-label small text-muted mb-1">Dokter</label>
                        <select name="dokter_id" id="dokter_id" class="form-select">
                            <option value="">Semua dokter</option>

                            @foreach ($dokter as $item)
                                <option value="{{ $item->id }}" @selected(($filter['dokter_id'] ?? null) == $item->id)>
                                    {{ $item->pengguna?->nama_pengguna ?? 'Dokter #'.$item->id }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-6 col-lg-2">
                        <label for="status" class="form-label small text-muted mb-1">Status</label>
                        <select name="status" id="status" class="form-select">
                            <option value="">Semua status</option>

                            @foreach ($statusOptions as $value => $label)
                                <option value="{{ $value }}" @selected(($filter['status'] ?? null) === $value)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-6 col-lg-3 d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-funnel me-1"></i> Filter
                        </button>

                        <a href="{{ route('kunjungan.index') }}" class="btn btn-outline-secondary">
                            Reset
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm">

            <div class="card-header bg-white py-3 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
                <div>
                    <h6 class="fw-bold mb-1">Daftar Kunjungan Pasien</h6>
                    <small class="text-muted">
                        Data pendaftaran dan antrean pasien
                    </small>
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
                                <th class="ps-3">No.</th>
                                <th>Nomor Antrean</th>
                                <th>Nama Pasien</th>
                                <th>Dokter</th>
                                <th>Tanggal Kunjungan</th>
                                <th>Asal Pendaftaran</th>
                                <th>Status</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse ($kunjungan as $item)
                                <tr>
                                    <td class="ps-3">
                                        {{ $kunjungan->firstItem() + $loop->index }}
                                    </td>

                                    <td>
                                        <span class="badge bg-primary-subtle text-primary fs-6">
                                            {{ $item->nomor_antrean }}
                                        </span>
                                    </td>

                                    <td>
                                        <div class="fw-semibold">
                                            {{ $item->pasien->nama_pasien }}
                                        </div>
                                        <small class="text-muted">
                                            {{ $item->pasien->nomor_rekam_medis }}
                                        </small>
                                    </td>

                                    <td>
                                        {{ $item->dokter?->pengguna?->nama_pengguna ?? '-' }}
                                    </td>

                                    <td>
                                        <div>
                                            {{ $item->tanggal_kunjungan->format('d-m-Y') }}
                                        </div>

                                        @if ($item->waktu_daftar)
                                            <small class="text-muted">
                                                Daftar: {{ $item->waktu_daftar->format('H:i') }}
                                            </small>
                                        @endif
                                    </td>

                                    <td>
                                        {{ ucfirst($item->asal_pendaftaran) }}
                                    </td>

                                    <td>
                                        <span class="badge {{ \App\Enums\StatusKunjungan::badgeFor($item->status_kunjungan) }}">
                                            {{ \App\Enums\StatusKunjungan::labelFor($item->status_kunjungan) }}
                                        </span>

                                        @if ($item->status_kunjungan === \App\Enums\StatusKunjungan::Batal->value && $item->alasan_batal)
                                            <div class="small text-muted mt-1" style="max-width: 180px;">
                                                {{ $item->alasan_batal }}
                                            </div>
                                        @endif
                                    </td>

                                    <td class="text-center">
                                        <div class="d-flex flex-wrap gap-1 justify-content-center">
                                            <a href="{{ route('kunjungan.show', $item->id) }}"
                                                class="btn btn-sm btn-info text-white">
                                                <i class="bi bi-eye me-1"></i>
                                                Detail
                                            </a>

                                            <a href="{{ route('kunjungan.tiket', $item->id) }}"
                                                target="_blank"
                                                class="btn btn-sm btn-outline-secondary">
                                                <i class="bi bi-printer"></i>
                                            </a>

                                            @if ($item->status_kunjungan === \App\Enums\StatusKunjungan::Menunggu->value)
                                                <form action="{{ route('kunjungan.status', $item->id) }}" method="POST">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="status" value="dipanggil">

                                                    <button type="submit" class="btn btn-sm btn-primary">
                                                        <i class="bi bi-megaphone me-1"></i>
                                                        Panggil
                                                    </button>
                                                </form>
                                            @endif

                                            @if (in_array($item->status_kunjungan, [
                                                \App\Enums\StatusKunjungan::Menunggu->value,
                                                \App\Enums\StatusKunjungan::Dipanggil->value,
                                            ], true))
                                                <form action="{{ route('kunjungan.status', $item->id) }}" method="POST"
                                                    onsubmit="return confirm('Tandai pasien ini sebagai tidak hadir?')">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="status" value="tidak_hadir">

                                                    <button type="submit" class="btn btn-sm btn-outline-warning">
                                                        Tidak Hadir
                                                    </button>
                                                </form>

                                                <form action="{{ route('kunjungan.status', $item->id) }}" method="POST"
                                                    class="form-batal">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="status" value="batal">
                                                    <input type="hidden" name="alasan_batal" class="input-alasan">

                                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                                        Batal
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center py-5">
                                        <i class="bi bi-calendar2-x fs-1 text-muted"></i>

                                        <p class="text-muted mt-2 mb-0">
                                            Tidak ada data kunjungan yang cocok.
                                        </p>

                                        <small class="text-muted">
                                            Ubah filter atau daftarkan pasien untuk membuat kunjungan baru.
                                        </small>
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
