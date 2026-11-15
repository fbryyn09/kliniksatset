<?php

namespace App\Http\Resources\V1;

use App\Models\Obat;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Obat
 */
class ObatResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kode_obat' => $this->kode_obat,
            'nama_obat' => $this->nama_obat,
            'kategori' => $this->kategori,
            'satuan' => $this->satuan,
            'stok' => (int) $this->stok,
            'stok_minimum' => (int) $this->stok_minimum,
            'stok_menipis' => $this->stok <= $this->stok_minimum,
            'harga_beli' => (float) $this->harga_beli,
            'harga_jual' => (float) $this->harga_jual,
            'tanggal_kedaluwarsa' => $this->tanggal_kedaluwarsa?->toDateString(),
            'status_aktif' => (bool) $this->status_aktif,
            'riwayat_stok' => RiwayatStokObatResource::collection($this->whenLoaded('riwayatStok')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
