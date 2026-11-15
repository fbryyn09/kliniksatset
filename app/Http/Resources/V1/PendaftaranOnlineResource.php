<?php

namespace App\Http\Resources\V1;

use App\Enums\StatusPendaftaranOnline;
use App\Models\PendaftaranOnline;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin PendaftaranOnline
 */
class PendaftaranOnlineResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nik' => $this->nik,
            'nama_pasien' => $this->nama_pasien,
            'tanggal_lahir' => $this->tanggal_lahir?->toDateString(),
            'jenis_kelamin' => $this->jenis_kelamin,
            'nomor_telepon' => $this->nomor_telepon,
            'alamat' => $this->alamat,
            'dokter_id' => $this->dokter_id,
            'tanggal_kunjungan' => $this->tanggal_kunjungan?->toDateString(),
            'keluhan_awal' => $this->keluhan_awal,
            'status_pendaftaran' => $this->status_pendaftaran,
            'status_label' => StatusPendaftaranOnline::labelFor((string) $this->status_pendaftaran),
            'alasan_penolakan' => $this->alasan_penolakan,
            'diverifikasi_pada' => $this->diverifikasi_pada?->toIso8601String(),
            'pasien_id' => $this->pasien_id,
            'dokter' => new DokterResource($this->whenLoaded('dokter')),
            'pasien' => new PasienResource($this->whenLoaded('pasien')),
            'admin' => new PenggunaResource($this->whenLoaded('admin')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
