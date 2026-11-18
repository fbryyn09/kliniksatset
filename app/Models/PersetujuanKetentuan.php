<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PersetujuanKetentuan extends Model
{
    protected $table = 'persetujuan_ketentuan';

    protected $fillable = [
        'jenis',
        'versi',
        'pengguna_id',
        'pendaftaran_id',
        'alamat_ip',
        'user_agent',
        'diterima_pada',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'diterima_pada' => 'datetime',
        ];
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengguna_id');
    }

    public function pendaftaran(): BelongsTo
    {
        return $this->belongsTo(PendaftaranOnline::class, 'pendaftaran_id');
    }

    public static function catat(
        string $jenis,
        string $versi,
        ?Request $request = null,
        ?int $penggunaId = null,
        ?int $pendaftaranId = null
    ): self {
        return static::create([
            'jenis' => $jenis,
            'versi' => $versi,
            'pengguna_id' => $penggunaId ?? Auth::id(),
            'pendaftaran_id' => $pendaftaranId,
            'alamat_ip' => $request?->ip(),
            'user_agent' => $request ? substr((string) $request->userAgent(), 0, 512) : null,
            'diterima_pada' => now(),
        ]);
    }

    public static function sudahMenyetujui(int $penggunaId, string $versi): bool
    {
        return static::query()
            ->where('pengguna_id', $penggunaId)
            ->where('versi', $versi)
            ->exists();
    }
}
