<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class UserSession extends Model
{
    protected $table = 'user_sessions';

    protected $fillable = [
        'user_id',
        'session_type',
        'session_reference',
        'ip_address',
        'user_agent',
        'device_info',
        'is_confirmed',
        'otp_attempts',
        'confirmed_at',
        'rejected_at',
        'expires_at',
        'last_activity',
    ];

    protected $casts = [
        'is_confirmed' => 'boolean',
        'otp_attempts' => 'integer',
        'confirmed_at' => 'datetime',
        'rejected_at' => 'datetime',
        'expires_at' => 'datetime',
        'last_activity' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Cek apakah session masih aktif dan belum expired.
     */
    public function isActive(): bool
    {
        return $this->expires_at instanceof Carbon
            && $this->expires_at->isFuture();
    }

    /**
     * Cek apakah session sudah ditolak oleh pemilik akun.
     */
    public function isRejected(): bool
    {
        return $this->rejected_at !== null;
    }

    /**
     * Tandai session sebagai sudah dikonfirmasi pemilik akun.
     */
    public function markAsConfirmed(): void
    {
        $this->update([
            'is_confirmed' => true,
            'confirmed_at' => now(),
        ]);
    }

    /**
     * Tandai session sebagai selesai/login berhasil.
     */
    public function markAsLoggedIn(): void
    {
        $this->update([
            'is_confirmed' => true,
            'confirmed_at' => $this->confirmed_at ?? now(),
            'expires_at' => now()->addDays(7),
            'last_activity' => now(),
            'otp_attempts' => 0,
        ]);
    }

    /**
     * Tandai sesi sebagai ditolak pemilik akun.
     */
    public function markAsRejected(): void
    {
        $this->update([
            'is_confirmed' => false,
            'rejected_at' => now(),
        ]);
    }

    /**
     * Tambah percobaan OTP gagal untuk sesi login ini.
     */
    public function incrementOtpAttempt(): int
    {
        $this->increment('otp_attempts');
        $this->refresh();

        return $this->otp_attempts;
    }

    /**
     * Cek apakah percobaan OTP sesi ini sudah mencapai batas.
     */
    public function hasReachedOtpLimit(): bool
    {
        return $this->otp_attempts >= (int) config('security.email_otp.max_attempts', 5);
    }
}
