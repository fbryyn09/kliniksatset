<?php

namespace App\Http\Controllers;

use App\Models\LogAktivitas;
use Illuminate\Http\Request;

class LogAktivitasController extends Controller
{
    /**
     * Menampilkan jejak aktivitas pengguna beserta filter audit.
     */
    public function index(Request $request)
    {
        $filter = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'aktivitas' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:berhasil,gagal'],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ]);

        $log = LogAktivitas::with('pengguna')
            ->when($filter['q'] ?? null, function ($query, $q) {
                $query->where(function ($subQuery) use ($q) {
                    $subQuery->where('aktivitas', 'like', "%{$q}%")
                        ->orWhere('deskripsi', 'like', "%{$q}%")
                        ->orWhereHas('pengguna', function ($pengguna) use ($q) {
                            $pengguna->where('nama_pengguna', 'like', "%{$q}%")
                                ->orWhere('email', 'like', "%{$q}%");
                        });
                });
            })
            ->when(
                $filter['aktivitas'] ?? null,
                fn ($query, $aktivitas) => $query->where('aktivitas', $aktivitas)
            )
            ->when(
                $filter['status'] ?? null,
                fn ($query, $status) => $query->where('status', $status)
            )
            ->when(
                $filter['dari'] ?? null,
                fn ($query, $dari) => $query->whereDate('created_at', '>=', $dari)
            )
            ->when(
                $filter['sampai'] ?? null,
                fn ($query, $sampai) => $query->whereDate('created_at', '<=', $sampai)
            )
            ->latest('created_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $ringkasan = [
            'total' => LogAktivitas::count(),
            'hari_ini' => LogAktivitas::whereDate('created_at', today())->count(),
            'berhasil' => LogAktivitas::where('status', 'berhasil')->count(),
            'gagal' => LogAktivitas::where('status', 'gagal')->count(),
        ];

        $aktivitasOptions = LogAktivitas::query()
            ->select('aktivitas')
            ->distinct()
            ->orderBy('aktivitas')
            ->pluck('aktivitas');

        return view('laporan.log', [
            'log' => $log,
            'filter' => $filter,
            'ringkasan' => $ringkasan,
            'aktivitasOptions' => $aktivitasOptions,
            'statusOptions' => [
                'berhasil' => 'Berhasil',
                'gagal' => 'Gagal',
            ],
        ]);
    }
}
