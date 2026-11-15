<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Idle / Sleep Timeout
    |--------------------------------------------------------------------------
    |
    | Pengguna yang tidak melakukan aktivitas selama durasi ini (detik) akan
    | otomatis dikeluarkan dari sistem. Peringatan ditampilkan sebelum logout.
    |
    */

    'idle_timeout' => (int) env('SECURITY_IDLE_TIMEOUT', 300),

    'idle_warning' => (int) env('SECURITY_IDLE_WARNING', 60),

    /*
    |--------------------------------------------------------------------------
    | Brute Force Protection
    |--------------------------------------------------------------------------
    |
    | Setelah sejumlah percobaan gagal, akun dikunci sementara. Jika setelah
    | masa kunci habis pengguna masih gagal lagi, akun diblokir permanen dan
    | hanya dapat diaktifkan kembali oleh admin/super admin.
    |
    */

    'login' => [
        'max_attempts' => (int) env('SECURITY_LOGIN_MAX_ATTEMPTS', 5),
        'lockout_minutes' => (int) env('SECURITY_LOGIN_LOCKOUT_MINUTES', 5),
        'ip_max_attempts' => (int) env('SECURITY_LOGIN_IP_MAX_ATTEMPTS', 30),
        'attempt_retention_days' => (int) env('SECURITY_LOGIN_ATTEMPT_RETENTION_DAYS', 90),
    ],

    /*
    |--------------------------------------------------------------------------
    | Two Factor Authentication (TOTP)
    |--------------------------------------------------------------------------
    |
    | Daftar peran yang wajib mengaktifkan 2FA. Pisahkan dengan koma.
    | Kosongkan untuk menonaktifkan kewajiban 2FA.
    |
    */

    'two_factor' => [
        'enforced_roles' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('SECURITY_2FA_ENFORCED_ROLES', 'super_admin,admin'))
        ))),
        'window' => (int) env('SECURITY_2FA_WINDOW', 1),
        'recovery_codes' => (int) env('SECURITY_2FA_RECOVERY_CODES', 8),
        'max_challenge_attempts' => (int) env('SECURITY_2FA_MAX_ATTEMPTS', 5),
    ],

    /*
    |--------------------------------------------------------------------------
    | Password Policy
    |--------------------------------------------------------------------------
    */

    'password' => [
        'min_length' => (int) env('SECURITY_PASSWORD_MIN_LENGTH', 12),
    ],

];
