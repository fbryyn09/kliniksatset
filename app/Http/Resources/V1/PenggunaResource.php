<?php

namespace App\Http\Resources\V1;

use App\Models\Pengguna;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Pengguna
 */
class PenggunaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nama_pengguna' => $this->nama_pengguna,
            'email' => $this->email,
            'status_aktif' => (bool) $this->status_aktif,
            'must_change_password' => (bool) $this->must_change_password,
            'two_factor_aktif' => $this->hasTwoFactorEnabled(),
            'diblokir_pada' => $this->diblokir_pada?->toIso8601String(),
            'terkunci_sampai' => $this->terkunci_sampai?->toIso8601String(),
            'peran' => $this->whenLoaded('peran', fn () => [
                'id' => $this->peran->id,
                'nama_peran' => $this->peran->nama_peran,
                'keterangan' => $this->peran->keterangan,
            ]),
            'dokter' => new DokterResource($this->whenLoaded('dokter')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
