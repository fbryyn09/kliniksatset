<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tagihan extends Model
{
    protected $table = 'tagihan';

    protected $fillable = [
        'kunjungan_id',
        'nomor_tagihan',
        'biaya_pemeriksaan',
        'biaya_obat',
        'biaya_tindakan',
        'biaya_lainnya',
        'total_tagihan',
        'status_tagihan',
    ];

    protected function casts(): array
    {
        return [
            'biaya_pemeriksaan' => 'decimal:2',
            'biaya_obat' => 'decimal:2',
            'biaya_tindakan' => 'decimal:2',
            'biaya_lainnya' => 'decimal:2',
            'total_tagihan' => 'decimal:2',
        ];
    }

    public function kunjungan(): BelongsTo
    {
        return $this->belongsTo(Kunjungan::class, 'kunjungan_id');
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(Pembayaran::class, 'tagihan_id');
    }

    public function totalDibayar(): float
    {
        return (float) $this->pembayaran->sum('jumlah_bayar');
    }

    public function sisaTagihan(): float
    {
        return max(0, (float) $this->total_tagihan - $this->totalDibayar());
    }
}
