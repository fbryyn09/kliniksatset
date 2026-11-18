<?php

namespace App\Services;

use App\Enums\StatusKunjungan;
use App\Enums\StatusPendaftaranOnline;
use App\Models\JadwalDokter;
use App\Models\Kunjungan;
use App\Models\Pasien;
use App\Models\PendaftaranOnline;
use App\Models\PersetujuanKetentuan;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PendaftaranOnlineService
{
    public function __construct(private readonly KunjunganService $kunjunganService) {}

    /**
     * Daftar dokter dengan sisa kuota pada tanggal tertentu.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function jadwal(string $tanggal): Collection
    {
        return $this->kunjunganService->daftarDokter(Carbon::parse($tanggal));
    }

    /**
     * Mencari pasien lama berdasarkan NIK.
     */
    public function cekPasien(string $nik): ?Pasien
    {
        return Pasien::where('nik', $nik)->first();
    }

    /**
     * Menyimpan permohonan pendaftaran online.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>|null  $buktiKetentuan
     */
    public function simpan(array $data, ?array $buktiKetentuan = null): PendaftaranOnline
    {
        $tanggal = Carbon::parse($data['tanggal_kunjungan']);
        $hari = $this->kunjunganService->namaHari($tanggal);
        $lock = Cache::lock('klinik_kunjungan_'.$tanggal->format('Ymd'), 15);

        try {
            return $lock->block(10, function () use ($data, $tanggal, $hari, $buktiKetentuan) {
                return DB::transaction(function () use ($data, $tanggal, $hari, $buktiKetentuan) {
                    $jadwal = JadwalDokter::where('dokter_id', $data['dokter_id'])
                        ->where('hari', $hari)
                        ->where('status_aktif', true)
                        ->whereHas('dokter.pengguna', fn ($query) => $query->where('status_aktif', true))
                        ->lockForUpdate()
                        ->first();

                    if (! $jadwal) {
                        throw ValidationException::withMessages([
                            'dokter_id' => 'Dokter tidak memiliki jadwal aktif pada tanggal tersebut.',
                        ]);
                    }

                    $terpakai = $this->kunjunganService->slotTerpakai($jadwal->dokter_id, $tanggal);

                    if ($terpakai >= $jadwal->kuota_pasien) {
                        throw ValidationException::withMessages([
                            'dokter_id' => 'Kuota dokter pada tanggal tersebut sudah penuh.',
                        ]);
                    }

                    $sudahMendaftar = PendaftaranOnline::where('nik', $data['nik'])
                        ->where('dokter_id', $jadwal->dokter_id)
                        ->whereDate('tanggal_kunjungan', $tanggal)
                        ->whereIn('status_pendaftaran', [
                            StatusPendaftaranOnline::MenungguVerifikasi->value,
                            StatusPendaftaranOnline::Diterima->value,
                            StatusPendaftaranOnline::Hadir->value,
                        ])
                        ->exists();

                    if ($sudahMendaftar) {
                        throw ValidationException::withMessages([
                            'nik' => 'Anda sudah memiliki pendaftaran online aktif untuk dokter dan tanggal tersebut.',
                        ]);
                    }

                    $pasien = Pasien::where('nik', $data['nik'])->first();

                    $pendaftaran = PendaftaranOnline::create([
                        'nik' => $data['nik'],
                        'nama_pasien' => $data['nama_pasien'],
                        'tanggal_lahir' => $data['tanggal_lahir'],
                        'jenis_kelamin' => $data['jenis_kelamin'],
                        'nomor_telepon' => $data['nomor_telepon'],
                        'alamat' => $data['alamat'] ?? null,
                        'dokter_id' => $jadwal->dokter_id,
                        'tanggal_kunjungan' => $tanggal->toDateString(),
                        'keluhan_awal' => $data['keluhan_awal'] ?? null,
                        'status_pendaftaran' => StatusPendaftaranOnline::MenungguVerifikasi->value,
                        'pasien_id' => $pasien?->id,
                    ]);

                    if (is_array($buktiKetentuan) && config('ketentuan.wajib.pendaftaran')) {
                        PersetujuanKetentuan::create([
                            'jenis' => 'pendaftaran_online',
                            'versi' => (string) ($buktiKetentuan['versi'] ?? config('ketentuan.versi')),
                            'pendaftaran_id' => $pendaftaran->id,
                            'alamat_ip' => $buktiKetentuan['alamat_ip'] ?? null,
                            'user_agent' => isset($buktiKetentuan['user_agent'])
                                ? substr((string) $buktiKetentuan['user_agent'], 0, 512)
                                : null,
                            'diterima_pada' => now(),
                        ]);
                    }

                    return $pendaftaran->load(['dokter.pengguna', 'pasien']);
                });
            });
        } catch (LockTimeoutException) {
            throw ValidationException::withMessages([
                'tanggal_kunjungan' => 'Sistem sedang memproses pendaftaran lain. Silakan coba kembali.',
            ]);
        }
    }

    /**
     * Menerima permohonan pendaftaran online.
     */
    public function terima(PendaftaranOnline $pendaftaran, ?int $petugasId = null): PendaftaranOnline
    {
        if (! $this->bolehBerubah($pendaftaran, StatusPendaftaranOnline::Diterima)) {
            throw ValidationException::withMessages([
                'status' => 'Pendaftaran ini tidak dapat diterima pada status saat ini.',
            ]);
        }

        $pendaftaran->update([
            'status_pendaftaran' => StatusPendaftaranOnline::Diterima->value,
            'diverifikasi_oleh' => $petugasId,
            'diverifikasi_pada' => now(),
            'alasan_penolakan' => null,
        ]);

        return $pendaftaran->refresh();
    }

    /**
     * Menolak permohonan pendaftaran online.
     */
    public function tolak(
        PendaftaranOnline $pendaftaran,
        string $alasan,
        ?int $petugasId = null
    ): PendaftaranOnline {
        if (! $this->bolehBerubah($pendaftaran, StatusPendaftaranOnline::Ditolak)) {
            throw ValidationException::withMessages([
                'status' => 'Pendaftaran ini tidak dapat ditolak pada status saat ini.',
            ]);
        }

        $pendaftaran->update([
            'status_pendaftaran' => StatusPendaftaranOnline::Ditolak->value,
            'alasan_penolakan' => $alasan,
            'diverifikasi_oleh' => $petugasId,
            'diverifikasi_pada' => now(),
        ]);

        return $pendaftaran->refresh();
    }

    /**
     * Mengonversi pendaftaran yang diterima menjadi kunjungan.
     */
    public function konversi(PendaftaranOnline $pendaftaran, ?int $petugasId = null): Kunjungan
    {
        if ($pendaftaran->status_pendaftaran !== StatusPendaftaranOnline::Diterima->value) {
            throw ValidationException::withMessages([
                'status' => 'Pendaftaran harus diterima terlebih dahulu sebelum dikonversi.',
            ]);
        }

        $tanggal = Carbon::parse($pendaftaran->tanggal_kunjungan);
        $hari = $this->kunjunganService->namaHari($tanggal);
        $lock = Cache::lock('klinik_kunjungan_'.$tanggal->format('Ymd'), 15);

        try {
            return $lock->block(10, function () use ($pendaftaran, $tanggal, $hari, $petugasId) {
                return DB::transaction(function () use ($pendaftaran, $tanggal, $hari, $petugasId) {
                    $pendaftaran = PendaftaranOnline::lockForUpdate()->findOrFail($pendaftaran->id);

                    if ($pendaftaran->status_pendaftaran !== StatusPendaftaranOnline::Diterima->value) {
                        throw ValidationException::withMessages([
                            'pendaftaran' => 'Pendaftaran sudah diproses oleh petugas lain.',
                        ]);
                    }

                    $jadwal = JadwalDokter::where('dokter_id', $pendaftaran->dokter_id)
                        ->where('hari', $hari)
                        ->where('status_aktif', true)
                        ->whereHas('dokter.pengguna', fn ($query) => $query->where('status_aktif', true))
                        ->lockForUpdate()
                        ->first();

                    if (! $jadwal) {
                        throw ValidationException::withMessages([
                            'pendaftaran' => 'Dokter tidak memiliki jadwal aktif pada tanggal kunjungan ini.',
                        ]);
                    }

                    $terpakai = $this->kunjunganService->slotTerpakai(
                        $pendaftaran->dokter_id,
                        $tanggal,
                        $pendaftaran->id
                    );

                    if ($terpakai >= $jadwal->kuota_pasien) {
                        throw ValidationException::withMessages([
                            'pendaftaran' => 'Kuota dokter pada tanggal tersebut sudah penuh.',
                        ]);
                    }

                    $pasien = Pasien::where('nik', $pendaftaran->nik)
                        ->lockForUpdate()
                        ->first();

                    if (! $pasien) {
                        $pasien = Pasien::create([
                            'nomor_rekam_medis' => 'RM-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)),
                            'nik' => $pendaftaran->nik,
                            'nama_pasien' => $pendaftaran->nama_pasien,
                            'tanggal_lahir' => $pendaftaran->tanggal_lahir,
                            'jenis_kelamin' => $pendaftaran->jenis_kelamin,
                            'nomor_telepon' => $pendaftaran->nomor_telepon,
                            'alamat' => $pendaftaran->alamat,
                        ]);
                    }

                    $nomorAntrean = (Kunjungan::whereDate(
                        'tanggal_kunjungan',
                        $tanggal->format('Y-m-d')
                    )->max('nomor_antrean') ?? 0) + 1;

                    $kunjungan = Kunjungan::create([
                        'pasien_id' => $pasien->id,
                        'dokter_id' => $pendaftaran->dokter_id,
                        'tanggal_kunjungan' => $tanggal->format('Y-m-d'),
                        'nomor_antrean' => $nomorAntrean,
                        'asal_pendaftaran' => 'online',
                        'status_kunjungan' => StatusKunjungan::Menunggu->value,
                        'keluhan_awal' => $pendaftaran->keluhan_awal,
                        'waktu_daftar' => now(),
                    ]);

                    $pendaftaran->update([
                        'status_pendaftaran' => StatusPendaftaranOnline::Hadir->value,
                        'pasien_id' => $pasien->id,
                        'diverifikasi_oleh' => $petugasId,
                        'diverifikasi_pada' => now(),
                    ]);

                    return $kunjungan->load(['pasien', 'dokter.pengguna']);
                });
            });
        } catch (LockTimeoutException) {
            throw ValidationException::withMessages([
                'tanggal_kunjungan' => 'Sistem sedang memproses pendaftaran lain. Silakan coba kembali.',
            ]);
        }
    }

    private function bolehBerubah(
        PendaftaranOnline $pendaftaran,
        StatusPendaftaranOnline $tujuan
    ): bool {
        $statusSekarang = StatusPendaftaranOnline::tryFrom($pendaftaran->status_pendaftaran);

        return $statusSekarang !== null && $statusSekarang->bolehBerubahKe($tujuan->value);
    }
}
