<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Resep extends Model
{
    use HasFactory;

    protected $table = 'resep';

    protected $fillable = [
        'kunjungan_id',
        'dokter_id',
        'tanggal_resep',
        'catatan_resep',
        'status_resep',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_resep' => 'date',
        ];
    }

    public function kunjungan(): BelongsTo
    {
        return $this->belongsTo(Kunjungan::class, 'kunjungan_id');
    }

    public function dokter(): BelongsTo
    {
        return $this->belongsTo(Dokter::class, 'dokter_id');
    }

    public function detailResep(): HasMany
    {
        return $this->hasMany(DetailResep::class, 'resep_id');
    }

    public function totalBiaya(): float
    {
        return (float) $this->detailResep->sum(
            fn (DetailResep $detail) => $detail->jumlah * (float) $detail->harga_satuan
        );
    }
}
