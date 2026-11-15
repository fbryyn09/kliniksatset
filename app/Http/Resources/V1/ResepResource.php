<?php

namespace App\Http\Resources\V1;

use App\Enums\StatusResep;
use App\Models\Resep;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Resep
 */
class ResepResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kunjungan_id' => $this->kunjungan_id,
            'dokter_id' => $this->dokter_id,
            'tanggal_resep' => $this->tanggal_resep?->toDateString(),
            'catatan_resep' => $this->catatan_resep,
            'status_resep' => $this->status_resep,
            'status_label' => StatusResep::labelFor((string) $this->status_resep),
            'detail_resep' => DetailResepResource::collection($this->whenLoaded('detailResep')),
            'total_biaya' => $this->whenLoaded(
                'detailResep',
                fn () => $this->totalBiaya()
            ),
            'kunjungan' => new KunjunganResource($this->whenLoaded('kunjungan')),
            'dokter' => new DokterResource($this->whenLoaded('dokter')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
