@extends('layouts.app')

@section('title', 'Detail Obat')
@section('page-title', 'Detail Obat')
@section('page-subtitle', 'Informasi obat dan riwayat mutasi stok')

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

        @if ($errors->any())
            <div class="alert alert-danger">
                <strong>Periksa kembali data yang dimasukkan:</strong>
                <ul class="mb-0 mt-2">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
                <h4 class="fw-bold mb-1">{{ $obat->nama_obat }}</h4>
                <p class="text-muted mb-0">Kode obat: {{ $obat->kode_obat }}</p>
            </div>

            <div class="d-flex gap-2">
                <a href="{{ route('obat.edit', $obat->id) }}" class="btn btn-primary">
                    <i class="bi bi-pencil me-1"></i> Edit
                </a>

                <a href="{{ route('obat.index') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i> Kembali
                </a>
            </div>
        </div>

        <div class="row g-4">

            <div class="col-lg-7">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white py-3">
                        <h6 class="fw-bold mb-0">Informasi Obat</h6>
                    </div>

                    <div class="card-body">
                        <table class="table table-borderless mb-0">
                            <tr>
                                <th width="40%">Kode Obat</th>
                                <td>{{ $obat->kode_obat }}</td>
                            </tr>
                            <tr>
                                <th>Nama Obat</th>
                                <td class="fw-semibold">{{ $obat->nama_obat }}</td>
                            </tr>
                            <tr>
                                <th>Kategori</th>
                                <td>{{ $obat->kategori ?: '-' }}</td>
                            </tr>
                            <tr>
                                <th>Satuan</th>
                                <td>{{ $obat->satuan }}</td>
                            </tr>
                            <tr>
                                <th>Stok</th>
                                <td>
                                    <span class="badge {{ $obat->stok <= $obat->stok_minimum ? 'bg-warning text-dark' : 'bg-primary' }} fs-6">
                                        {{ $obat->stok }}
                                    </span>
                                    <small class="text-muted ms-2">Minimum: {{ $obat->stok_minimum }}</small>
                                </td>
                            </tr>
                            <tr>
                                <th>Harga Beli</th>
                                <td>Rp {{ number_format((float) $obat->harga_beli, 0, ',', '.') }}</td>
                            </tr>
                            <tr>
                                <th>Harga Jual</th>
                                <td>Rp {{ number_format((float) $obat->harga_jual, 0, ',', '.') }}</td>
                            </tr>
                            <tr>
                                <th>Tanggal Kedaluwarsa</th>
                                <td>
                                    {{ $obat->tanggal_kedaluwarsa?->format('d-m-Y') ?? '-' }}
                                </td>
                            </tr>
                            <tr>
                                <th>Status</th>
                                <td>
                                    <span class="badge {{ $obat->status_aktif ? 'bg-success' : 'bg-secondary' }}">
                                        {{ $obat->status_aktif ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white py-3">
                        <h6 class="fw-bold mb-0">Mutasi Stok</h6>
                    </div>

                    <div class="card-body">
                        <form action="{{ route('obat.stok', $obat->id) }}" method="POST">
                            @csrf

                            <div class="mb-3">
                                <label for="jenis_perubahan" class="form-label">Jenis Perubahan</label>
                                <select name="jenis_perubahan" id="jenis_perubahan" class="form-select" required>
                                    <option value="masuk" @selected(old('jenis_perubahan') === 'masuk')>Stok Masuk</option>
                                    <option value="keluar" @selected(old('jenis_perubahan') === 'keluar')>Stok Keluar</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="jumlah" class="form-label">Jumlah</label>
                                <input type="number" name="jumlah" id="jumlah" class="form-control"
                                    value="{{ old('jumlah') }}" min="1" required>
                            </div>

                            <div class="mb-3">
                                <label for="keterangan" class="form-label">Keterangan</label>
                                <textarea name="keterangan" id="keterangan" class="form-control" rows="2"
                                    placeholder="Contoh: Pembelian dari supplier">{{ old('keterangan') }}</textarea>
                            </div>

                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-box-arrow-in-down me-1"></i> Catat Mutasi Stok
                            </button>
                        </form>

                        <hr>

                        <form action="{{ route('obat.status', $obat->id) }}" method="POST">
                            @csrf
                            @method('PATCH')

                            <button type="submit" class="btn btn-outline-secondary w-100">
                                <i class="bi {{ $obat->status_aktif ? 'bi-toggle-off' : 'bi-toggle-on' }} me-1"></i>
                                {{ $obat->status_aktif ? 'Nonaktifkan Obat' : 'Aktifkan Obat' }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>

        </div>

        <div class="card border-0 shadow-sm mt-4">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0">Riwayat Mutasi Stok</h6>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Tanggal</th>
                                <th>Jenis</th>
                                <th class="text-center">Jumlah</th>
                                <th class="text-center">Sebelum</th>
                                <th class="text-center">Sesudah</th>
                                <th>Keterangan</th>
                                <th>Petugas</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse ($obat->riwayatStok as $riwayat)
                                <tr>
                                    <td class="ps-3">{{ $riwayat->created_at->format('d-m-Y H:i') }}</td>
                                    <td>
                                        <span class="badge {{ \App\Enums\JenisPerubahanStok::badgeFor($riwayat->jenis_perubahan) }}">
                                            {{ \App\Enums\JenisPerubahanStok::labelFor($riwayat->jenis_perubahan) }}
                                        </span>
                                    </td>
                                    <td class="text-center">{{ $riwayat->jumlah }}</td>
                                    <td class="text-center">{{ $riwayat->stok_sebelum }}</td>
                                    <td class="text-center">{{ $riwayat->stok_sesudah }}</td>
                                    <td>{{ $riwayat->keterangan ?: '-' }}</td>
                                    <td>{{ $riwayat->pengguna?->nama_pengguna ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">
                                        Belum ada riwayat mutasi stok.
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
