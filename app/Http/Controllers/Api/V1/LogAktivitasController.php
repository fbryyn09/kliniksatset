<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\LogAktivitasResource;
use App\Models\LogAktivitas;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LogAktivitasController extends Controller
{
    /**
     * Jejak aktivitas pengguna beserta filter audit.
     */
    public function index(Request $request): JsonResponse
    {
        $filter = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'aktivitas' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:berhasil,gagal'],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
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
            ->paginate((int) ($filter['per_page'] ?? 20))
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

        return response()->json([
            'success' => true,
            'message' => 'Log aktivitas berhasil diambil.',
            'data' => LogAktivitasResource::collection(collect($log->items()))->resolve(),
            'meta' => [
                'current_page' => $log->currentPage(),
                'per_page' => $log->perPage(),
                'last_page' => $log->lastPage(),
                'total' => $log->total(),
                'from' => $log->firstItem(),
                'to' => $log->lastItem(),
                'ringkasan' => $ringkasan,
                'aktivitas_options' => $aktivitasOptions,
                'status_options' => [
                    'berhasil' => 'Berhasil',
                    'gagal' => 'Gagal',
                ],
            ],
        ]);
    }
}
