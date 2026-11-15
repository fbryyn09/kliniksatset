<?php

namespace App\Services;

use App\Enums\StatusKunjungan;
use App\Enums\StatusPendaftaranOnline;
use App\Models\JadwalDokter;
use App\Models\Kunjungan;
use App\Models\Pasien;
use App\Models\PendaftaranOnline;
use App\Models\RekamMedis;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class KunjunganService
{
    /**
     * Nama hari berbahasa Indonesia untuk tanggal tertentu.
     */
    public function namaHari(Carbon $tanggal): string
    {
        return [
            1 => 'senin',
            2 => 'selasa',
            3 => 'rabu',
            4 => 'kamis',
            5 => 'jumat',
            6 => 'sabtu',
            7 => 'minggu',
        ][$tanggal->dayOfWeekIso];
    }

    /**
     * Daftar dokter yang masih memiliki sisa kuota pada tanggal tertentu.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function daftarDokter(Carbon $tanggal): Collection
    {
        $hari = $this->namaHari($tanggal);

        return JadwalDokter::with('dokter.pengguna')
            ->where('hari', $hari)
            ->where('status_aktif', true)
            ->whereHas('dokter.pengguna', fn ($query) => $query->where('status_aktif', true))
            ->get()
            ->map(function (JadwalDokter $item) use ($tanggal) {
                $terpakai = $this->slotTerpakai($item->dokter_id, $tanggal);

                return [
                    'dokter_id' => $item->dokter_id,
                    'nama_dokter' => $item->dokter->pengguna->nama_pengguna,
                    'spesialisasi' => $item->dokter->spesialisasi,
                    'jam_mulai' => substr((string) $item->jam_mulai, 0, 5),
                    'jam_selesai' => substr((string) $item->jam_selesai, 0, 5),
                    'kuota_pasien' => (int) $item->kuota_pasien,
                    'sisa_kuota' => max(0, (int) $item->kuota_pasien - $terpakai),
                ];
            })
            ->filter(fn (array $item) => $item['sisa_kuota'] > 0)
            ->sortBy('nama_dokter')
            ->values();
    }

    /**
     * Menghitung slot terpakai: kunjungan aktif + pendaftaran online yang belum dikonversi.
     */
    public function slotTerpakai(
        int $dokterId,
        Carbon $tanggal,
        ?int $kecualiPendaftaranId = null
    ): int {
        $jumlahKunjungan = Kunjungan::where('dokter_id', $dokterId)
            ->whereDate('tanggal_kunjungan', $tanggal)
            ->whereNotIn('status_kunjungan', [
                StatusKunjungan::Batal->value,
                StatusKunjungan::TidakHadir->value,
            ])
            ->count();

        $jumlahOnline = PendaftaranOnline::where('dokter_id', $dokterId)
            ->whereDate('tanggal_kunjungan', $tanggal)
            ->whereIn('status_pendaftaran', [
                StatusPendaftaranOnline::MenungguVerifikasi->value,
                StatusPendaftaranOnline::Diterima->value,
            ])
            ->when(
                $kecualiPendaftaranId,
                fn ($query) => $query->where('id', '!=', $kecualiPendaftaranId)
            )
            ->count();

        return (int) $jumlahKunjungan + (int) $jumlahOnline;
    }

    /**
     * Mendaftarkan kunjungan langsung (pasien baru maupun lama).
     *
     * @param  array<string, mixed>  $data
     */
    public function simpanPendaftaran(array $data): Kunjungan
    {
        $tanggal = Carbon::parse($data['tanggal_kunjungan']);
        $hari = $this->namaHari($tanggal);
        $lock = Cache::lock('klinik_kunjungan_'.$tanggal->format('Ymd'), 15);

        try {
            return $lock->block(10, function () use ($data, $tanggal, $hari) {
                return DB::transaction(function () use ($data, $tanggal, $hari) {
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

                    $jumlahKunjungan = Kunjungan::where('dokter_id', $jadwal->dokter_id)
                        ->whereDate('tanggal_kunjungan', $tanggal->format('Y-m-d'))
                        ->whereNotIn('status_kunjungan', [
                            StatusKunjungan::Batal->value,
                            StatusKunjungan::TidakHadir->value,
                        ])
                        ->count();

                    if ($jumlahKunjungan >= $jadwal->kuota_pasien) {
                        throw ValidationException::withMessages([
                            'dokter_id' => 'Kuota dokter pada tanggal tersebut sudah penuh.',
                        ]);
                    }

                    $pasien = Pasien::where('nik', $data['nik'])
                        ->lockForUpdate()
                        ->first();

                    if (! $pasien) {
                        $pasien = Pasien::create([
                            'nomor_rekam_medis' => 'RM-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)),
                            'nik' => $data['nik'],
                            'nama_pasien' => $data['nama_pasien'],
                            'tanggal_lahir' => $data['tanggal_lahir'],
                            'jenis_kelamin' => $data['jenis_kelamin'],
                            'nomor_telepon' => $data['nomor_telepon'] ?? null,
                            'alamat' => $data['alamat'] ?? null,
                            'pekerjaan' => $data['pekerjaan'] ?? null,
                        ]);
                    }

                    $nomorAntrean = (Kunjungan::whereDate(
                        'tanggal_kunjungan',
                        $tanggal->format('Y-m-d')
                    )->max('nomor_antrean') ?? 0) + 1;

                    return Kunjungan::create([
                        'pasien_id' => $pasien->id,
                        'dokter_id' => $jadwal->dokter_id,
                        'tanggal_kunjungan' => $tanggal->format('Y-m-d'),
                        'nomor_antrean' => $nomorAntrean,
                        'asal_pendaftaran' => 'langsung',
                        'status_kunjungan' => StatusKunjungan::Menunggu->value,
                        'keluhan_awal' => $data['keluhan_awal'] ?? null,
                        'waktu_daftar' => now(),
                    ])->load(['pasien', 'dokter.pengguna']);
                });
            });
        } catch (LockTimeoutException) {
            throw ValidationException::withMessages([
                'tanggal_kunjungan' => 'Sistem sedang memproses pendaftaran lain. Silakan coba kembali.',
            ]);
        }
    }

    /**
     * Mengubah status kunjungan sesuai transisi yang sah.
     */
    public function ubahStatus(Kunjungan $kunjungan, string $status, ?string $alasanBatal = null): Kunjungan
    {
        $statusSekarang = StatusKunjungan::tryFrom($kunjungan->status_kunjungan);
        $statusTujuan = StatusKunjungan::from($status);

        if (! $statusSekarang || ! $statusSekarang->bolehBerubahKe($statusTujuan->value)) {
            throw ValidationException::withMessages([
                'status' => 'Status kunjungan tidak dapat diubah dari "'
                    .($statusSekarang?->label() ?? $kunjungan->status_kunjungan)
                    .'" ke "'.$statusTujuan->label().'".',
            ]);
        }

        if ($statusTujuan === StatusKunjungan::Batal && blank($alasanBatal)) {
            throw ValidationException::withMessages([
                'alasan_batal' => 'Alasan pembatalan wajib diisi.',
            ]);
        }

        $data = ['status_kunjungan' => $statusTujuan->value];

        if ($statusTujuan === StatusKunjungan::Dipanggil && ! $kunjungan->waktu_dipanggil) {
            $data['waktu_dipanggil'] = now();
        }

        if ($statusTujuan === StatusKunjungan::Selesai && ! $kunjungan->waktu_selesai) {
            $data['waktu_selesai'] = now();
        }

        if ($statusTujuan === StatusKunjungan::Batal) {
            $data['alasan_batal'] = $alasanBatal;
        }

        $kunjungan->update($data);

        return $kunjungan->refresh();
    }

    /**
     * Menandai pemeriksaan selesai.
     */
    public function selesaikan(Kunjungan $kunjungan): Kunjungan
    {
        if ($kunjungan->status_kunjungan === StatusKunjungan::Selesai->value) {
            throw ValidationException::withMessages([
                'status' => 'Kunjungan ini sudah selesai.',
            ]);
        }

        if (! in_array($kunjungan->status_kunjungan, StatusKunjungan::aktif(), true)) {
            throw ValidationException::withMessages([
                'status' => 'Kunjungan ini tidak dapat diselesaikan pada status saat ini.',
            ]);
        }

        $kunjungan->update([
            'status_kunjungan' => StatusKunjungan::Selesai->value,
            'waktu_selesai' => $kunjungan->waktu_selesai ?? now(),
        ]);

        return $kunjungan->refresh();
    }

    /**
     * Menyimpan rekam medis dan menyelesaikan kunjungan.
     *
     * @param  array<string, mixed>  $data
     */
    public function simpanPemeriksaan(Kunjungan $kunjungan, array $data): RekamMedis
    {
        if ($kunjungan->rekamMedis()->exists()) {
            throw ValidationException::withMessages([
                'kunjungan' => 'Rekam medis untuk kunjungan ini sudah tersedia.',
            ]);
        }

        $bolehDiperiksa = in_array($kunjungan->status_kunjungan, StatusKunjungan::aktif(), true)
            || $kunjungan->status_kunjungan === StatusKunjungan::Selesai->value;

        if (! $bolehDiperiksa) {
            throw ValidationException::withMessages([
                'kunjungan' => 'Kunjungan ini tidak dapat diperiksa dengan status saat ini.',
            ]);
        }

        return DB::transaction(function () use ($kunjungan, $data) {
            $rekamMedis = $kunjungan->rekamMedis()->create($data);

            $kunjungan->update([
                'status_kunjungan' => StatusKunjungan::Selesai->value,
                'waktu_selesai' => $kunjungan->waktu_selesai ?? now(),
            ]);

            return $rekamMedis;
        });
    }
}
