<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class LogAktivitas extends Model
{
    protected $table = 'log_aktivitas';

    protected $fillable = [
        'pengguna_id',
        'aktivitas',
        'deskripsi',
        'alamat_ip',
        'user_agent',
        'status',
    ];

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengguna_id');
    }

    /**
     * Mencatat aktivitas penting tanpa menggagalkan aksi utama.
     */
    public static function catat(
        string $aktivitas,
        ?string $deskripsi = null,
        string $status = 'berhasil',
        ?User $pengguna = null
    ): void {
        try {
            static::create([
                'pengguna_id' => $pengguna?->getKey() ?? Auth::id(),
                'aktivitas' => $aktivitas,
                'deskripsi' => $deskripsi,
                'alamat_ip' => request()->ip(),
                'user_agent' => Str::limit((string) request()->userAgent(), 500),
                'status' => $status,
            ]);
        } catch (\Throwable) {
            // Pencatatan audit tidak boleh menggagalkan proses bisnis.
        }
    }
}
