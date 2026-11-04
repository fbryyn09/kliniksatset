<?php

namespace App\Http\Controllers;

use App\Enums\StatusKunjungan;
use App\Models\Dokter;
use App\Models\JadwalDokter;
use App\Models\Kunjungan;
use App\Models\LogAktivitas;
use App\Models\Pasien;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class KunjunganController extends Controller
{
    /**
     * Daftar kunjungan beserta filter operasional.
     */
    public function index(Request $request)
    {
        $filter = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'tanggal' => ['nullable', 'date'],
            'dokter_id' => ['nullable', 'integer', 'exists:dokter,id'],
            'status' => ['nullable', Rule::in(StatusKunjungan::values())],
        ]);

        $kunjungan = Kunjungan::with(['pasien', 'dokter.pengguna'])
            ->when($filter['q'] ?? null, function ($query, $q) {
                $query->whereHas('pasien', function ($pasien) use ($q) {
                    $pasien->where('nama_pasien', 'like', "%{$q}%")
                        ->orWhere('nik', 'like', "%{$q}%")
                        ->orWhere('nomor_rekam_medis', 'like', "%{$q}%");
                });
            })
            ->when($filter['tanggal'] ?? null, fn ($query, $tanggal) => $query->whereDate('tanggal_kunjungan', $tanggal))
            ->when($filter['dokter_id'] ?? null, fn ($query, $dokter) => $query->where('dokter_id', $dokter))
            ->when($filter['status'] ?? null, fn ($query, $status) => $query->where('status_kunjungan', $status))
            ->latest('tanggal_kunjungan')
            ->latest('nomor_antrean')
            ->paginate(10)
            ->withQueryString();

        $dokter = Dokter::with('pengguna')
            ->whereHas('pengguna', fn ($query) => $query->where('status_aktif', true))
            ->get();

        return view('admin.kunjungan.index', [
            'kunjungan' => $kunjungan,
            'dokter' => $dokter,
            'filter' => $filter,
            'statusOptions' => StatusKunjungan::options(),
        ]);
    }

    /**
     * Menampilkan formulir pendaftaran kunjungan.
     */
    public function create()
    {
        return view('admin.kunjungan.create');
    }

    /**
     * Mencari pasien berdasarkan NIK.
     */
    public function cariPasien(Request $request): JsonResponse
    {
        $request->validate([
            'nik' => ['required', 'digits:16'],
        ]);

        $pasien = Pasien::where('nik', $request->nik)->first();

        if (! $pasien) {
            return response()->json([
                'ditemukan' => false,
                'pesan' => 'Pasien belum terdaftar. Silakan lengkapi identitas pasien.',
            ]);
        }

        return response()->json([
            'ditemukan' => true,
            'pesan' => 'Data pasien ditemukan.',
            'pasien' => [
                'nik' => $pasien->nik,
                'nama_pasien' => $pasien->nama_pasien,
                'tanggal_lahir' => $pasien->tanggal_lahir?->format('Y-m-d'),
                'jenis_kelamin' => $pasien->jenis_kelamin,
                'nomor_telepon' => $pasien->nomor_telepon,
                'alamat' => $pasien->alamat,
                'pekerjaan' => $pasien->pekerjaan,
            ],
        ]);
    }

    /**
     * Menampilkan dokter yang masih memiliki jadwal dan kuota pada tanggal tertentu.
     */
    public function daftarDokter(Request $request): JsonResponse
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
            ->filter(function ($item) use ($tanggal) {
                $jumlahKunjungan = Kunjungan::where('dokter_id', $item->dokter_id)
                    ->whereDate('tanggal_kunjungan', $tanggal)
                    ->whereNotIn('status_kunjungan', [
                        StatusKunjungan::Batal->value,
                        StatusKunjungan::TidakHadir->value,
                    ])
                    ->count();

                return $jumlahKunjungan < $item->kuota_pasien;
            })
            ->values()
            ->map(function ($item) {
                return [
                    'dokter_id' => $item->dokter_id,
                    'nama_dokter' => $item->dokter->pengguna->nama_pengguna,
                    'spesialisasi' => $item->dokter->spesialisasi,
                    'jam_mulai' => substr($item->jam_mulai, 0, 5),
                    'jam_selesai' => substr($item->jam_selesai, 0, 5),
                    'kuota_pasien' => $item->kuota_pasien,
                ];
            });

        return response()->json($jadwal);
    }

    /**
     * Menyimpan pendaftaran kunjungan baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nik' => ['required', 'digits:16'],
            'nama_pasien' => ['required', 'string', 'max:255'],
            'tanggal_lahir' => ['required', 'date', 'before_or_equal:today'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'nomor_telepon' => ['nullable', 'string', 'max:20'],
            'alamat' => ['nullable', 'string'],
            'pekerjaan' => ['nullable', 'string', 'max:100'],
            'dokter_id' => ['required', 'exists:dokter,id'],
            'tanggal_kunjungan' => ['required', 'date', 'after_or_equal:today'],
            'keluhan_awal' => ['nullable', 'string'],
        ]);

        $tanggal = Carbon::parse($validated['tanggal_kunjungan']);
        $hari = $this->namaHari($tanggal);

        $lock = Cache::lock('klinik_kunjungan_'.$tanggal->format('Ymd'), 15);

        try {
            $lock->block(10, function () use ($validated, $tanggal, $hari) {
                DB::transaction(function () use ($validated, $tanggal, $hari) {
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

                    $pasien = Pasien::where('nik', $validated['nik'])
                        ->lockForUpdate()
                        ->first();

                    if (! $pasien) {
                        $nomorRekamMedis = 'RM-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));

                        $pasien = Pasien::create([
                            'nomor_rekam_medis' => $nomorRekamMedis,
                            'nik' => $validated['nik'],
                            'nama_pasien' => $validated['nama_pasien'],
                            'tanggal_lahir' => $validated['tanggal_lahir'],
                            'jenis_kelamin' => $validated['jenis_kelamin'],
                            'nomor_telepon' => $validated['nomor_telepon'],
                            'alamat' => $validated['alamat'],
                            'pekerjaan' => $validated['pekerjaan'],
                        ]);
                    }

                    $nomorAntrean = (Kunjungan::whereDate(
                        'tanggal_kunjungan',
                        $tanggal->format('Y-m-d')
                    )->max('nomor_antrean') ?? 0) + 1;

                    Kunjungan::create([
                        'pasien_id' => $pasien->id,
                        'dokter_id' => $jadwal->dokter_id,
                        'tanggal_kunjungan' => $tanggal->format('Y-m-d'),
                        'nomor_antrean' => $nomorAntrean,
                        'asal_pendaftaran' => 'langsung',
                        'status_kunjungan' => StatusKunjungan::Menunggu->value,
                        'keluhan_awal' => $validated['keluhan_awal'] ?? null,
                        'waktu_daftar' => now(),
                    ]);
                });
            });
        } catch (LockTimeoutException) {
            throw ValidationException::withMessages([
                'tanggal_kunjungan' => 'Sistem sedang memproses pendaftaran lain. Silakan coba kembali.',
            ]);
        }

        LogAktivitas::catat(
            'kunjungan_dibuat',
            'Mendaftarkan kunjungan pasien '.$validated['nama_pasien'].' pada '
                .$validated['tanggal_kunjungan'].'.'
        );

        return redirect()
            ->route('kunjungan.index')
            ->with('success', 'Pendaftaran kunjungan berhasil disimpan.');
    }

    /**
     * Detail kunjungan untuk admin.
     */
    public function show($id)
    {
        $kunjungan = Kunjungan::with([
            'pasien',
            'dokter.pengguna',
            'rekamMedis',
            'resep.detailResep.obat',
            'tagihan.pembayaran',
        ])->findOrFail($id);

        return view('admin.kunjungan.show', compact('kunjungan'));
    }

    /**
     * Mengubah status kunjungan (panggil, tidak hadir, batal, selesai).
     */
    public function updateStatus(Request $request, $id)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(StatusKunjungan::values())],
            'alasan_batal' => ['nullable', 'string', 'max:500'],
        ]);

        $kunjungan = Kunjungan::findOrFail($id);
        $statusSekarang = StatusKunjungan::tryFrom($kunjungan->status_kunjungan);
        $statusTujuan = StatusKunjungan::from($validated['status']);

        if (! $statusSekarang || ! $statusSekarang->bolehBerubahKe($statusTujuan->value)) {
            return back()->with(
                'error',
                'Status kunjungan tidak dapat diubah dari "'.$statusSekarang?->label().'" ke "'.$statusTujuan->label().'".'
            );
        }

        if ($statusTujuan === StatusKunjungan::Batal && blank($validated['alasan_batal'] ?? null)) {
            return back()->with('error', 'Alasan pembatalan wajib diisi.');
        }

        $data = ['status_kunjungan' => $statusTujuan->value];

        if ($statusTujuan === StatusKunjungan::Dipanggil && ! $kunjungan->waktu_dipanggil) {
            $data['waktu_dipanggil'] = now();
        }

        if ($statusTujuan === StatusKunjungan::Selesai && ! $kunjungan->waktu_selesai) {
            $data['waktu_selesai'] = now();
        }

        if ($statusTujuan === StatusKunjungan::Batal) {
            $data['alasan_batal'] = $validated['alasan_batal'];
        }

        $kunjungan->update($data);

        LogAktivitas::catat(
            'kunjungan_status',
            'Mengubah status kunjungan #'.$kunjungan->id.' menjadi '.$statusTujuan->label().'.'
        );

        return back()->with('success', 'Status kunjungan berhasil diubah menjadi '.$statusTujuan->label().'.');
    }

    /**
     * Tiket antrean pasien untuk dicetak.
     */
    public function tiket($id)
    {
        $kunjungan = Kunjungan::with(['pasien', 'dokter.pengguna'])->findOrFail($id);

        return view('admin.kunjungan.tiket', compact('kunjungan'));
    }

    /**
     * Antrean pasien milik dokter yang sedang login.
     */
    public function antreanDokter()
    {
        $dokter = Dokter::where('pengguna_id', Auth::id())->firstOrFail();

        $kunjungan = Kunjungan::with(['pasien', 'rekamMedis'])
            ->where('dokter_id', $dokter->id)
            ->whereDate('tanggal_kunjungan', today())
            ->orderBy('nomor_antrean')
            ->paginate(10);

        return view('dokter.antrean.index', compact('kunjungan'));
    }

    /**
     * Detail kunjungan pasien untuk dokter.
     */
    public function detailKunjunganDokter($id)
    {
        $dokter = Dokter::where('pengguna_id', Auth::id())->firstOrFail();

        $kunjungan = Kunjungan::with([
            'pasien',
            'dokter.pengguna',
            'rekamMedis',
            'resep.detailResep.obat',
            'tagihan.pembayaran',
        ])
            ->where('dokter_id', $dokter->id)
            ->where('id', $id)
            ->firstOrFail();

        return view('dokter.kunjungan.show', compact('kunjungan'));
    }

    /**
     * Menandai kunjungan selesai langsung dari antrean atau dashboard dokter.
     */
    public function selesaikanPemeriksaan($id)
    {
        $dokter = Dokter::where('pengguna_id', Auth::id())->firstOrFail();

        $kunjungan = Kunjungan::where('dokter_id', $dokter->id)
            ->where('id', $id)
            ->firstOrFail();

        if ($kunjungan->status_kunjungan === StatusKunjungan::Selesai->value) {
            return back()->with('error', 'Kunjungan ini sudah selesai.');
        }

        if (! in_array($kunjungan->status_kunjungan, StatusKunjungan::aktif(), true)) {
            return back()->with('error', 'Kunjungan ini tidak dapat diselesaikan pada status saat ini.');
        }

        $punyaRekamMedis = $kunjungan->rekamMedis()->exists();

        $kunjungan->update([
            'status_kunjungan' => StatusKunjungan::Selesai->value,
            'waktu_selesai' => $kunjungan->waktu_selesai ?? now(),
        ]);

        LogAktivitas::catat(
            'kunjungan_selesai',
            'Menyelesaikan pemeriksaan kunjungan #'.$kunjungan->id.'.'
        );

        return back()->with(
            'success',
            $punyaRekamMedis
                ? 'Pemeriksaan pasien berhasil diselesaikan.'
                : 'Kunjungan ditandai selesai tanpa rekam medis. Lengkapi rekam medis bila diperlukan.'
        );
    }

    /**
     * Formulir pemeriksaan pasien.
     */
    public function formPemeriksaan($id)
    {
        $dokter = Dokter::where('pengguna_id', Auth::id())->firstOrFail();

        $kunjungan = Kunjungan::with(['pasien', 'rekamMedis'])
            ->where('dokter_id', $dokter->id)
            ->where('id', $id)
            ->firstOrFail();

        if ($kunjungan->rekamMedis) {
            return redirect()
                ->route('dokter.kunjungan.show', $kunjungan->id)
                ->with('error', 'Pasien pada kunjungan ini sudah diperiksa.');
        }

        $bolehDiperiksa = in_array($kunjungan->status_kunjungan, StatusKunjungan::aktif(), true)
            || $kunjungan->status_kunjungan === StatusKunjungan::Selesai->value;

        if (! $bolehDiperiksa) {
            return redirect()
                ->route('dokter.kunjungan.show', $kunjungan->id)
                ->with('error', 'Kunjungan ini tidak dapat diperiksa dengan status saat ini.');
        }

        return view('dokter.kunjungan.pemeriksaan', compact('kunjungan'));
    }

    /**
     * Menyimpan hasil pemeriksaan pasien.
     */
    public function simpanPemeriksaan(Request $request, $id)
    {
        $dokter = Dokter::where('pengguna_id', Auth::id())->firstOrFail();

        $kunjungan = Kunjungan::where('dokter_id', $dokter->id)
            ->where('id', $id)
            ->firstOrFail();

        if ($kunjungan->rekamMedis()->exists()) {
            return redirect()
                ->route('dokter.kunjungan.show', $kunjungan->id)
                ->with('error', 'Rekam medis untuk kunjungan ini sudah tersedia.');
        }

        $bolehDiperiksa = in_array($kunjungan->status_kunjungan, StatusKunjungan::aktif(), true)
            || $kunjungan->status_kunjungan === StatusKunjungan::Selesai->value;

        if (! $bolehDiperiksa) {
            return back()->with('error', 'Kunjungan ini tidak dapat diperiksa dengan status saat ini.');
        }

        $validated = $request->validate([
            'keluhan' => ['required', 'string', 'max:2000'],
            'hasil_pemeriksaan' => ['required', 'string', 'max:5000'],
            'berat_badan' => ['nullable', 'numeric', 'min:0', 'max:500'],
            'tinggi_badan' => ['nullable', 'numeric', 'min:0', 'max:300'],
            'suhu_tubuh' => ['nullable', 'numeric', 'min:20', 'max:50'],
            'tekanan_darah' => ['nullable', 'string', 'max:50'],
            'diagnosis' => ['required', 'string', 'max:2000'],
            'catatan_dokter' => ['nullable', 'string', 'max:5000'],
        ]);

        DB::transaction(function () use ($kunjungan, $validated) {
            $kunjungan->rekamMedis()->create($validated);

            $kunjungan->update([
                'status_kunjungan' => StatusKunjungan::Selesai->value,
                'waktu_selesai' => $kunjungan->waktu_selesai ?? now(),
            ]);
        });

        LogAktivitas::catat(
            'rekam_medis_dibuat',
            'Menyimpan rekam medis kunjungan #'.$kunjungan->id.' dengan diagnosis '
                .$validated['diagnosis'].'.'
        );

        return redirect()
            ->route('dokter.kunjungan.show', $kunjungan->id)
            ->with('success', 'Pemeriksaan pasien berhasil disimpan.');
    }

    private function namaHari(Carbon $tanggal): string
    {
        $namaHari = [
            1 => 'senin',
            2 => 'selasa',
            3 => 'rabu',
            4 => 'kamis',
            5 => 'jumat',
            6 => 'sabtu',
            7 => 'minggu',
        ];

        return $namaHari[$tanggal->dayOfWeekIso];
    }
}
