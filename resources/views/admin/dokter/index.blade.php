
@extends('layouts.app')

@section('content')
    <div class="container-fluid">

        {{-- Notifikasi --}}
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle me-2"></i>
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        {{-- Header --}}
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold mb-1">Data Dokter</h4>
                <p class="text-muted mb-0">
                    Kelola informasi dan akun dokter klinik.
                </p>
            </div>

            <a href="{{ route('dokter.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i> Tambah Dokter
            </a>
        </div>

        {{-- Tabel Data Dokter --}}
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">

                        <thead class="table-light">
                            <tr>
                                <th>No.</th>
                                <th>Nama Dokter</th>
                                <th>Email</th>
                                <th>Nomor STR</th>
                                <th>Spesialisasi</th>
                                <th>Nomor Telepon</th>
                                <th class="text-center">Status</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse ($dokter as $item)
                                <tr>
                                    <td>{{ $dokter->firstItem() + $loop->index }}</td>

                                    <td class="fw-semibold">
                                        {{ $item->pengguna->nama_pengguna }}
                                    </td>

                                    <td>{{ $item->pengguna->email }}</td>

                                    <td>{{ $item->nomor_str ?? '-' }}</td>

                                    <td>{{ $item->spesialisasi ?? '-' }}</td>

                                    <td>{{ $item->nomor_telepon ?? '-' }}</td>

                                    <td class="text-center">
                                        @if ($item->pengguna->status_aktif)
                                            <span class="badge bg-success-subtle text-success">
                                                Aktif
                                            </span>
                                        @else
                                            <span class="badge bg-danger-subtle text-danger">
                                                Tidak Aktif
                                            </span>
                                        @endif
                                    </td>

                                    <td>
                                        <div class="d-flex align-items-center gap-2 flex-wrap">

                                            <a href="{{ route('dokter.show', $item->id) }}"
                                                class="btn btn-sm btn-outline-primary">
                                                <i class="bi bi-eye"></i> Detail
                                            </a>

                                            <a href="{{ route('dokter.edit', $item->id) }}"
                                                class="btn btn-sm btn-outline-warning">
                                                <i class="bi bi-pencil-square"></i> Edit
                                            </a>

                                            <form action="{{ route('dokter.status', $item->id) }}"
                                                method="POST"
                                                onsubmit="return confirm('Apakah Anda yakin ingin mengubah status akun dokter ini?')">
                                                @csrf
                                                @method('PATCH')

                                                @if ($item->pengguna->status_aktif)
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                                        <i class="bi bi-person-x"></i> Nonaktifkan
                                                    </button>
                                                @else
                                                    <button type="submit" class="btn btn-sm btn-outline-success">
                                                        <i class="bi bi-person-check"></i> Aktifkan
                                                    </button>
                                                @endif
                                            </form>

                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">
                                        <i class="bi bi-person-x fs-3 d-block mb-2"></i>
                                        Belum ada data dokter.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>

                    </table>
                </div>

                {{-- Pagination --}}
                <div class="mt-3">
                    {{ $dokter->links() }}
                </div>

            </div>
        </div>

    </div>
@endsection