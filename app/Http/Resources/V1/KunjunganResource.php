<?php

namespace App\Http\Resources\V1;

use App\Enums\StatusKunjungan;
use App\Models\Kunjungan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Kunjungan
 */
class KunjunganResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'pasien_id' => $this->pasien_id,
            'dokter_id' => $this->dokter_id,
            'tanggal_kunjungan' => $this->tanggal_kunjungan?->toDateString(),
            'nomor_antrean' => (int) $this->nomor_antrean,
            'asal_pendaftaran' => $this->asal_pendaftaran,
            'status_kunjungan' => $this->status_kunjungan,
            'status_label' => StatusKunjungan::labelFor((string) $this->status_kunjungan),
            'keluhan_awal' => $this->keluhan_awal,
            'waktu_daftar' => $this->waktu_daftar?->toIso8601String(),
            'waktu_dipanggil' => $this->waktu_dipanggil?->toIso8601String(),
            'waktu_selesai' => $this->waktu_selesai?->toIso8601String(),
            'alasan_batal' => $this->alasan_batal,
            'pasien' => new PasienResource($this->whenLoaded('pasien')),
            'dokter' => new DokterResource($this->whenLoaded('dokter')),
            'rekam_medis' => new RekamMedisResource($this->whenLoaded('rekamMedis')),
            'resep' => new ResepResource($this->whenLoaded('resep')),
            'tagihan' => new TagihanResource($this->whenLoaded('tagihan')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
