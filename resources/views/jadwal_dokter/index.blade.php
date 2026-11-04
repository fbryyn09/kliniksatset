@extends('layouts.app')

@section('content')
    <div class="container-fluid">

        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold mb-1">Jadwal Dokter</h3>
                <p class="text-muted mb-0">
                    Kelola jadwal praktik dokter klinik.
                </p>
            </div>

            <a href="{{ route('jadwal-dokter.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-circle me-1"></i>
                Tambah Jadwal
            </a>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body">

                <div class="table-responsive">
                    <table class="table table-hover align-middle">

                        <thead class="table-light">
                            <tr>
                                <th>No</th>
                                <th>Nama Dokter</th>
                                <th>Hari</th>
                                <th>Jam Mulai</th>
                                <th>Jam Selesai</th>
                                <th>Kuota Pasien</th>
                                <th>Status</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse ($jadwal as $item)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>

                                    <td>
                                        {{ $item->dokter->pengguna->nama_pengguna ?? '-' }}
                                    </td>

                                    <td>{{ ucfirst($item->hari) }}</td>

                                    <td>{{ \Carbon\Carbon::parse($item->jam_mulai)->format('H:i') }}</td>

                                    <td>{{ \Carbon\Carbon::parse($item->jam_selesai)->format('H:i') }}</td>

                                    <td>{{ $item->kuota_pasien }} pasien</td>

                                    <td>
                                        @if ($item->status_aktif)
                                            <span class="badge bg-success">Aktif</span>
                                        @else
                                            <span class="badge bg-secondary">Nonaktif</span>
                                        @endif
                                    </td>

                                    <td class="text-center">
                                        <div class="d-flex justify-content-center gap-2">

                                            <a href="{{ route('jadwal-dokter.edit', $item->id) }}"
                                                class="btn btn-sm btn-warning">
                                                <i class="bi bi-pencil-square"></i>
                                                Edit
                                            </a>

                                            <form action="{{ route('jadwal-dokter.destroy', $item->id) }}" method="POST"
                                                onsubmit="return confirm('Apakah Anda yakin ingin menghapus jadwal ini?')">

                                                @csrf
                                                @method('DELETE')

                                                <button type="submit" class="btn btn-sm btn-danger">
                                                    <i class="bi bi-trash"></i>
                                                    Hapus
                                                </button>
                                            </form>

                                            <form action="{{ route('jadwal-dokter.status', $item->id) }}" method="POST">

                                                @csrf
                                                @method('PATCH')

                                                @if ($item->status_aktif)
                                                    <button type="submit" class="btn btn-sm btn-secondary"
                                                        onclick="return confirm('Nonaktifkan jadwal ini?')">
                                                        <i class="bi bi-toggle-off"></i>
                                                        Nonaktifkan
                                                    </button>
                                                @else
                                                    <button type="submit" class="btn btn-sm btn-success"
                                                        onclick="return confirm('Aktifkan jadwal ini?')">
                                                        <i class="bi bi-toggle-on"></i>
                                                        Aktifkan
                                                    </button>
                                                @endif
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">
                                        <i class="bi bi-calendar-x fs-2 d-block mb-2"></i>
                                        Belum ada jadwal dokter.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>

                    </table>
                </div>

            </div>
        </div>

    </div>
@endsection
