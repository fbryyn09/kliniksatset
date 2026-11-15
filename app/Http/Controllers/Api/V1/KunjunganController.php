<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\StatusKunjungan;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\KunjunganResource;
use App\Models\Dokter;
use App\Models\Kunjungan;
use App\Models\LogAktivitas;
use App\Models\Pasien;
use App\Services\KunjunganService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class KunjunganController extends Controller
{
    public function __construct(private readonly KunjunganService $kunjunganService) {}

    /**
     * Daftar kunjungan dengan filter operasional.
     */
    public function index(Request $request): JsonResponse
    {
        $filter = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'tanggal' => ['nullable', 'date'],
            'dokter_id' => ['nullable', 'integer', 'exists:dokter,id'],
            'status' => ['nullable', Rule::in(StatusKunjungan::values())],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $kunjungan = Kunjungan::with(['pasien', 'dokter.pengguna'])
            ->when($filter['q'] ?? null, function ($query, $q) {
                $query->whereHas('pasien', function ($pasien) use ($q) {
                    $pasien->where('nama_pasien', 'like', "%{$q}%")
                        ->orWhere('nik', 'like', "%{$q}%")
                        ->orWhere('nomor_rekam_medis', 'like', "%{$q}%");
                });
            })
            ->when(
                $filter['tanggal'] ?? null,
                fn ($query, $tanggal) => $query->whereDate('tanggal_kunjungan', $tanggal)
            )
            ->when($filter['dokter_id'] ?? null, fn ($query, $dokter) => $query->where('dokter_id', $dokter))
            ->when($filter['status'] ?? null, fn ($query, $status) => $query->where('status_kunjungan', $status))
            ->latest('tanggal_kunjungan')
            ->latest('nomor_antrean')
            ->paginate((int) ($filter['per_page'] ?? 10))
            ->withQueryString();

        return ApiResponse::paginasi(
            $kunjungan,
            KunjunganResource::class,
            'Daftar kunjungan berhasil diambil.'
        );
    }

    /**
     * Mencari pasien berdasarkan NIK.
     */
    public function cariPasien(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nik' => ['required', 'digits:16'],
        ]);

        $pasien = Pasien::where('nik', $validated['nik'])->first();

        if (! $pasien) {
            return ApiResponse::sukses(
                ['ditemukan' => false],
                'Pasien belum terdaftar. Silakan lengkapi identitas pasien.',
                404
            );
        }

        return ApiResponse::sukses([
            'ditemukan' => true,
            'pasien' => [
                'id' => $pasien->id,
                'nomor_rekam_medis' => $pasien->nomor_rekam_medis,
                'nik' => $pasien->nik,
                'nama_pasien' => $pasien->nama_pasien,
                'tanggal_lahir' => $pasien->tanggal_lahir?->toDateString(),
                'jenis_kelamin' => $pasien->jenis_kelamin,
                'nomor_telepon' => $pasien->nomor_telepon,
                'alamat' => $pasien->alamat,
                'pekerjaan' => $pasien->pekerjaan,
            ],
        ], 'Data pasien ditemukan.');
    }

    /**
     * Dokter yang masih memiliki kuota pada tanggal tertentu.
     */
    public function daftarDokter(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tanggal_kunjungan' => ['required', 'date', 'after_or_equal:today'],
        ]);

        $tanggal = Carbon::parse($validated['tanggal_kunjungan']);

        return ApiResponse::sukses(
            $this->kunjunganService->daftarDokter($tanggal)->all(),
            'Daftar dokter yang tersedia berhasil diambil.'
        );
    }

    /**
     * Mendaftarkan kunjungan baru.
     */
    public function store(Request $request): JsonResponse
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

        $kunjungan = $this->kunjunganService->simpanPendaftaran($validated);

        LogAktivitas::catat(
            'kunjungan_dibuat',
            'Mendaftarkan kunjungan pasien '.$validated['nama_pasien'].' pada '
                .$validated['tanggal_kunjungan'].' melalui API.',
            'berhasil',
            $request->user()
        );

        return ApiResponse::sukses(
            (new KunjunganResource($kunjungan))->resolve($request),
            'Pendaftaran kunjungan berhasil disimpan.',
            201
        );
    }

    /**
     * Detail kunjungan.
     */
    public function show(Request $request, Kunjungan $kunjungan): JsonResponse
    {
        $kunjungan->load([
            'pasien',
            'dokter.pengguna',
            'rekamMedis',
            'resep.detailResep.obat',
            'tagihan.pembayaran',
        ]);

        return ApiResponse::sukses(
            (new KunjunganResource($kunjungan))->resolve($request),
            'Detail kunjungan berhasil diambil.'
        );
    }

    /**
     * Mengubah status kunjungan.
     */
    public function updateStatus(Request $request, Kunjungan $kunjungan): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(StatusKunjungan::values())],
            'alasan_batal' => ['nullable', 'string', 'max:500'],
        ]);

        $kunjungan = $this->kunjunganService->ubahStatus(
            $kunjungan,
            $validated['status'],
            $validated['alasan_batal'] ?? null
        );

        LogAktivitas::catat(
            'kunjungan_status',
            'Mengubah status kunjungan #'.$kunjungan->id.' menjadi '.$validated['status'].' melalui API.',
            'berhasil',
            $request->user()
        );

        return ApiResponse::sukses(
            (new KunjunganResource($kunjungan->load(['pasien', 'dokter.pengguna'])))->resolve($request),
            'Status kunjungan berhasil diubah.'
        );
    }

    /**
     * Memanggil pasien pada antrean.
     */
    public function panggil(Request $request, Kunjungan $kunjungan): JsonResponse
    {
        return $this->ubahStatusCepat($request, $kunjungan, StatusKunjungan::Dipanggil);
    }

    /**
     * Menandai kunjungan selesai.
     */
    public function selesai(Request $request, Kunjungan $kunjungan): JsonResponse
    {
        return $this->ubahStatusCepat($request, $kunjungan, StatusKunjungan::Selesai);
    }

    /**
     * Membatalkan kunjungan.
     */
    public function batal(Request $request, Kunjungan $kunjungan): JsonResponse
    {
        $validated = $request->validate([
            'alasan_batal' => ['required', 'string', 'max:500'],
        ]);

        $kunjungan = $this->kunjunganService->ubahStatus(
            $kunjungan,
            StatusKunjungan::Batal->value,
            $validated['alasan_batal']
        );

        return ApiResponse::sukses(
            (new KunjunganResource($kunjungan->load(['pasien', 'dokter.pengguna'])))->resolve($request),
            'Kunjungan berhasil dibatalkan.'
        );
    }

    /**
     * Menandai pasien tidak hadir.
     */
    public function tidakHadir(Request $request, Kunjungan $kunjungan): JsonResponse
    {
        return $this->ubahStatusCepat($request, $kunjungan, StatusKunjungan::TidakHadir);
    }

    /**
     * Tiket antrean pasien dalam bentuk data.
     */
    public function tiket(Request $request, Kunjungan $kunjungan): JsonResponse
    {
        $kunjungan->load(['pasien', 'dokter.pengguna']);

        return ApiResponse::sukses([
            'kunjungan_id' => $kunjungan->id,
            'nomor_antrean' => (int) $kunjungan->nomor_antrean,
            'tanggal_kunjungan' => $kunjungan->tanggal_kunjungan?->toDateString(),
            'pasien' => $kunjungan->pasien?->nama_pasien,
            'nomor_rekam_medis' => $kunjungan->pasien?->nomor_rekam_medis,
            'dokter' => $kunjungan->dokter?->pengguna?->nama_pengguna,
            'status' => $kunjungan->status_kunjungan,
        ], 'Tiket antrean berhasil diambil.');
    }

    /**
     * Antrean pasien milik dokter yang sedang login.
     */
    public function antreanDokter(Request $request): JsonResponse
    {
        $dokter = $this->dokterPengguna($request);

        $kunjungan = Kunjungan::with(['pasien', 'rekamMedis'])
            ->where('dokter_id', $dokter->id)
            ->whereDate('tanggal_kunjungan', today())
            ->orderBy('nomor_antrean')
            ->paginate(10);

        return ApiResponse::paginasi(
            $kunjungan,
            KunjunganResource::class,
            'Antrean dokter berhasil diambil.'
        );
    }

    /**
     * Detail kunjungan milik dokter yang sedang login.
     */
    public function detailDokter(Request $request, Kunjungan $kunjungan): JsonResponse
    {
        $dokter = $this->dokterPengguna($request);

        $kunjungan = Kunjungan::with([
            'pasien',
            'dokter.pengguna',
            'rekamMedis',
            'resep.detailResep.obat',
            'tagihan.pembayaran',
        ])
            ->where('dokter_id', $dokter->id)
            ->whereKey($kunjungan->id)
            ->firstOrFail();

        return ApiResponse::sukses(
            (new KunjunganResource($kunjungan))->resolve($request),
            'Detail kunjungan dokter berhasil diambil.'
        );
    }

    /**
     * Menandai pemeriksaan selesai dari sisi dokter.
     */
    public function selesaikanDokterPemeriksaan(Request $request, Kunjungan $kunjungan): JsonResponse
    {
        $dokter = $this->dokterPengguna($request);

        $kunjungan = Kunjungan::where('dokter_id', $dokter->id)
            ->whereKey($kunjungan->id)
            ->firstOrFail();

        $kunjungan = $this->kunjunganService->selesaikan($kunjungan);

        LogAktivitas::catat(
            'kunjungan_selesai',
            'Menyelesaikan pemeriksaan kunjungan #'.$kunjungan->id.' melalui API.',
            'berhasil',
            $request->user()
        );

        return ApiResponse::sukses(
            (new KunjunganResource($kunjungan->load(['pasien', 'dokter.pengguna'])))->resolve($request),
            'Pemeriksaan pasien berhasil diselesaikan.'
        );
    }

    private function ubahStatusCepat(
        Request $request,
        Kunjungan $kunjungan,
        StatusKunjungan $status
    ): JsonResponse {
        $kunjungan = $this->kunjunganService->ubahStatus($kunjungan, $status->value);

        LogAktivitas::catat(
            'kunjungan_status',
            'Mengubah status kunjungan #'.$kunjungan->id.' menjadi '.$status->value.' melalui API.',
            'berhasil',
            $request->user()
        );

        return ApiResponse::sukses(
            (new KunjunganResource($kunjungan->load(['pasien', 'dokter.pengguna'])))->resolve($request),
            'Status kunjungan berhasil diubah menjadi '.$status->label().'.'
        );
    }

    private function dokterPengguna(Request $request): Dokter
    {
        return Dokter::where('pengguna_id', $request->user()->id)->firstOrFail();
    }
}
