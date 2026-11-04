<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Dokter extends Model
{
    use HasFactory;

    protected $table = 'dokter';

    protected $fillable = [
        'pengguna_id',
        'nomor_str',
        'spesialisasi',
        'nomor_telepon',
        'alamat',
    ];

    // Relasi ke akun pengguna
    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengguna_id');
    }

    // Relasi ke riwayat kunjungan
    public function kunjungan(): HasMany
    {
        return $this->hasMany(Kunjungan::class, 'dokter_id');
    }

    // Relasi ke jadwal praktik
    public function jadwal(): HasMany
    {
        return $this->hasMany(JadwalDokter::class, 'dokter_id');
    }
}
