<?php

namespace App\Http\Controllers;

use App\Enums\StatusKunjungan;
use App\Enums\StatusPendaftaranOnline;
use App\Models\Dokter;
use App\Models\JadwalDokter;
use App\Models\Kunjungan;
use App\Models\LogAktivitas;
use App\Models\Pasien;
use App\Models\PendaftaranOnline;
use App\Models\PersetujuanKetentuan;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PendaftaranOnlineController extends Controller
{
    /**
     * Formulir pendaftaran online untuk pasien baru maupun lama.
     */
    public function create()
    {
        return view('pendaftaran-online.create', [
            'tanggalHariIni' => today()->toDateString(),
        ]);
    }

    /**
     * Daftar dokter yang masih memiliki sisa kuota pada tanggal tertentu.
     */
    public function jadwal(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tanggal_kunjungan' => ['required', 'date', 'after_or_equal:today'],
        ]);

        $tanggal = Carbon::parse($validated['tanggal_kunjungan']);
        $hari = $this->namaHari($tanggal);

        $jadwal = JadwalDokter::with('dokter.pengguna')
            ->where('hari', $hari)
            ->where('status_aktif', true)
            ->whereHas('dokter.pengguna', function ($query) {
                $query->where('status_aktif', true);
            })
            ->get()
            ->map(function (JadwalDokter $item) use ($tanggal) {
                $terpakai = $this->slotTerpakai($item->dokter_id, $tanggal);

                return [
                    'dokter_id' => $item->dokter_id,
                    'nama_dokter' => $item->dokter->pengguna->nama_pengguna,
                    'spesialisasi' => $item->dokter->spesialisasi,
                    'jam_mulai' => substr($item->jam_mulai, 0, 5),
                    'jam_selesai' => substr($item->jam_selesai, 0, 5),
                    'kuota_pasien' => $item->kuota_pasien,
                    'sisa_kuota' => max(0, $item->kuota_pasien - $terpakai),
                ];
            })
            ->filter(fn (array $item) => $item['sisa_kuota'] > 0)
            ->sortBy('nama_dokter')
            ->values();

        return response()->json($jadwal);
    }

    /**
     * Mencari data pasien lama berdasarkan NIK agar formulir dapat terisi otomatis.
     */
    public function cekPasien(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nik' => ['required', 'digits:16'],
        ]);

        $pasien = Pasien::where('nik', $validated['nik'])->first();

        if (! $pasien) {
            return response()->json([
                'ditemukan' => false,
                'pesan' => 'Pasien baru. Silakan lengkapi data diri di bawah.',
            ]);
        }

        return response()->json([
            'ditemukan' => true,
            'pesan' => 'Data pasien ditemukan. Periksa kembali lalu lengkapi keluhan Anda.',
            'pasien' => [
                'nama_pasien' => $pasien->nama_pasien,
                'tanggal_lahir' => $pasien->tanggal_lahir?->format('Y-m-d'),
                'jenis_kelamin' => $pasien->jenis_kelamin,
                'nomor_telepon' => $pasien->nomor_telepon,
                'alamat' => $pasien->alamat,
                'nomor_rekam_medis' => $pasien->nomor_rekam_medis,
            ],
        ]);
    }

    /**
     * Menyimpan permohonan pendaftaran online.
     */
    public function store(Request $request)
    {
        $aturan = [
            'nik' => ['required', 'digits:16'],
            'nama_pasien' => ['required', 'string', 'max:255'],
            'tanggal_lahir' => ['required', 'date', 'before_or_equal:today'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'nomor_telepon' => ['required', 'string', 'max:20'],
            'alamat' => ['nullable', 'string', 'max:1000'],
            'dokter_id' => ['required', 'integer', 'exists:dokter,id'],
            'tanggal_kunjungan' => ['required', 'date', 'after_or_equal:today'],
            'keluhan_awal' => ['nullable', 'string', 'max:1000'],
        ];

        if (config('ketentuan.wajib.pendaftaran')) {
            $aturan['setuju_ketentuan'] = ['accepted'];
            $aturan['versi_ketentuan'] = ['required', 'string', 'in:'.config('ketentuan.versi')];
        }

        $validated = $request->validate($aturan, [
            'setuju_ketentuan.accepted' => 'Anda harus menyetujui Syarat & Ketentuan pendaftaran.',
            'versi_ketentuan.in' => 'Versi Syarat & Ketentuan tidak berlaku. Muat ulang halaman dan coba lagi.',
        ]);

        $tanggal = Carbon::parse($validated['tanggal_kunjungan']);
        $hari = $this->namaHari($tanggal);

        $lock = Cache::lock('klinik_kunjungan_'.$tanggal->format('Ymd'), 15);

        try {
            $lock->block(10, function () use ($validated, $tanggal, $hari, $request) {
                DB::transaction(function () use ($validated, $tanggal, $hari, $request) {
                    $jadwal = JadwalDokter::where('dokter_id', $validated['dokter_id'])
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

                    $terpakai = $this->slotTerpakai($jadwal->dokter_id, $tanggal);

                    if ($terpakai >= $jadwal->kuota_pasien) {
                        throw ValidationException::withMessages([
                            'dokter_id' => 'Kuota dokter pada tanggal tersebut sudah penuh.',
                        ]);
                    }

                    $sudahMendaftar = PendaftaranOnline::where('nik', $validated['nik'])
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

                    $pasien = Pasien::where('nik', $validated['nik'])->first();

                    $pendaftaran = PendaftaranOnline::create([
                        'nik' => $validated['nik'],
                        'nama_pasien' => $validated['nama_pasien'],
                        'tanggal_lahir' => $validated['tanggal_lahir'],
                        'jenis_kelamin' => $validated['jenis_kelamin'],
                        'nomor_telepon' => $validated['nomor_telepon'],
                        'alamat' => $validated['alamat'] ?? null,
                        'dokter_id' => $jadwal->dokter_id,
                        'tanggal_kunjungan' => $tanggal->toDateString(),
                        'keluhan_awal' => $validated['keluhan_awal'] ?? null,
                        'status_pendaftaran' => StatusPendaftaranOnline::MenungguVerifikasi->value,
                        'pasien_id' => $pasien?->id,
                    ]);

                    if (config('ketentuan.wajib.pendaftaran')) {
                        PersetujuanKetentuan::catat(
                            'pendaftaran_online',
                            (string) config('ketentuan.versi'),
                            $request,
                            null,
                            $pendaftaran->id
                        );
                    }

                    LogAktivitas::catat(
                        'pendaftaran_online_dibuat',
                        'Pendaftaran online #'.$pendaftaran->id.' atas nama '.$pendaftaran->nama_pasien.'.'
                    );
                });
            });
        } catch (LockTimeoutException) {
            throw ValidationException::withMessages([
                'tanggal_kunjungan' => 'Sistem sedang memproses pendaftaran lain. Silakan coba kembali.',
            ]);
        }

        return redirect()
            ->route('pendaftaran-online.status', [
                'nik' => $validated['nik'],
                'tanggal_lahir' => $validated['tanggal_lahir'],
            ])
            ->with('success', 'Pendaftaran online berhasil dikirim dan sedang menunggu verifikasi petugas.');
    }

    /**
     * Halaman cek status pendaftaran online berdasarkan NIK dan tanggal lahir.
     */
    public function status(Request $request)
    {
        $filter = [
            'nik' => $request->query('nik'),
            'tanggal_lahir' => $request->query('tanggal_lahir'),
        ];

        $hasil = collect();

        if (filled($filter['nik']) || filled($filter['tanggal_lahir'])) {
            $validated = $request->validate([
                'nik' => ['required', 'digits:16'],
                'tanggal_lahir' => ['required', 'date'],
            ]);

            $hasil = PendaftaranOnline::with(['dokter.pengguna', 'pasien'])
                ->where('nik', $validated['nik'])
                ->whereDate('tanggal_lahir', $validated['tanggal_lahir'])
                ->latest('created_at')
                ->latest('id')
                ->get();
        }

        return view('pendaftaran-online.status', [
            'filter' => $filter,
            'hasil' => $hasil,
        ]);
    }

    /**
     * Menghitung slot terpakai: kunjungan aktif + pendaftaran online yang belum dikonversi.
     */
    private function slotTerpakai(int $dokterId, Carbon $tanggal): int
    {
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
            ->count();

        return (int) $jumlahKunjungan + (int) $jumlahOnline;
    }

    private function namaHari(Carbon $tanggal): string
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
}
