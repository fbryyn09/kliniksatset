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
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class VerifikasiPendaftaranController extends Controller
{
    /**
     * Antrean pendaftaran online yang perlu diverifikasi petugas.
     */
    public function index(Request $request)
    {
        $filter = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(StatusPendaftaranOnline::values())],
            'tanggal' => ['nullable', 'date'],
            'dokter_id' => ['nullable', 'integer', 'exists:dokter,id'],
        ]);

        $pendaftaran = PendaftaranOnline::with(['dokter.pengguna', 'pasien'])
            ->when($filter['q'] ?? null, function ($query, $q) {
                $query->where(function ($subQuery) use ($q) {
                    $subQuery->where('nama_pasien', 'like', "%{$q}%")
                        ->orWhere('nik', 'like', "%{$q}%")
                        ->orWhere('nomor_telepon', 'like', "%{$q}%");
                });
            })
            ->when(
                $filter['status'] ?? null,
                fn ($query, $status) => $query->where('status_pendaftaran', $status)
            )
            ->when(
                $filter['tanggal'] ?? null,
                fn ($query, $tanggal) => $query->whereDate('tanggal_kunjungan', $tanggal)
            )
            ->when(
                $filter['dokter_id'] ?? null,
                fn ($query, $dokter) => $query->where('dokter_id', $dokter)
            )
            ->latest('created_at')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $ringkasan = [
            'menunggu_verifikasi' => PendaftaranOnline::where(
                'status_pendaftaran',
                StatusPendaftaranOnline::MenungguVerifikasi->value
            )->count(),
            'diterima' => PendaftaranOnline::where(
                'status_pendaftaran',
                StatusPendaftaranOnline::Diterima->value
            )->count(),
            'hadir' => PendaftaranOnline::where(
                'status_pendaftaran',
                StatusPendaftaranOnline::Hadir->value
            )->count(),
            'ditolak' => PendaftaranOnline::where(
                'status_pendaftaran',
                StatusPendaftaranOnline::Ditolak->value
            )->count(),
        ];

        $dokter = Dokter::with('pengguna')
            ->whereHas('pengguna', fn ($query) => $query->where('status_aktif', true))
            ->get();

        return view('petugas.pendaftaran-online.index', [
            'pendaftaran' => $pendaftaran,
            'filter' => $filter,
            'ringkasan' => $ringkasan,
            'dokter' => $dokter,
            'statusOptions' => StatusPendaftaranOnline::options(),
        ]);
    }

    /**
     * Detail permohonan pendaftaran online.
     */
    public function show($id)
    {
        $pendaftaran = PendaftaranOnline::with([
            'dokter.pengguna',
            'pasien',
            'admin',
        ])->findOrFail($id);

        $kunjungan = null;

        if ($pendaftaran->pasien_id) {
            $kunjungan = Kunjungan::where('pasien_id', $pendaftaran->pasien_id)
                ->where('dokter_id', $pendaftaran->dokter_id)
                ->whereDate('tanggal_kunjungan', $pendaftaran->tanggal_kunjungan)
                ->latest('id')
                ->first();
        }

        return view('petugas.pendaftaran-online.show', compact('pendaftaran', 'kunjungan'));
    }

    /**
     * Menerima permohonan pendaftaran online.
     */
    public function terima($id)
    {
        $pendaftaran = PendaftaranOnline::findOrFail($id);

        if (! $this->bolehBerubah($pendaftaran, StatusPendaftaranOnline::Diterima)) {
            return back()->with('error', 'Pendaftaran ini tidak dapat diterima pada status saat ini.');
        }

        $pendaftaran->update([
            'status_pendaftaran' => StatusPendaftaranOnline::Diterima->value,
            'diverifikasi_oleh' => Auth::id(),
            'diverifikasi_pada' => now(),
            'alasan_penolakan' => null,
        ]);

        LogAktivitas::catat(
            'pendaftaran_online_diterima',
            'Menerima pendaftaran online #'.$pendaftaran->id.' atas nama '.$pendaftaran->nama_pasien.'.'
        );

        return back()->with('success', 'Pendaftaran online berhasil diterima. Silakan konversi saat pasien hadir.');
    }

    /**
     * Menolak permohonan pendaftaran online beserta alasannya.
     */
    public function tolak(Request $request, $id)
    {
        $validated = $request->validate([
            'alasan_penolakan' => ['required', 'string', 'max:500'],
        ]);

        $pendaftaran = PendaftaranOnline::findOrFail($id);

        if (! $this->bolehBerubah($pendaftaran, StatusPendaftaranOnline::Ditolak)) {
            return back()->with('error', 'Pendaftaran ini tidak dapat ditolak pada status saat ini.');
        }

        $pendaftaran->update([
            'status_pendaftaran' => StatusPendaftaranOnline::Ditolak->value,
            'alasan_penolakan' => $validated['alasan_penolakan'],
            'diverifikasi_oleh' => Auth::id(),
            'diverifikasi_pada' => now(),
        ]);

        LogAktivitas::catat(
            'pendaftaran_online_ditolak',
            'Menolak pendaftaran online #'.$pendaftaran->id.' atas nama '.$pendaftaran->nama_pasien.'.'
        );

        return back()->with('success', 'Pendaftaran online berhasil ditolak.');
    }

    /**
     * Mengubah pendaftaran yang diterima menjadi kunjungan dan nomor antrean.
     */
    public function konversi($id)
    {
        $pendaftaran = PendaftaranOnline::findOrFail($id);

        if ($pendaftaran->status_pendaftaran !== StatusPendaftaranOnline::Diterima->value) {
            return back()->with('error', 'Pendaftaran harus diterima terlebih dahulu sebelum dikonversi.');
        }

        $tanggal = Carbon::parse($pendaftaran->tanggal_kunjungan);
        $hari = $this->namaHari($tanggal);
        $lock = Cache::lock('klinik_kunjungan_'.$tanggal->format('Ymd'), 15);

        try {
            $kunjungan = $lock->block(10, function () use ($id, $tanggal, $hari) {
                return DB::transaction(function () use ($id, $tanggal, $hari) {
                    $pendaftaran = PendaftaranOnline::lockForUpdate()->findOrFail($id);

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

                    $terpakai = $this->slotTerpakai(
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
                        'diverifikasi_oleh' => Auth::id(),
                        'diverifikasi_pada' => now(),
                    ]);

                    LogAktivitas::catat(
                        'pendaftaran_online_konversi',
                        'Mengonversi pendaftaran online #'.$pendaftaran->id.' menjadi kunjungan #'
                            .$kunjungan->id.' dengan nomor antrean '.$nomorAntrean.'.'
                    );

                    return $kunjungan;
                });
            });
        } catch (LockTimeoutException) {
            return back()->with('error', 'Sistem sedang memproses pendaftaran lain. Silakan coba kembali.');
        }

        return redirect()
            ->route('petugas.pendaftaran-online.show', $id)
            ->with('success', 'Pendaftaran berhasil dikonversi menjadi kunjungan dengan nomor antrean '
                .$kunjungan->nomor_antrean.'.');
    }

    private function bolehBerubah(
        PendaftaranOnline $pendaftaran,
        StatusPendaftaranOnline $tujuan
    ): bool {
        $statusSekarang = StatusPendaftaranOnline::tryFrom($pendaftaran->status_pendaftaran);

        return $statusSekarang !== null && $statusSekarang->bolehBerubahKe($tujuan->value);
    }

    private function slotTerpakai(int $dokterId, Carbon $tanggal, ?int $kecualiPendaftaranId = null): int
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
            ->when(
                $kecualiPendaftaranId,
                fn ($query) => $query->where('id', '!=', $kecualiPendaftaranId)
            )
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
