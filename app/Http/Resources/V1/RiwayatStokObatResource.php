<?php

namespace App\Http\Resources\V1;

use App\Enums\JenisPerubahanStok;
use App\Models\RiwayatStokObat;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin RiwayatStokObat
 */
class RiwayatStokObatResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'obat_id' => $this->obat_id,
            'pengguna_id' => $this->pengguna_id,
            'jenis_perubahan' => $this->jenis_perubahan,
            'jenis_label' => JenisPerubahanStok::labelFor((string) $this->jenis_perubahan),
            'jumlah' => (int) $this->jumlah,
            'stok_sebelum' => (int) $this->stok_sebelum,
            'stok_sesudah' => (int) $this->stok_sesudah,
            'keterangan' => $this->keterangan,
            'pengguna' => new PenggunaResource($this->whenLoaded('pengguna')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
