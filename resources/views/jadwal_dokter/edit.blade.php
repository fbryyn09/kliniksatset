
@extends('layouts.app')

@section('content')

<div class="container-fluid">

    <div class="mb-4">
        <a href="{{ route('jadwal-dokter.index') }}" class="text-decoration-none text-muted">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Jadwal Dokter
        </a>

        <h3 class="fw-bold mt-3 mb-1">Edit Jadwal Dokter</h3>
        <p class="text-muted mb-0">Perbarui informasi jadwal praktik dokter.</p>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">

            @if ($errors->any())
                <div class="alert alert-danger">
                    <div class="fw-bold mb-2">
                        <i class="bi bi-exclamation-triangle me-1"></i>
                        Jadwal gagal diperbarui!
                    </div>

                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('jadwal-dokter.update', $jadwal->id) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="row">

                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">Nama Dokter</label>
                        <select name="dokter_id" class="form-select">
                            @foreach ($dokter as $item)
                                <option value="{{ $item->id }}"
                                    {{ old('dokter_id', $jadwal->dokter_id) == $item->id ? 'selected' : '' }}>
                                    {{ $item->pengguna->nama_pengguna }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">Hari Praktik</label>
                        <select name="hari" class="form-select">
                            @foreach (['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'] as $hari)
                                <option value="{{ $hari }}"
                                    {{ old('hari', $jadwal->hari) == $hari ? 'selected' : '' }}>
                                    {{ ucfirst($hari) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">Jam Mulai</label>
                        <input type="time" name="jam_mulai"
                            value="{{ old('jam_mulai', \Carbon\Carbon::parse($jadwal->jam_mulai)->format('H:i')) }}"
                            class="form-control">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">Jam Selesai</label>
                        <input type="time" name="jam_selesai"
                            value="{{ old('jam_selesai', \Carbon\Carbon::parse($jadwal->jam_selesai)->format('H:i')) }}"
                            class="form-control">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">Kuota Pasien</label>
                        <input type="number" name="kuota_pasien"
                            value="{{ old('kuota_pasien', $jadwal->kuota_pasien) }}"
                            min="1" max="200"
                            class="form-control">
                    </div>

                </div>

                <hr class="my-3">

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('jadwal-dokter.index') }}" class="btn btn-light border">
                        Batal
                    </a>

                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i> Simpan Perubahan
                    </button>
                </div>

            </form>

        </div>
    </div>

</div>

@endsection