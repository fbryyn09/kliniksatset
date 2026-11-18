<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\StatusPendaftaranOnline;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\KunjunganResource;
use App\Http\Resources\V1\PendaftaranOnlineResource;
use App\Models\LogAktivitas;
use App\Models\PendaftaranOnline;
use App\Services\PendaftaranOnlineService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PendaftaranOnlineController extends Controller
{
    public function __construct(private readonly PendaftaranOnlineService $pendaftaranService) {}

    /**
     * Daftar dokter yang masih memiliki sisa kuota pada tanggal tertentu.
     */
    public function jadwal(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tanggal_kunjungan' => ['required', 'date', 'after_or_equal:today'],
        ]);

        return ApiResponse::sukses(
            $this->pendaftaranService->jadwal($validated['tanggal_kunjungan'])->all(),
            'Daftar dokter yang tersedia berhasil diambil.'
        );
    }

    /**
     * Mencari data pasien lama berdasarkan NIK.
     */
    public function cekPasien(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nik' => ['required', 'digits:16'],
        ]);

        $pasien = $this->pendaftaranService->cekPasien($validated['nik']);

        if (! $pasien) {
            return ApiResponse::sukses(
                [
                    'ditemukan' => false,
                    'pesan' => 'Pasien baru. Silakan lengkapi data diri.',
                ],
                'Pasien belum terdaftar.'
            );
        }

        return ApiResponse::sukses([
            'ditemukan' => true,
            'pesan' => 'Data pasien ditemukan. Periksa kembali lalu lengkapi keluhan.',
            'pasien' => [
                'nama_pasien' => $pasien->nama_pasien,
                'tanggal_lahir' => $pasien->tanggal_lahir?->toDateString(),
                'jenis_kelamin' => $pasien->jenis_kelamin,
                'nomor_telepon' => $pasien->nomor_telepon,
                'alamat' => $pasien->alamat,
                'nomor_rekam_medis' => $pasien->nomor_rekam_medis,
            ],
        ], 'Data pasien ditemukan.');
    }

    /**
     * Menyimpan permohonan pendaftaran online dari pasien.
     */
    public function store(Request $request): JsonResponse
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
            'versi_ketentuan.in' => 'Versi Syarat & Ketentuan tidak berlaku.',
        ]);

        $data = collect($validated)->except(['setuju_ketentuan', 'versi_ketentuan'])->all();

        $bukti = null;
        if (config('ketentuan.wajib.pendaftaran')) {
            $bukti = [
                'versi' => (string) config('ketentuan.versi'),
                'alamat_ip' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 512),
            ];
        }

        $pendaftaran = $this->pendaftaranService->simpan($data, $bukti);

        LogAktivitas::catat(
            'pendaftaran_online_dibuat',
            'Pendaftaran online #'.$pendaftaran->id.' atas nama '
                .$pendaftaran->nama_pasien.' melalui API.',
            'berhasil',
            $request->user()
        );

        return ApiResponse::sukses(
            (new PendaftaranOnlineResource($pendaftaran))->resolve($request),
            'Pendaftaran online berhasil dikirim dan sedang menunggu verifikasi petugas.',
            201
        );
    }

    /**
     * Status pendaftaran online berdasarkan NIK dan tanggal lahir.
     */
    public function status(Request $request): JsonResponse
    {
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

        return ApiResponse::sukses(
            PendaftaranOnlineResource::collection($hasil)->resolve(),
            'Status pendaftaran online berhasil diambil.'
        );
    }

    /**
     * Antrean pendaftaran online yang perlu diverifikasi petugas.
     */
    public function index(Request $request): JsonResponse
    {
        $filter = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(StatusPendaftaranOnline::values())],
            'tanggal' => ['nullable', 'date'],
            'dokter_id' => ['nullable', 'integer', 'exists:dokter,id'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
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
            ->paginate((int) ($filter['per_page'] ?? 10))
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

        return response()->json([
            'success' => true,
            'message' => 'Antrean pendaftaran online berhasil diambil.',
            'data' => PendaftaranOnlineResource::collection(collect($pendaftaran->items()))->resolve(),
            'meta' => [
                'current_page' => $pendaftaran->currentPage(),
                'per_page' => $pendaftaran->perPage(),
                'last_page' => $pendaftaran->lastPage(),
                'total' => $pendaftaran->total(),
                'from' => $pendaftaran->firstItem(),
                'to' => $pendaftaran->lastItem(),
                'ringkasan' => $ringkasan,
            ],
        ]);
    }

    /**
     * Detail permohonan pendaftaran online.
     */
    public function show(Request $request, PendaftaranOnline $pendaftaran): JsonResponse
    {
        $pendaftaran->load(['dokter.pengguna', 'pasien', 'admin']);

        return ApiResponse::sukses(
            (new PendaftaranOnlineResource($pendaftaran))->resolve($request),
            'Detail pendaftaran online berhasil diambil.'
        );
    }

    /**
     * Menerima permohonan pendaftaran online.
     */
    public function terima(Request $request, PendaftaranOnline $pendaftaran): JsonResponse
    {
        $pendaftaran = $this->pendaftaranService->terima($pendaftaran, $request->user()->id);

        LogAktivitas::catat(
            'pendaftaran_online_diterima',
            'Menerima pendaftaran online #'.$pendaftaran->id.' atas nama '
                .$pendaftaran->nama_pasien.' melalui API.',
            'berhasil',
            $request->user()
        );

        return ApiResponse::sukses(
            (new PendaftaranOnlineResource($pendaftaran->load(['dokter.pengguna', 'pasien'])))
                ->resolve($request),
            'Pendaftaran online berhasil diterima. Silakan konversi saat pasien hadir.'
        );
    }

    /**
     * Menolak permohonan pendaftaran online beserta alasannya.
     */
    public function tolak(Request $request, PendaftaranOnline $pendaftaran): JsonResponse
    {
        $validated = $request->validate([
            'alasan_penolakan' => ['required', 'string', 'max:500'],
        ]);

        $pendaftaran = $this->pendaftaranService->tolak(
            $pendaftaran,
            $validated['alasan_penolakan'],
            $request->user()->id
        );

        LogAktivitas::catat(
            'pendaftaran_online_ditolak',
            'Menolak pendaftaran online #'.$pendaftaran->id.' atas nama '
                .$pendaftaran->nama_pasien.' melalui API.',
            'berhasil',
            $request->user()
        );

        return ApiResponse::sukses(
            (new PendaftaranOnlineResource($pendaftaran->load(['dokter.pengguna', 'pasien'])))
                ->resolve($request),
            'Pendaftaran online berhasil ditolak.'
        );
    }

    /**
     * Mengubah pendaftaran yang diterima menjadi kunjungan dan nomor antrean.
     */
    public function konversi(Request $request, PendaftaranOnline $pendaftaran): JsonResponse
    {
        $kunjungan = $this->pendaftaranService->konversi($pendaftaran, $request->user()->id);

        LogAktivitas::catat(
            'pendaftaran_online_konversi',
            'Mengonversi pendaftaran online #'.$pendaftaran->id.' menjadi kunjungan #'
                .$kunjungan->id.' melalui API.',
            'berhasil',
            $request->user()
        );

        return ApiResponse::sukses(
            [
                'kunjungan' => (new KunjunganResource($kunjungan))->resolve($request),
                'pendaftaran' => (new PendaftaranOnlineResource(
                    $pendaftaran->refresh()->load(['dokter.pengguna', 'pasien'])
                ))->resolve($request),
            ],
            'Pendaftaran berhasil dikonversi menjadi kunjungan dengan nomor antrean '
                .$kunjungan->nomor_antrean.'.',
            201
        );
    }
}
