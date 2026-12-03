<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class EmailOtp extends Model
{
    public const PURPOSE_LOGIN = 'login';

    public const PURPOSE_2FA_ACTIVATION = '2fa_activation';

    public const PURPOSE_2FA_DISABLE = '2fa_disable';

    protected $table = 'email_otps';

    protected $fillable = [
        'email',
        'purpose',
        'user_id',
        'otp_hash',
        'expires_at',
        'attempts',
        'is_used',
        'ip_address',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'attempts' => 'integer',
        'is_used' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Cek apakah OTP masih valid (belum expired, belum digunakan, dan attempts belum melebihi batas).
     */
    public function isValid(): bool
    {
        return ! $this->is_used
            && $this->expires_at instanceof Carbon
            && $this->expires_at->isFuture()
            && $this->attempts < (int) config('security.email_otp.max_attempts', 5);
    }

    /**
     * Tandai OTP sebagai sudah digunakan.
     */
    public function markAsUsed(): void
    {
        $this->update(['is_used' => true]);
    }

    /**
     * Tambah percobaan gagal.
     */
    public function incrementAttempt(): void
    {
        $this->increment('attempts');
    }

    /**
     * Cek apakah OTP telah mencapai batas maksimal percobaan.
     */
    public function isMaxAttemptsReached(): bool
    {
        return $this->attempts >= (int) config('security.email_otp.max_attempts', 5);
    }
}
