<?php

namespace App\Http\Resources\V1;

use App\Models\RekamMedis;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin RekamMedis
 */
class RekamMedisResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kunjungan_id' => $this->kunjungan_id,
            'keluhan' => $this->keluhan,
            'hasil_pemeriksaan' => $this->hasil_pemeriksaan,
            'berat_badan' => $this->berat_badan,
            'tinggi_badan' => $this->tinggi_badan,
            'suhu_tubuh' => $this->suhu_tubuh,
            'tekanan_darah' => $this->tekanan_darah,
            'diagnosis' => $this->diagnosis,
            'catatan_dokter' => $this->catatan_dokter,
            'kunjungan' => new KunjunganResource($this->whenLoaded('kunjungan')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
