<?php

namespace App\Http\Resources\V1;

use App\Models\Pembayaran;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Pembayaran
 */
class PembayaranResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tagihan_id' => $this->tagihan_id,
            'pengguna_id' => $this->pengguna_id,
            'nomor_pembayaran' => $this->nomor_pembayaran,
            'jumlah_bayar' => (float) $this->jumlah_bayar,
            'metode_pembayaran' => $this->metode_pembayaran,
            'tanggal_pembayaran' => $this->tanggal_pembayaran?->toIso8601String(),
            'keterangan' => $this->keterangan,
            'pengguna' => new PenggunaResource($this->whenLoaded('pengguna')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
