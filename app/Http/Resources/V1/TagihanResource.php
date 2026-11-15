<?php

namespace App\Http\Resources\V1;

use App\Enums\StatusTagihan;
use App\Models\Tagihan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Tagihan
 */
class TagihanResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kunjungan_id' => $this->kunjungan_id,
            'nomor_tagihan' => $this->nomor_tagihan,
            'biaya_pemeriksaan' => (float) $this->biaya_pemeriksaan,
            'biaya_obat' => (float) $this->biaya_obat,
            'biaya_tindakan' => (float) $this->biaya_tindakan,
            'biaya_lainnya' => (float) $this->biaya_lainnya,
            'total_tagihan' => (float) $this->total_tagihan,
            'status_tagihan' => $this->status_tagihan,
            'status_label' => StatusTagihan::labelFor((string) $this->status_tagihan),
            'total_dibayar' => $this->whenLoaded('pembayaran', fn () => $this->totalDibayar()),
            'sisa_tagihan' => $this->whenLoaded('pembayaran', fn () => $this->sisaTagihan()),
            'kunjungan' => new KunjunganResource($this->whenLoaded('kunjungan')),
            'pembayaran' => PembayaranResource::collection($this->whenLoaded('pembayaran')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
