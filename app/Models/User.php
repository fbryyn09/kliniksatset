<?php

namespace App\Models;

use App\Enums\NamaPeran;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $table = 'pengguna';

    protected $fillable = [
        'peran_id',
        'nama_pengguna',
        'email',
        'password',
        'status_aktif',
        'gagal_login',
        'jumlah_lockout',
        'terkunci_sampai',
        'diblokir_pada',
        'diblokir_oleh',
        'must_change_password',
        'two_factor_secret',
        'two_factor_confirmed_at',
        'two_factor_recovery_codes',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'status_aktif' => 'boolean',
            'gagal_login' => 'integer',
            'jumlah_lockout' => 'integer',
            'terkunci_sampai' => 'datetime',
            'diblokir_pada' => 'datetime',
            'must_change_password' => 'boolean',
            'two_factor_secret' => 'encrypted',
            'two_factor_confirmed_at' => 'datetime',
            'two_factor_recovery_codes' => 'encrypted:array',
        ];
    }

    public function peran(): BelongsTo
    {
        return $this->belongsTo(Peran::class, 'peran_id');
    }

    public function dokter(): HasOne
    {
        return $this->hasOne(Dokter::class, 'pengguna_id');
    }

    public function pemblokir(): BelongsTo
    {
        return $this->belongsTo(self::class, 'diblokir_oleh');
    }

    public function namaPeran(): ?NamaPeran
    {
        return NamaPeran::tryFrom((string) $this->peran?->nama_peran);
    }

    public function hasRole(NamaPeran|string ...$peran): bool
    {
        $namaPeran = $this->peran?->nama_peran;

        foreach ($peran as $item) {
            $nilai = $item instanceof NamaPeran ? $item->value : $item;

            if ($namaPeran === $nilai) {
                return true;
            }
        }

        return false;
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(NamaPeran::SuperAdmin);
    }

    /**
     * Admin operasional maupun super admin dianggap memiliki akses admin.
     */
    public function isAdmin(): bool
    {
        return $this->hasRole(NamaPeran::Admin, NamaPeran::SuperAdmin);
    }

    public function isDokter(): bool
    {
        return $this->hasRole(NamaPeran::Dokter);
    }

    public function isPetugasKlinik(): bool
    {
        return $this->hasRole(NamaPeran::PetugasKlinik);
    }

    public function isDiblokir(): bool
    {
        return $this->diblokir_pada !== null;
    }

    public function sedangTerkunci(): bool
    {
        return $this->terkunci_sampai instanceof Carbon
            && $this->terkunci_sampai->isFuture();
    }

    public function sisaDetikTerkunci(): int
    {
        if (! $this->sedangTerkunci()) {
            return 0;
        }

        return max(0, (int) now()->diffInSeconds($this->terkunci_sampai, false));
    }

    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_confirmed_at !== null
            && $this->two_factor_secret !== null;
    }

    public function requiresTwoFactor(): bool
    {
        $peranWajib = config('security.two_factor.enforced_roles', []);

        return $this->hasRole(...$peranWajib);
    }
}
