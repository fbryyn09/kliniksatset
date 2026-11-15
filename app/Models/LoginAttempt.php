<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoginAttempt extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'pengguna_id',
        'email',
        'alamat_ip',
        'user_agent',
        'berhasil',
        'alasan',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'berhasil' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengguna_id');
    }

    /**
     * Mencatat percobaan login tanpa menggagalkan proses autentikasi.
     */
    public static function catat(
        string $email,
        bool $berhasil,
        ?string $alasan = null,
        ?int $penggunaId = null
    ): void {
        try {
            static::create([
                'pengguna_id' => $penggunaId,
                'email' => $email,
                'alamat_ip' => request()->ip(),
                'user_agent' => mb_substr((string) request()->userAgent(), 0, 500),
                'berhasil' => $berhasil,
                'alasan' => $alasan,
                'created_at' => now(),
            ]);
        } catch (\Throwable) {
            // Pencatatan forensik tidak boleh menggagalkan proses login.
        }
    }
}
