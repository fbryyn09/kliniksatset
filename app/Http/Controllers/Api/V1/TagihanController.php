<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\StatusKunjungan;
use App\Enums\StatusResep;
use App\Enums\StatusTagihan;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\PembayaranResource;
use App\Http\Resources\V1\TagihanResource;
use App\Models\Kunjungan;
use App\Models\LogAktivitas;
use App\Models\Pembayaran;
use App\Models\Tagihan;
use App\Services\TagihanService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TagihanController extends Controller
{
    public function __construct(private readonly TagihanService $tagihanService) {}

    /**
     * Daftar tagihan pasien.
     */
    public function index(Request $request): JsonResponse
    {
        $filter = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(StatusTagihan::values())],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $tagihan = Tagihan::with(['kunjungan.pasien', 'pembayaran'])
            ->when($filter['q'] ?? null, function ($query, $q) {
                $query->where(function ($subQuery) use ($q) {
                    $subQuery->where('nomor_tagihan', 'like', "%{$q}%")
                        ->orWhereHas('kunjungan.pasien', function ($pasien) use ($q) {
                            $pasien->where('nama_pasien', 'like', "%{$q}%")
                                ->orWhere('nik', 'like', "%{$q}%")
                                ->orWhere('nomor_rekam_medis', 'like', "%{$q}%");
                        });
                });
            })
            ->when($filter['status'] ?? null, fn ($query, $status) => $query->where('status_tagihan', $status))
            ->latest('created_at')
            ->latest('id')
            ->paginate((int) ($filter['per_page'] ?? 10))
            ->withQueryString();

        $ringkasan = [
            'total_tagihan' => (float) Tagihan::sum('total_tagihan'),
            'belum_bayar' => Tagihan::where('status_tagihan', StatusTagihan::BelumBayar->value)->count(),
            'sebagian' => Tagihan::where('status_tagihan', StatusTagihan::Sebagian->value)->count(),
            'lunas' => Tagihan::where('status_tagihan', StatusTagihan::Lunas->value)->count(),
        ];

        return response()->json([
            'success' => true,
            'message' => 'Daftar tagihan berhasil diambil.',
            'data' => TagihanResource::collection(collect($tagihan->items()))->resolve(),
            'meta' => [
                'current_page' => $tagihan->currentPage(),
                'per_page' => $tagihan->perPage(),
                'last_page' => $tagihan->lastPage(),
                'total' => $tagihan->total(),
                'from' => $tagihan->firstItem(),
                'to' => $tagihan->lastItem(),
                'ringkasan' => $ringkasan,
            ],
        ]);
    }

    /**
     * Kunjungan yang belum memiliki tagihan.
     */
    public function kunjunganTersedia(): JsonResponse
    {
        $kunjungan = Kunjungan::with(['pasien', 'resep.detailResep'])
            ->whereDoesntHave('tagihan')
            ->whereNotIn('status_kunjungan', [
                StatusKunjungan::Batal->value,
                StatusKunjungan::TidakHadir->value,
            ])
            ->latest('tanggal_kunjungan')
            ->latest('id')
            ->limit(100)
            ->get()
            ->map(fn (Kunjungan $item) => [
                'id' => $item->id,
                'tanggal_kunjungan' => $item->tanggal_kunjungan?->toDateString(),
                'status_kunjungan' => $item->status_kunjungan,
                'pasien' => [
                    'id' => $item->pasien?->id,
                    'nama_pasien' => $item->pasien?->nama_pasien,
                    'nomor_rekam_medis' => $item->pasien?->nomor_rekam_medis,
                ],
                'biaya_obat' => $item->resep
                    && $item->resep->status_resep !== StatusResep::Dibatalkan->value
                        ? $item->resep->totalBiaya()
                        : 0.0,
            ]);

        return ApiResponse::sukses(
            $kunjungan,
            'Daftar kunjungan tanpa tagihan berhasil diambil.'
        );
    }

    /**
     * Membuat tagihan baru.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kunjungan_id' => ['required', 'integer', 'exists:kunjungan,id'],
            'biaya_pemeriksaan' => ['required', 'numeric', 'min:0'],
            'biaya_tindakan' => ['nullable', 'numeric', 'min:0'],
            'biaya_lainnya' => ['nullable', 'numeric', 'min:0'],
        ]);

        $tagihan = $this->tagihanService->buat($validated);

        LogAktivitas::catat(
            'tagihan_dibuat',
            'Membuat tagihan '.$tagihan->nomor_tagihan.' sebesar Rp '
                .number_format((float) $tagihan->total_tagihan, 0, ',', '.').' melalui API.',
            'berhasil',
            $request->user()
        );

        return ApiResponse::sukses(
            (new TagihanResource($tagihan))->resolve($request),
            'Tagihan berhasil dibuat.',
            201
        );
    }

    /**
     * Detail tagihan dan riwayat pembayaran.
     */
    public function show(Request $request, Tagihan $tagihan): JsonResponse
    {
        $tagihan->load([
            'kunjungan.pasien',
            'kunjungan.dokter.pengguna',
            'kunjungan.resep.detailResep.obat',
            'pembayaran.pengguna',
        ]);

        return ApiResponse::sukses(
            (new TagihanResource($tagihan))->resolve($request),
            'Detail tagihan berhasil diambil.'
        );
    }

    /**
     * Mencatat pembayaran tagihan.
     */
    public function bayar(Request $request, Tagihan $tagihan): JsonResponse
    {
        $validated = $request->validate([
            'jumlah_bayar' => ['required', 'numeric', 'min:0.01'],
            'metode_pembayaran' => ['required', Rule::in([
                'tunai',
                'transfer',
                'debit',
                'kredit',
                'qris',
            ])],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $pembayaran = $this->tagihanService->bayar(
            $tagihan,
            $validated,
            $request->user()->id
        );

        LogAktivitas::catat(
            'pembayaran_dicatat',
            'Mencatat pembayaran tagihan #'.$tagihan->id.' sebesar Rp '
                .number_format((float) $validated['jumlah_bayar'], 0, ',', '.')
                .' melalui '.$validated['metode_pembayaran'].' (API).',
            'berhasil',
            $request->user()
        );

        $tagihan->refresh()->load(['kunjungan.pasien', 'pembayaran.pengguna']);

        return ApiResponse::sukses([
            'pembayaran' => (new PembayaranResource($pembayaran))->resolve($request),
            'tagihan' => (new TagihanResource($tagihan))->resolve($request),
        ], 'Pembayaran berhasil dicatat.', 201);
    }

    /**
     * Riwayat pembayaran suatu tagihan.
     */
    public function pembayaran(Request $request, Tagihan $tagihan): JsonResponse
    {
        $pembayaran = Pembayaran::with('pengguna')
            ->where('tagihan_id', $tagihan->id)
            ->latest('tanggal_pembayaran')
            ->get();

        return ApiResponse::sukses(
            PembayaranResource::collection($pembayaran)->resolve(),
            'Riwayat pembayaran berhasil diambil.'
        );
    }
}
