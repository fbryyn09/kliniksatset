@extends('layouts.app')

@section('content')

    @if ($errors->any())
        <div class="alert alert-danger">
            <strong>Pendaftaran belum berhasil.</strong>
            <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="container-fluid">

        <div class="mb-4">
            <a href="{{ route('kunjungan.index') }}" class="btn btn-sm btn-outline-secondary mb-3">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>

            <h4 class="fw-bold mb-1">Daftarkan Kunjungan Pasien</h4>
            <p class="text-muted mb-0">
                Masukkan identitas pasien dan informasi kunjungan.
            </p>
        </div>

        <form action="{{ route('kunjungan.store') }}" method="POST">
            @csrf


            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0">
                        <i class="bi bi-person-vcard me-2"></i>Identitas Pasien
                    </h6>
                </div>

                <div class="card-body">
                    <div class="row g-3">

                        {{-- NIK --}}
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">NIK</label>
                            <div class="input-group">
                                <input type="text" name="nik" id="nik" class="form-control"
                                    value="{{ old('nik', request('nik')) }}" maxlength="16" placeholder="Masukkan 16 digit NIK">

                                <button type="button" class="btn btn-outline-primary" id="btnCariPasien">
                                    <i class="bi bi-search me-1"></i> Cari
                                </button>
                            </div>

                            <small class="text-muted">
                                Masukkan 16 digit NIK, lalu tekan tombol Cari.
                            </small>

                            <div id="pesanNik" class="mt-2"></div>
                        </div>

                        {{-- Nama Lengkap --}}
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Nama Lengkap</label>
                            <input type="text" name="nama_pasien" id="nama_pasien" class="form-control"
                                value="{{ old('nama_pasien') }}" placeholder="Nama lengkap pasien">
                        </div>

                        {{-- Tanggal Lahir --}}
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Tanggal Lahir</label>
                            <input type="date" name="tanggal_lahir" id="tanggal_lahir" class="form-control"
                                value="{{ old('tanggal_lahir') }}">
                        </div>

                        {{-- Jenis Kelamin --}}
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Jenis Kelamin</label>
                            <select name="jenis_kelamin" id="jenis_kelamin" class="form-select">
                                <option value="">-- Pilih Jenis Kelamin --</option>
                                <option value="L" @selected(old('jenis_kelamin') == 'L')>
                                    Laki-laki
                                </option>
                                <option value="P" @selected(old('jenis_kelamin') == 'P')>
                                    Perempuan
                                </option>
                            </select>
                        </div>

                        {{-- Nomor Telepon --}}
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Nomor Telepon</label>
                            <input type="text" name="nomor_telepon" id="nomor_telepon" class="form-control"
                                value="{{ old('nomor_telepon') }}" placeholder="Nomor telepon pasien">
                        </div>

                        {{-- Pekerjaan --}}
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Pekerjaan</label>
                            <input type="text" name="pekerjaan" id="pekerjaan" class="form-control"
                                value="{{ old('pekerjaan') }}" placeholder="Pekerjaan pasien">
                        </div>

                        {{-- Alamat --}}
                        <div class="col-12">
                            <label class="form-label fw-semibold">Alamat</label>
                            <textarea name="alamat" id="alamat" class="form-control" rows="3" placeholder="Alamat lengkap pasien">{{ old('alamat') }}</textarea>
                        </div>

                    </div>
                </div>
            </div>


            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0">
                        <i class="bi bi-calendar-check me-2"></i>Informasi Kunjungan
                    </h6>
                </div>

                <div class="card-body">
                    <div class="row g-3">

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Tanggal Kunjungan</label>
                            <input type="date" name="tanggal_kunjungan" id="tanggal_kunjungan" class="form-control"
                                value="{{ old('tanggal_kunjungan', date('Y-m-d')) }}">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Dokter</label>
                            <select name="dokter_id" id="dokter_id" class="form-select">
                                <option value="">-- Pilih Dokter --</option>
                            </select>

                            <small class="text-muted" id="pesanDokter">
                                Pilihan dokter akan ditampilkan berdasarkan jadwal aktif.
                            </small>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold">Keluhan Awal</label>
                            <textarea name="keluhan_awal" class="form-control" rows="3" placeholder="Tuliskan keluhan awal pasien">{{ old('keluhan_awal') }}</textarea>
                        </div>

                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mb-4">
                <a href="{{ route('kunjungan.index') }}" class="btn btn-light border">
                    Batal
                </a>

                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-1"></i> Simpan Pendaftaran
                </button>
            </div>

        </form>

    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const tombolCari = document.getElementById('btnCariPasien');
            const inputNik = document.getElementById('nik');
            const pesanNik = document.getElementById('pesanNik');

            const fieldPasien = {
                nama_pasien: document.getElementById('nama_pasien'),
                tanggal_lahir: document.getElementById('tanggal_lahir'),
                jenis_kelamin: document.getElementById('jenis_kelamin'),
                nomor_telepon: document.getElementById('nomor_telepon'),
                pekerjaan: document.getElementById('pekerjaan'),
                alamat: document.getElementById('alamat'),
            };

            tombolCari.addEventListener('click', async function() {
                const nik = inputNik.value.trim();

                if (!/^\d{16}$/.test(nik)) {
                    pesanNik.innerHTML = `
                <div class="alert alert-danger py-2 mb-0">
                    NIK harus terdiri dari 16 digit angka.
                </div>
            `;
                    return;
                }

                tombolCari.disabled = true;
                tombolCari.innerHTML = 'Mencari...';

                try {
                    const response = await fetch(
                        `{{ route('kunjungan.cari-pasien') }}?nik=${encodeURIComponent(nik)}`, {
                            headers: {
                                'Accept': 'application/json'
                            }
                        }
                    );

                    const data = await response.json();

                    if (!response.ok) {
                        throw new Error(data.message || 'Terjadi kesalahan saat mencari pasien.');
                    }

                    if (data.ditemukan) {
                        Object.keys(fieldPasien).forEach(function(field) {
                            fieldPasien[field].value = data.pasien[field] ?? '';
                        });

                        pesanNik.innerHTML = `
                    <div class="alert alert-success py-2 mb-0">
                        <i class="bi bi-check-circle me-1"></i>
                        ${data.pesan}
                    </div>
                `;
                    } else {
                        Object.values(fieldPasien).forEach(function(field) {
                            field.value = '';
                        });

                        pesanNik.innerHTML = `
                    <div class="alert alert-warning py-2 mb-0">
                        <i class="bi bi-info-circle me-1"></i>
                        ${data.pesan}
                    </div>
                `;
                    }
                } catch (error) {
                    pesanNik.innerHTML = `
                <div class="alert alert-danger py-2 mb-0">
                    ${error.message}
                </div>
            `;
                } finally {
                    tombolCari.disabled = false;
                    tombolCari.innerHTML = '<i class="bi bi-search me-1"></i> Cari';
                }
            });


            // =====================================
            // MEMUAT DAFTAR DOKTER BERDASARKAN TANGGAL
            // =====================================

            const tanggalKunjungan = document.getElementById('tanggal_kunjungan');
            const pilihanDokter = document.getElementById('dokter_id');
            const pesanDokter = document.getElementById('pesanDokter');

            async function muatDokter() {
                const tanggal = tanggalKunjungan.value;

                pilihanDokter.innerHTML = '<option value="">Memuat dokter...</option>';
                pilihanDokter.disabled = true;

                if (!tanggal) {
                    pilihanDokter.innerHTML =
                        '<option value="">Pilih tanggal kunjungan terlebih dahulu</option>';
                    pesanDokter.textContent = '';
                    return;
                }

                try {
                    const response = await fetch(
                        `{{ route('kunjungan.daftar-dokter') }}?tanggal_kunjungan=${encodeURIComponent(tanggal)}`, {
                            headers: {
                                'Accept': 'application/json'
                            }
                        }
                    );

                    const data = await response.json();

                    if (!response.ok) {
                        throw new Error(data.message || 'Gagal mengambil jadwal dokter.');
                    }

                    pilihanDokter.innerHTML = '<option value="">-- Pilih Dokter --</option>';

                    if (data.length === 0) {
                        pilihanDokter.innerHTML = '<option value="">Tidak ada dokter tersedia</option>';
                        pesanDokter.textContent =
                            'Tidak ada dokter dengan jadwal aktif atau kuota masih tersedia pada tanggal ini.';
                        return;
                    }

                    data.forEach(function(dokter) {
                        const option = document.createElement('option');

                        option.value = dokter.dokter_id;
                        option.textContent =
                            `${dokter.nama_dokter} - ${dokter.spesialisasi} (${dokter.jam_mulai} - ${dokter.jam_selesai})`;

                        pilihanDokter.appendChild(option);
                    });

                    pesanDokter.textContent = `${data.length} dokter tersedia pada tanggal tersebut.`;

                } catch (error) {
                    pilihanDokter.innerHTML = '<option value="">Gagal memuat dokter</option>';
                    pesanDokter.textContent = error.message;
                } finally {
                    pilihanDokter.disabled = false;
                }
            }

            tanggalKunjungan.addEventListener('change', muatDokter);

            // Muat dokter saat halaman pertama kali dibuka
            muatDokter();

            // Jika NIK sudah terisi dari tautan pasien, langsung cari.
            if (/^\d{16}$/.test(inputNik.value.trim())) {
                tombolCari.click();
            }
        });
    </script>
@endpush
