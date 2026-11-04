<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PendaftaranOnline extends Model
{
    protected $table = 'pendaftaran_online';

    protected $fillable = [
        'nik',
        'nama_pasien',
        'tanggal_lahir',
        'jenis_kelamin',
        'nomor_telepon',
        'alamat',
        'dokter_id',
        'tanggal_kunjungan',
        'keluhan_awal',
        'kode_otp_hash',
        'otp_kedaluwarsa',
        'percobaan_otp',
        'otp_terverifikasi_pada',
        'status_pendaftaran',
        'diverifikasi_oleh',
        'diverifikasi_pada',
        'alasan_penolakan',
        'pasien_id',
    ];

    protected $hidden = [
        'kode_otp_hash',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'tanggal_kunjungan' => 'date',
            'otp_kedaluwarsa' => 'datetime',
            'otp_terverifikasi_pada' => 'datetime',
            'diverifikasi_pada' => 'datetime',
            'percobaan_otp' => 'integer',
        ];
    }

    public function dokter(): BelongsTo
    {
        return $this->belongsTo(Dokter::class, 'dokter_id');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    public function pasien(): BelongsTo
    {
        return $this->belongsTo(Pasien::class, 'pasien_id');
    }
}
