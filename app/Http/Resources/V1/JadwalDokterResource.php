<?php

namespace App\Http\Resources\V1;

use App\Models\JadwalDokter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin JadwalDokter
 */
class JadwalDokterResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'dokter_id' => $this->dokter_id,
            'hari' => $this->hari,
            'jam_mulai' => substr((string) $this->jam_mulai, 0, 5),
            'jam_selesai' => substr((string) $this->jam_selesai, 0, 5),
            'kuota_pasien' => (int) $this->kuota_pasien,
            'status_aktif' => (bool) $this->status_aktif,
            'dokter' => new DokterResource($this->whenLoaded('dokter')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
