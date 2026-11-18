@extends('layouts.public')

@section('title', 'Daftar Online - Klinik Umum')

@section('content')

    <section class="public-hero">
        <span class="public-eyebrow">
            <i class="bi bi-shield-check"></i>
            Pendaftaran pasien online
        </span>

        <h1>Daftar ke dokter tanpa perlu antre di loket.</h1>

        <p>
            Isi data diri, pilih dokter dan tanggal kunjungan. Petugas klinik akan
            memverifikasi pendaftaran Anda sebelum jadwal pelayanan.
        </p>

        <div class="public-steps">
            <div class="public-step">
                <span>1</span>
                <div>
                    <strong>Isi data</strong>
                    <small>Identitas dan keluhan awal</small>
                </div>
            </div>

            <div class="public-step">
                <span>2</span>
                <div>
                    <strong>Pilih jadwal</strong>
                    <small>Dokter, tanggal, dan sisa kuota</small>
                </div>
            </div>

            <div class="public-step">
                <span>3</span>
                <div>
                    <strong>Tunggu verifikasi</strong>
                    <small>Petugas menghubungi Anda</small>
                </div>
            </div>
        </div>
    </section>

    <div class="row g-4 align-items-start">

        <div class="col-lg-8">
            <div class="public-card">

                <div class="public-card-header">
                    <div>
                        <h2>Formulir Pendaftaran</h2>
                        <p>Pasien baru maupun pasien yang sudah pernah berkunjung.</p>
                    </div>

                    <span class="badge bg-success-subtle text-success">
                        <i class="bi bi-lock me-1"></i> Data aman
                    </span>
                </div>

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

                <form action="{{ route('pendaftaran-online.store') }}" method="POST" id="formPendaftaran">
                    @csrf

                    <h3 class="public-section-title">
                        <i class="bi bi-person-vcard"></i>
                        Identitas Pasien
                    </h3>

                    <div class="row g-3">

                        <div class="col-12">
                            <label for="nik" class="form-label">NIK <span class="text-danger">*</span></label>

                            <div class="input-group">
                                <input type="text" name="nik" id="nik"
                                    class="form-control @error('nik') is-invalid @enderror"
                                    value="{{ old('nik') }}" inputmode="numeric" maxlength="16"
                                    placeholder="16 digit NIK" required>

                                <button type="button" class="btn btn-outline-primary" id="tombolCekNik">
                                    <i class="bi bi-search me-1"></i> Cek NIK
                                </button>

                                @error('nik')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-text">
                                Gunakan NIK yang terdaftar agar data Anda terisi otomatis.
                            </div>

                            <div class="alert d-none mt-3 mb-0" id="hasilCekNik"></div>
                        </div>

                        <div class="col-md-7">
                            <label for="nama_pasien" class="form-label">Nama Lengkap <span
                                    class="text-danger">*</span></label>
                            <input type="text" name="nama_pasien" id="nama_pasien"
                                class="form-control @error('nama_pasien') is-invalid @enderror"
                                value="{{ old('nama_pasien') }}" maxlength="255" required>

                            @error('nama_pasien')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-5">
                            <label for="tanggal_lahir" class="form-label">Tanggal Lahir <span
                                    class="text-danger">*</span></label>
                            <input type="date" name="tanggal_lahir" id="tanggal_lahir"
                                class="form-control @error('tanggal_lahir') is-invalid @enderror"
                                value="{{ old('tanggal_lahir') }}" max="{{ now()->toDateString() }}" required>

                            @error('tanggal_lahir')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-5">
                            <label for="jenis_kelamin" class="form-label">Jenis Kelamin <span
                                    class="text-danger">*</span></label>
                            <select name="jenis_kelamin" id="jenis_kelamin"
                                class="form-select @error('jenis_kelamin') is-invalid @enderror" required>
                                <option value="">Pilih jenis kelamin</option>
                                <option value="L" @selected(old('jenis_kelamin') === 'L')>Laki-laki</option>
                                <option value="P" @selected(old('jenis_kelamin') === 'P')>Perempuan</option>
                            </select>

                            @error('jenis_kelamin')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-7">
                            <label for="nomor_telepon" class="form-label">Nomor Telepon <span
                                    class="text-danger">*</span></label>
                            <input type="text" name="nomor_telepon" id="nomor_telepon"
                                class="form-control @error('nomor_telepon') is-invalid @enderror"
                                value="{{ old('nomor_telepon') }}" maxlength="20" placeholder="08xxxxxxxxxx" required>

                            @error('nomor_telepon')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12">
                            <label for="alamat" class="form-label">Alamat</label>
                            <textarea name="alamat" id="alamat" rows="2"
                                class="form-control @error('alamat') is-invalid @enderror"
                                maxlength="1000">{{ old('alamat') }}</textarea>

                            @error('alamat')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                    </div>

                    <h3 class="public-section-title mt-4">
                        <i class="bi bi-calendar2-check"></i>
                        Jadwal Kunjungan
                    </h3>

                    <div class="row g-3">

                        <div class="col-md-6">
                            <label for="tanggal_kunjungan" class="form-label">Tanggal Kunjungan <span
                                    class="text-danger">*</span></label>
                            <input type="date" name="tanggal_kunjungan" id="tanggal_kunjungan"
                                class="form-control @error('tanggal_kunjungan') is-invalid @enderror"
                                value="{{ old('tanggal_kunjungan') }}" min="{{ now()->toDateString() }}" required>

                            @error('tanggal_kunjungan')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="dokter_id" class="form-label">Dokter <span class="text-danger">*</span></label>
                            <select name="dokter_id" id="dokter_id"
                                class="form-select @error('dokter_id') is-invalid @enderror" disabled required>
                                <option value="">Pilih tanggal kunjungan terlebih dahulu</option>
                            </select>

                            @error('dokter_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror

                            <div class="form-text" id="infoKuota">
                                Daftar dokter muncul setelah tanggal dipilih.
                            </div>
                        </div>

                        <div class="col-12">
                            <label for="keluhan_awal" class="form-label">Keluhan Awal</label>
                            <textarea name="keluhan_awal" id="keluhan_awal" rows="3"
                                class="form-control @error('keluhan_awal') is-invalid @enderror" maxlength="1000"
                                placeholder="Contoh: demam sejak dua hari, batuk, dan sakit tenggorokan.">{{ old('keluhan_awal') }}</textarea>

                            @error('keluhan_awal')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                    </div>

                    <div class="mt-4">
                        @include('ketentuan._checkbox')
                    </div>

                    <div class="public-form-actions">
                        <a href="{{ route('pendaftaran-online.status') }}" class="btn btn-outline-secondary">
                            <i class="bi bi-search me-1"></i> Cek Status
                        </a>

                        <button type="submit" class="btn btn-primary px-4" id="tombolKirim">
                            <i class="bi bi-send me-1"></i> Kirim Pendaftaran
                        </button>
                    </div>

                </form>

            </div>
        </div>

        <div class="col-lg-4">
            <div class="public-side-card">
                <span class="public-side-icon">
                    <i class="bi bi-info-circle"></i>
                </span>

                <h2>Sebelum mendaftar</h2>

                <ul class="public-checklist">
                    <li>Pastikan NIK dan tanggal lahir sesuai KTP.</li>
                    <li>Pilih dokter yang praktik pada tanggal kunjungan.</li>
                    <li>Kuota online ikut dihitung agar antrean tetap terkendali.</li>
                    <li>Pendaftaran berstatus <strong>menunggu verifikasi</strong> sampai petugas menerima.</li>
                    <li>Simpan NIK dan tanggal lahir untuk mengecek status.</li>
                </ul>

                <a href="{{ route('pendaftaran-online.status') }}" class="btn btn-outline-primary w-100">
                    <i class="bi bi-clipboard2-check me-1"></i> Cek Status Pendaftaran
                </a>
            </div>
        </div>

    </div>

@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const tanggalInput = document.getElementById('tanggal_kunjungan');
            const dokterSelect = document.getElementById('dokter_id');
            const infoKuota = document.getElementById('infoKuota');
            const nikInput = document.getElementById('nik');
            const tombolCekNik = document.getElementById('tombolCekNik');
            const hasilCekNik = document.getElementById('hasilCekNik');

            const urlJadwal = @json(route('pendaftaran-online.jadwal'));
            const urlCekPasien = @json(route('pendaftaran-online.cek-pasien'));
            const dokterTerpilih = @json((string) old('dokter_id', ''));

            function resetDokter(pesan) {
                dokterSelect.innerHTML = '<option value="">' + pesan + '</option>';
                dokterSelect.disabled = true;
                infoKuota.textContent = pesan;
            }

            async function muatDokter() {
                const tanggal = tanggalInput.value;

                if (!tanggal) {
                    resetDokter('Pilih tanggal kunjungan terlebih dahulu');

                    return;
                }

                resetDokter('Memuat jadwal dokter...');

                try {
                    const response = await fetch(
                        urlJadwal + '?tanggal_kunjungan=' + encodeURIComponent(tanggal), {
                            headers: {
                                'Accept': 'application/json'
                            }
                        }
                    );

                    if (!response.ok) {
                        throw new Error('Gagal memuat jadwal.');
                    }

                    const data = await response.json();

                    if (!data.length) {
                        resetDokter('Tidak ada dokter dengan sisa kuota pada tanggal tersebut');

                        return;
                    }

                    dokterSelect.innerHTML = '<option value="">Pilih dokter</option>';

                    data.forEach(function(item) {
                        const option = document.createElement('option');
                        option.value = item.dokter_id;
                        option.textContent = item.nama_dokter + ' - ' + (item.spesialisasi ?? 'Dokter Umum') +
                            ' (' + item.jam_mulai + '-' + item.jam_selesai + ', sisa ' + item.sisa_kuota + ')';
                        option.dataset.sisa = item.sisa_kuota;
                        option.dataset.kuota = item.kuota_pasien;

                        if (dokterTerpilih !== '' && String(item.dokter_id) === dokterTerpilih) {
                            option.selected = true;
                        }

                        dokterSelect.appendChild(option);
                    });

                    dokterSelect.disabled = false;
                    infoKuota.textContent = 'Pilih dokter yang sesuai.';
                } catch (error) {
                    resetDokter('Jadwal gagal dimuat. Silakan coba lagi.');
                }
            }

            tanggalInput.addEventListener('change', muatDokter);

            dokterSelect.addEventListener('change', function() {
                const opsi = dokterSelect.options[dokterSelect.selectedIndex];

                if (!opsi || !opsi.dataset.sisa) {
                    infoKuota.textContent = 'Pilih dokter yang sesuai.';

                    return;
                }

                infoKuota.textContent = 'Sisa kuota online: ' + opsi.dataset.sisa + ' dari ' + opsi.dataset
                    .kuota + ' pasien.';
            });

            tombolCekNik.addEventListener('click', async function() {
                const nik = nikInput.value.trim();

                hasilCekNik.classList.add('d-none');
                hasilCekNik.classList.remove('alert-success', 'alert-warning', 'alert-danger');

                if (!/^\d{16}$/.test(nik)) {
                    hasilCekNik.textContent = 'NIK harus terdiri dari 16 digit angka.';
                    hasilCekNik.classList.add('alert', 'alert-warning');
                    hasilCekNik.classList.remove('d-none');

                    return;
                }

                tombolCekNik.disabled = true;
                tombolCekNik.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';

                try {
                    const response = await fetch(urlCekPasien + '?nik=' + encodeURIComponent(nik), {
                        headers: {
                            'Accept': 'application/json'
                        }
                    });

                    const data = await response.json();

                    hasilCekNik.textContent = data.pesan;
                    hasilCekNik.classList.add('alert', data.ditemukan ? 'alert-success' : 'alert-warning');
                    hasilCekNik.classList.remove('d-none');

                    if (data.ditemukan) {
                        document.getElementById('nama_pasien').value = data.pasien.nama_pasien ?? '';
                        document.getElementById('tanggal_lahir').value = data.pasien.tanggal_lahir ?? '';
                        document.getElementById('jenis_kelamin').value = data.pasien.jenis_kelamin ?? '';
                        document.getElementById('nomor_telepon').value = data.pasien.nomor_telepon ?? '';
                        document.getElementById('alamat').value = data.pasien.alamat ?? '';
                    }
                } catch (error) {
                    hasilCekNik.textContent = 'Data pasien gagal dicek. Silakan coba lagi.';
                    hasilCekNik.classList.add('alert', 'alert-danger');
                    hasilCekNik.classList.remove('d-none');
                } finally {
                    tombolCekNik.disabled = false;
                    tombolCekNik.innerHTML = '<i class="bi bi-search me-1"></i> Cek NIK';
                }
            });

            if (tanggalInput.value) {
                muatDokter();
            }
        });
    </script>
@endpush
