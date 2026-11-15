<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Peran;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class PeranController extends Controller
{
    /**
     * Daftar peran yang tersedia beserta jumlah penggunanya.
     */
    public function index(): JsonResponse
    {
        $peran = Peran::withCount('pengguna')
            ->orderBy('id')
            ->get()
            ->map(fn (Peran $item) => [
                'id' => $item->id,
                'nama_peran' => $item->nama_peran,
                'keterangan' => $item->keterangan,
                'jumlah_pengguna' => (int) $item->pengguna_count,
            ]);

        return ApiResponse::sukses($peran, 'Daftar peran berhasil diambil.');
    }
}
