<?php

namespace App\Http\Resources\V1;

use App\Models\LogAktivitas;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin LogAktivitas
 */
class LogAktivitasResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'pengguna_id' => $this->pengguna_id,
            'aktivitas' => $this->aktivitas,
            'deskripsi' => $this->deskripsi,
            'alamat_ip' => $this->alamat_ip,
            'user_agent' => $this->user_agent,
            'status' => $this->status,
            'pengguna' => new PenggunaResource($this->whenLoaded('pengguna')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
