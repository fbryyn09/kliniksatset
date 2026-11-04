<?php

namespace App\Http\Controllers;

use App\Enums\StatusKunjungan;
use App\Enums\StatusResep;
use App\Enums\StatusTagihan;
use App\Models\Kunjungan;
use App\Models\LogAktivitas;
use App\Models\Pembayaran;
use App\Models\Tagihan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TagihanController extends Controller
{
    /**
     * Daftar tagihan pasien.
     */
    public function index(Request $request)
    {
        $filter = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(StatusTagihan::values())],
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
            ->paginate(10)
            ->withQueryString();

        $ringkasan = [
            'total_tagihan' => Tagihan::sum('total_tagihan'),
            'belum_bayar' => Tagihan::where('status_tagihan', StatusTagihan::BelumBayar->value)->count(),
            'sebagian' => Tagihan::where('status_tagihan', StatusTagihan::Sebagian->value)->count(),
            'lunas' => Tagihan::where('status_tagihan', StatusTagihan::Lunas->value)->count(),
        ];

        return view('farmasi.tagihan.index', [
            'tagihan' => $tagihan,
            'filter' => $filter,
            'ringkasan' => $ringkasan,
            'statusOptions' => StatusTagihan::options(),
        ]);
    }

    /**
     * Formulir pembuatan tagihan.
     */
    public function create(Request $request)
    {
        $daftarKunjungan = Kunjungan::with('pasien')
            ->whereDoesntHave('tagihan')
            ->whereNotIn('status_kunjungan', [
                StatusKunjungan::Batal->value,
                StatusKunjungan::TidakHadir->value,
            ])
            ->latest('tanggal_kunjungan')
            ->latest('id')
            ->limit(100)
            ->get();

        $kunjunganTerpilih = null;
        $biayaObat = 0.0;

        if ($request->filled('kunjungan_id')) {
            $kunjunganTerpilih = Kunjungan::with(['pasien', 'resep.detailResep'])
                ->whereDoesntHave('tagihan')
                ->find($request->integer('kunjungan_id'));

            if ($kunjunganTerpilih?->resep && $kunjunganTerpilih->resep->status_resep !== StatusResep::Dibatalkan->value) {
                $biayaObat = $kunjunganTerpilih->resep->totalBiaya();
            }
        }

        return view('farmasi.tagihan.create', [
            'daftarKunjungan' => $daftarKunjungan,
            'kunjunganTerpilih' => $kunjunganTerpilih,
            'biayaObat' => $biayaObat,
            'biayaPemeriksaanDefault' => (float) config('klinik.biaya_pemeriksaan_default'),
        ]);
    }

    /**
     * Menyimpan tagihan baru untuk kunjungan.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'kunjungan_id' => ['required', 'integer', 'exists:kunjungan,id'],
            'biaya_pemeriksaan' => ['required', 'numeric', 'min:0'],
            'biaya_tindakan' => ['nullable', 'numeric', 'min:0'],
            'biaya_lainnya' => ['nullable', 'numeric', 'min:0'],
        ]);

        $tagihan = DB::transaction(function () use ($validated) {
            $kunjungan = Kunjungan::with('resep.detailResep')
                ->lockForUpdate()
                ->findOrFail($validated['kunjungan_id']);

            if ($kunjungan->tagihan()->exists()) {
                throw ValidationException::withMessages([
                    'kunjungan_id' => 'Kunjungan ini sudah memiliki tagihan.',
                ]);
            }

            $biayaObat = 0.0;

            if ($kunjungan->resep && $kunjungan->resep->status_resep !== StatusResep::Dibatalkan->value) {
                $biayaObat = $kunjungan->resep->totalBiaya();
            }

            $biayaTindakan = (float) ($validated['biaya_tindakan'] ?? 0);
            $biayaLainnya = (float) ($validated['biaya_lainnya'] ?? 0);
            $total = (float) $validated['biaya_pemeriksaan'] + $biayaObat + $biayaTindakan + $biayaLainnya;

            return Tagihan::create([
                'kunjungan_id' => $kunjungan->id,
                'nomor_tagihan' => 'INV-'.now()->format('YmdHis').'-'.strtoupper(Str::random(4)),
                'biaya_pemeriksaan' => $validated['biaya_pemeriksaan'],
                'biaya_obat' => $biayaObat,
                'biaya_tindakan' => $biayaTindakan,
                'biaya_lainnya' => $biayaLainnya,
                'total_tagihan' => $total,
                'status_tagihan' => StatusTagihan::dariTotal($total, 0)->value,
            ]);
        });

        LogAktivitas::catat(
            'tagihan_dibuat',
            'Membuat tagihan '.$tagihan->nomor_tagihan.' sebesar Rp '
                .number_format((float) $tagihan->total_tagihan, 0, ',', '.').'.'
        );

        return redirect()
            ->route('tagihan.show', $tagihan->id)
            ->with('success', 'Tagihan berhasil dibuat.');
    }

    /**
     * Detail tagihan dan riwayat pembayaran.
     */
    public function show($id)
    {
        $tagihan = Tagihan::with([
            'kunjungan.pasien',
            'kunjungan.dokter.pengguna',
            'kunjungan.resep.detailResep.obat',
            'pembayaran.pengguna',
        ])->findOrFail($id);

        return view('farmasi.tagihan.show', compact('tagihan'));
    }

    /**
     * Mencatat pembayaran tagihan.
     */
    public function bayar(Request $request, $id)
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

        DB::transaction(function () use ($validated, $id) {
            $tagihan = Tagihan::lockForUpdate()->findOrFail($id);

            $totalDibayar = (float) Pembayaran::where('tagihan_id', $tagihan->id)
                ->sum('jumlah_bayar');

            $sisaTagihan = (float) $tagihan->total_tagihan - $totalDibayar;
            $jumlahBayar = (float) $validated['jumlah_bayar'];

            if ($sisaTagihan <= 0) {
                throw ValidationException::withMessages([
                    'jumlah_bayar' => 'Tagihan ini sudah lunas.',
                ]);
            }

            if ($jumlahBayar > $sisaTagihan) {
                throw ValidationException::withMessages([
                    'jumlah_bayar' => 'Jumlah pembayaran melebihi sisa tagihan (Rp '.number_format($sisaTagihan, 0, ',', '.').').',
                ]);
            }

            Pembayaran::create([
                'tagihan_id' => $tagihan->id,
                'pengguna_id' => Auth::id(),
                'nomor_pembayaran' => 'PAY-'.now()->format('YmdHis').'-'.strtoupper(Str::random(4)),
                'jumlah_bayar' => $jumlahBayar,
                'metode_pembayaran' => $validated['metode_pembayaran'],
                'tanggal_pembayaran' => now(),
                'keterangan' => $validated['keterangan'] ?? null,
            ]);

            $totalDibayarBaru = $totalDibayar + $jumlahBayar;

            $tagihan->update([
                'status_tagihan' => StatusTagihan::dariTotal(
                    (float) $tagihan->total_tagihan,
                    $totalDibayarBaru
                )->value,
            ]);
        });

        LogAktivitas::catat(
            'pembayaran_dicatat',
            'Mencatat pembayaran tagihan #'.$id.' sebesar Rp '
                .number_format((float) $validated['jumlah_bayar'], 0, ',', '.')
                .' melalui '.$validated['metode_pembayaran'].'.'
        );

        return back()->with('success', 'Pembayaran berhasil dicatat.');
    }
}
