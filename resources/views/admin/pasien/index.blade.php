@extends('layouts.app')

@section('title', 'Data Pasien')

@section('content')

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
            <h4 class="fw-bold mb-1">Data Pasien</h4>
            <p class="text-muted mb-0">
                Kelola data identitas pasien klinik.
            </p>
        </div>

        <a href="{{ route('pasien.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i>
            Tambah Pasien
        </a>
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-3">
            <form action="{{ route('pasien.index') }}" method="GET" class="row g-2 align-items-center">
                <div class="col-12 col-md-6">
                    <div class="input-group">
                        <span class="input-group-text bg-white">
                            <i class="bi bi-search"></i>
                        </span>

                        <input type="text" name="q" class="form-control"
                            value="{{ $pencarian }}"
                            placeholder="Cari nama, NIK, atau nomor rekam medis...">
                    </div>
                </div>

                <div class="col-12 col-md-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        Cari
                    </button>

                    @if ($pencarian !== '')
                        <a href="{{ route('pasien.index') }}" class="btn btn-outline-secondary">
                            Reset
                        </a>
                    @endif
                </div>

                @if ($pencarian !== '')
                    <div class="col-12">
                        <small class="text-muted">
                            Menampilkan {{ $pasien->total() }} hasil untuk
                            <strong>"{{ $pencarian }}"</strong>.
                        </small>
                    </div>
                @endif
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">

            <div class="table-responsive">
                <table class="table table-hover align-middle">

                    <thead class="table-light   ">
                        <tr>
                            <th>No.</th>
                            <th>No. Rekam Medis</th>
                            <th>NIK</th>
                            <th>Nama Pasien</th>
                            <th>Jenis Kelamin</th>
                            <th>Nomor Telepon</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($pasien as $item)
                            <tr>
                                <td>
                                    {{ $pasien->firstItem() + $loop->index }}
                                </td>

                                <td>
                                    {{ $item->nomor_rekam_medis }}
                                </td>

                                <td>
                                    {{ $item->nik ?? '-' }}
                                </td>

                                <td>
                                    {{ $item->nama_pasien }}
                                </td>

                                <td>
                                    {{ $item->jenis_kelamin === 'L' ? 'Laki-laki' : ($item->jenis_kelamin === 'P' ? 'Perempuan' : '-') }}
                                </td>

                                <td>
                                    {{ $item->nomor_telepon ?? '-' }}
                                </td>

                                <td>
                                    <a href="{{ route('pasien.show', $item->id) }}" class="btn btn-sm btn-info text-white">
                                        Detail
                                    </a>

                                    <a href="{{ route('pasien.edit', $item->id) }}" class="btn btn-sm btn-warning">
                                        Edit
                                    </a>

                                    <form action="{{ route('pasien.destroy', $item->id) }}" method="POST" class="d-inline"
                                        onsubmit="return confirm('Apakah Anda yakin ingin menghapus data pasien ini?')">

                                        @csrf
                                        @method('DELETE')

                                        <button type="submit" class="btn btn-sm btn-danger">
                                            <i class="bi bi-trash"></i> Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>

                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">
                                    @if ($pencarian !== '')
                                        Tidak ada pasien yang cocok dengan pencarian
                                        <strong>"{{ $pencarian }}"</strong>.
                                    @else
                                        Belum ada data pasien.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>

                </table>
            </div>

            @if ($pasien->hasPages())
                <div class="mt-3">
                    {{ $pasien->links() }}
                </div>
            @endif

        </div>
    </div>

@endsection
