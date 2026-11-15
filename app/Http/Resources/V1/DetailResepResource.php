<?php

namespace App\Http\Resources\V1;

use App\Models\DetailResep;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin DetailResep
 */
class DetailResepResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'resep_id' => $this->resep_id,
            'obat_id' => $this->obat_id,
            'jumlah' => (int) $this->jumlah,
            'dosis' => $this->dosis,
            'aturan_pakai' => $this->aturan_pakai,
            'catatan' => $this->catatan,
            'harga_satuan' => (float) $this->harga_satuan,
            'subtotal' => (float) $this->jumlah * (float) $this->harga_satuan,
            'obat' => new ObatResource($this->whenLoaded('obat')),
        ];
    }
}
