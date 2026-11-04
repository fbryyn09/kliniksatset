<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Obat extends Model
{
    use HasFactory;

    protected $table = 'obat';

    protected $fillable = [
        'kode_obat',
        'nama_obat',
        'kategori',
        'satuan',
        'stok',
        'stok_minimum',
        'harga_beli',
        'harga_jual',
        'tanggal_kedaluwarsa',
        'status_aktif',
    ];

    protected function casts(): array
    {
        return [
            'stok' => 'integer',
            'stok_minimum' => 'integer',
            'harga_beli' => 'decimal:2',
            'harga_jual' => 'decimal:2',
            'tanggal_kedaluwarsa' => 'date',
            'status_aktif' => 'boolean',
        ];
    }

    public function riwayatStok(): HasMany
    {
        return $this->hasMany(
            RiwayatStokObat::class,
            'obat_id'
        );
    }

    public function detailResep(): HasMany
    {
        return $this->hasMany(DetailResep::class, 'obat_id');
    }
}
