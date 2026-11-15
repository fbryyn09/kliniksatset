<?php

namespace App\Http\Resources\V1;

use App\Models\Pasien;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Pasien
 */
class PasienResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nomor_rekam_medis' => $this->nomor_rekam_medis,
            'nik' => $this->nik,
            'nama_pasien' => $this->nama_pasien,
            'tanggal_lahir' => $this->tanggal_lahir?->toDateString(),
            'jenis_kelamin' => $this->jenis_kelamin,
            'jenis_kelamin_label' => $this->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan',
            'nomor_telepon' => $this->nomor_telepon,
            'alamat' => $this->alamat,
            'pekerjaan' => $this->pekerjaan,
            'kunjungan' => KunjunganResource::collection($this->whenLoaded('kunjungan')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
