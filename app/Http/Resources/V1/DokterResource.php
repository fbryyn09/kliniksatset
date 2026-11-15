<?php

namespace App\Http\Resources\V1;

use App\Models\Dokter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Dokter
 */
class DokterResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'pengguna_id' => $this->pengguna_id,
            'nama_dokter' => $this->whenLoaded('pengguna', fn () => $this->pengguna->nama_pengguna),
            'email' => $this->whenLoaded('pengguna', fn () => $this->pengguna->email),
            'status_aktif' => $this->whenLoaded('pengguna', fn () => (bool) $this->pengguna->status_aktif),
            'nomor_str' => $this->nomor_str,
            'spesialisasi' => $this->spesialisasi,
            'nomor_telepon' => $this->nomor_telepon,
            'alamat' => $this->alamat,
            'pengguna' => new PenggunaResource($this->whenLoaded('pengguna')),
            'jadwal' => JadwalDokterResource::collection($this->whenLoaded('jadwal')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
