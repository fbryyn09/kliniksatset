@extends('layouts.app')

@section('title', 'Dashboard Dokter')

@section('content')

    <div class="mb-4">
        <h4 class="fw-bold">Dashboard Dokter</h4>
        <p class="text-muted mb-0">
            Selamat datang, dr. {{ auth()->user()->nama_pengguna }}.
            Berikut ringkasan pelayanan klinik Anda.
        </p>
    </div>

    <div class="row g-3 mb-4">

        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <p class="text-muted mb-2">Antrean Hari Ini</p>
                    <h3 class="fw-bold text-primary mb-1">{{ $statistik['antrean_hari_ini'] }}</h3>
                    <small class="text-muted">Pasien menunggu pemeriksaan</small>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <p class="text-muted mb-2">Sudah Diperiksa</p>
                    <h3 class="fw-bold text-success mb-1">{{ $statistik['sudah_diperiksa'] }}</h3>
                    <small class="text-muted">Pasien selesai diperiksa hari ini</small>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <p class="text-muted mb-2">Total Rekam Medis</p>
                    <h3 class="fw-bold text-info mb-1">{{ $statistik['total_rekam_medis'] }}</h3>
                    <small class="text-muted">Pemeriksaan tersimpan</small>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <p class="text-muted mb-2">Total Pasien</p>
                    <h3 class="fw-bold text-dark mb-1">{{ $statistik['total_pasien'] }}</h3>
                    <small class="text-muted">Pasien pernah Anda tangani</small>
                </div>
            </div>
        </div>

    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-header bg-white border-0 px-4 pt-4 pb-2 d-flex justify-content-between align-items-center">
            <div>
                <h5 class="fw-bold mb-1">Antrean Berjalan</h5>
                <small class="text-muted">Pasien yang masih menunggu pemeriksaan hari ini</small>
            </div>

            <a href="{{ route('dokter.antrean') }}" class="btn btn-sm btn-primary">
                Lihat Semua Antrean
            </a>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Antrean</th>
                            <th>Pasien</th>
                            <th>Keluhan Awal</th>
                            <th>Status</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($antreanHariIni as $item)
                            <tr>
                                <td class="ps-4">
                                    <span class="badge bg-primary-subtle text-primary fs-6">
                                        {{ $item->nomor_antrean }}
                                    </span>
                                </td>
                                <td>
                                    <div class="fw-semibold">{{ $item->pasien->nama_pasien }}</div>
                                    <small class="text-muted">{{ $item->pasien->nomor_rekam_medis }}</small>
                                </td>
                                <td style="max-width: 280px;">{{ $item->keluhan_awal ?: '-' }}</td>
                                <td>
                                    <span class="badge {{ \App\Enums\StatusKunjungan::badgeFor($item->status_kunjungan) }}">
                                        {{ \App\Enums\StatusKunjungan::labelFor($item->status_kunjungan) }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    <div class="d-flex flex-wrap gap-1 justify-content-center">
                                        <a href="{{ route('dokter.kunjungan.show', $item->id) }}"
                                            class="btn btn-sm btn-outline-primary">
                                            Detail
                                        </a>

                                        <form action="{{ route('dokter.kunjungan.selesai', $item->id) }}"
                                            method="POST"
                                            onsubmit="return confirm('Selesaikan pemeriksaan pasien ini?')">
                                            @csrf
                                            @method('PATCH')

                                            <button type="submit" class="btn btn-sm btn-success">
                                                <i class="bi bi-check2-circle me-1"></i> Selesai
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    Tidak ada antrean yang sedang berjalan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

@endsection
