@extends('layouts.app')

@section('title', 'Antrean Pasien - Klinik Umum')
@section('page-title', 'Antrean Pasien')
@section('page-subtitle', 'Manajemen antrean dan pelayanan pasien hari ini')

@section('content')
    <style>
        .tabel-antrean thead th {
            background-color: #1e3a5f !important;
            color: #ffffff !important;
            padding: 16px 12px !important;
            border-color: #1e3a5f !important;
            white-space: nowrap;
        }

        .tabel-antrean tbody td {
            padding: 15px 12px !important;
            vertical-align: middle !important;
        }

        .tabel-antrean tbody tr:nth-child(odd) td {
            background-color: #ffffff !important;
        }

        .tabel-antrean tbody tr:nth-child(even) td {
            background-color: #edf3f9 !important;
        }
    </style>

    <div class="container-fluid py-4">

        {{-- Breadcrumb --}}
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item">
                    <a href="{{ route('dokter.dashboard') }}" class="text-decoration-none text-muted">
                        Dashboard
                    </a>
                </li>

                <li class="breadcrumb-item active" aria-current="page">
                    Antrean Pasien
                </li>
            </ol>
        </nav>

        {{-- Header --}}
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold mb-1">Antrean Pasien</h3>
                <p class="text-muted mb-0">
                    Daftar pasien yang dijadwalkan untuk pemeriksaan Anda.
                </p>
            </div>

            <span class="badge bg-primary px-3 py-2 fs-6">
                <i class="bi bi-calendar3 me-1"></i>
                {{ now()->translatedFormat('d F Y') }}
            </span>
        </div>

        {{-- Ringkasan --}}
        <div class="row mb-4">
            <div class="col-md-4 col-lg-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body d-flex align-items-center p-3">
                        <div class="rounded-3 bg-primary bg-opacity-10 p-3 me-3">
                            <i class="bi bi-people-fill fs-3 text-primary"></i>
                        </div>
                        <div>
                            <div class="text-muted small">Total Antrean Hari Ini</div>
                            <h3 class="fw-bold mb-0">{{ $kunjungan->total() }}</h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Tabel Antrean --}}
        <div class="card border-0 shadow-sm">

            <div class="card-header bg-white border-0 px-4 py-3">
                <h5 class="fw-bold mb-0">Daftar Pasien</h5>
                <small class="text-muted">
                    Informasi pasien yang berada dalam antrean Anda.
                </small>
            </div>

            <div class="card-body px-4 pt-0 pb-3">

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 tabel-antrean" style="min-width: 850px;">

                        <thead>
                            <tr style="background-color: #1e3a5f; color: white;">
                                <th class="text-center py-3" style="width: 65px;">No.</th>
                                <th class="text-center" style="width: 120px;">Antrean</th>
                                <th style="width: 220px;">Nama Pasien</th>
                                <th style="width: 130px;">Jenis Kelamin</th>
                                <th>Keluhan Awal</th>
                                <th class="text-center" style="width: 140px;">Status</th>
                                <th class="text-center" style="width: 100px;">Aksi</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse ($kunjungan as $item)
                                <tr>
                                    <td class="text-center text-muted align-middle">
                                        {{ $kunjungan->firstItem() + $loop->index }}
                                    </td>

                                    <td class="text-center">
                                        <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-2">
                                            {{ $item->nomor_antrean }}
                                        </span>
                                    </td>

                                    <td>
                                        <div class="fw-semibold text-dark">
                                            {{ $item->pasien->nama_pasien }}
                                        </div>
                                        <small class="text-muted">
                                            {{ $item->pasien->nomor_rekam_medis }}
                                        </small>
                                    </td>

                                    <td>
                                        @if ($item->pasien->jenis_kelamin == 'L')
                                            Laki-laki
                                        @elseif ($item->pasien->jenis_kelamin == 'P')
                                            Perempuan
                                        @else
                                            -
                                        @endif
                                    </td>

                                    <td style="max-width: 250px; white-space: normal;">
                                        {{ $item->keluhan_awal ?: '-' }}
                                    </td>

                                    <td class="text-center">
                                        <span class="badge rounded-pill {{ \App\Enums\StatusKunjungan::badgeFor($item->status_kunjungan) }} px-3 py-2">
                                            {{ \App\Enums\StatusKunjungan::labelFor($item->status_kunjungan) }}
                                        </span>
                                    </td>

                                    <td class="text-center">
                                        <div class="d-flex flex-column gap-1">
                                            @if (! $item->rekamMedis && in_array($item->status_kunjungan, \App\Enums\StatusKunjungan::aktif(), true))
                                                <a href="{{ route('dokter.pemeriksaan.create', $item->id) }}"
                                                    class="btn btn-sm btn-success">
                                                    <i class="bi bi-clipboard2-pulse me-1"></i> Periksa
                                                </a>
                                            @endif

                                            <a href="{{ route('dokter.kunjungan.show', $item->id) }}"
                                                class="btn btn-sm btn-primary">
                                                <i class="bi bi-eye me-1"></i> Detail
                                            </a>

                                            @if (in_array($item->status_kunjungan, \App\Enums\StatusKunjungan::aktif(), true))
                                                <form action="{{ route('dokter.kunjungan.selesai', $item->id) }}"
                                                    method="POST"
                                                    onsubmit="return confirm('Selesaikan pemeriksaan pasien ini?')">
                                                    @csrf
                                                    @method('PATCH')

                                                    <button type="submit" class="btn btn-sm btn-success">
                                                        <i class="bi bi-check2-circle me-1"></i> Selesai
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>

                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-5">
                                        <i class="bi bi-inbox fs-1 text-muted"></i>
                                        <div class="fw-semibold mt-2">
                                            Belum Ada Antrean Pasien
                                        </div>
                                        <small class="text-muted">
                                            Belum ada pasien yang terdaftar hari ini.
                                        </small>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>

                    </table>
                </div>

            </div>

            @if ($kunjungan->hasPages())
                <div class="card-footer bg-white border-0 px-4 py-3">
                    {{ $kunjungan->links() }}
                </div>
            @endif

        </div>

    </div>
@endsection
