<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Versi Dokumen Ketentuan
    |--------------------------------------------------------------------------
    |
    | Satu versi untuk seluruh dokumen gabungan. Naikkan nilai ini (misalnya
    | lewat KETENTUAN_VERSI) ketika isi ketentuan berubah agar persetujuan
    | baru dapat diminta pada interaksi berikutnya.
    |
    */

    'versi' => env('KETENTUAN_VERSI', '2026-11-18'),

    /*
    |--------------------------------------------------------------------------
    | Kanal yang Mewajibkan Persetujuan
    |--------------------------------------------------------------------------
    */

    'wajib' => [
        'login_web' => (bool) env('KETENTUAN_WAJIB_LOGIN_WEB', true),
        'login_api' => (bool) env('KETENTUAN_WAJIB_LOGIN_API', true),
        'pendaftaran' => (bool) env('KETENTUAN_WAJIB_PENDAFTARAN', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Dokumen Gabungan
    |--------------------------------------------------------------------------
    */

    'dokumen' => [
        'judul' => 'Syarat dan Ketentuan Penggunaan Layanan Klinik',
        'berlaku_mulai' => env('KETENTUAN_VERSI', '2026-11-18'),
        'ringkasan' => 'Dokumen ini mengatur ketentuan penggunaan sistem internal oleh staf klinik dan ketentuan pendaftaran online oleh pasien.',
        'bagian' => [
            [
                'id' => 'ketentuan-staf',
                'judul' => 'Ketentuan Penggunaan Sistem (Staf)',
                'sasaran' => 'Berlaku bagi admin, super admin, dokter, dan petugas klinik yang mengakses sistem.',
                'poin' => [
                    'Akun bersifat pribadi, tidak boleh dipinjamkan atau dibagikan kepada pihak lain.',
                    'Pengguna wajib menjaga kerahasiaan kata sandi dan autentikasi dua faktor (2FA), serta segera melaporkan jika terjadi dugaan akses tidak sah.',
                    'Data pasien, rekam medis, resep, tagihan, dan informasi operasional klinik bersifat rahasia dan hanya boleh diakses sesuai tugas serta kewenangan.',
                    'Dilarang menyalin, mengekspor, atau menyebarkan data di luar kebutuhan layanan klinik dan tanpa kewenangan yang sah.',
                    'Pengguna wajib mengakhiri sesi (logout) saat selesai bekerja dan mematuhi kebijakan batas waktu tidak aktif (idle timeout) demi keamanan.',
                    'Setiap aktivitas penting dapat dicatat dalam log audit. Pelanggaran ketentuan dapat berakibat pembatasan, penonaktifan akun, dan/atau tindak lanjut sesuai kebijakan klinik.',
                ],
            ],
            [
                'id' => 'ketentuan-pasien',
                'judul' => 'Ketentuan Pendaftaran Online (Pasien)',
                'sasaran' => 'Berlaku bagi pasien atau wali yang mengirimkan pendaftaran melalui kanal online.',
                'poin' => [
                    'Data yang diisi harus benar, akurat, dan merupakan data diri sendiri atau orang yang Anda wakili secara sah sebagai wali.',
                    'Dengan mendaftar, Anda memberikan persetujuan pemrosesan data yang diperlukan untuk keperluan pelayanan, verifikasi, dan administrasi klinik.',
                    'Pendaftaran online bersifat permohonan dan berstatus menunggu verifikasi petugas hingga dinyatakan diterima; pendaftaran bukan jaminan jadwal sebelum diverifikasi.',
                    'Jadwal praktik dokter, nomor antrean, dan ketersediaan kuota dapat berubah mengikuti kondisi operasional klinik.',
                    'Dilarang mengirimkan pendaftaran palsu, ganda yang menyesatkan, atau menggunakan identitas pihak lain tanpa hak.',
                    'Informasi kontak yang Anda berikan dapat digunakan untuk keperluan konfirmasi dan pelayanan terkait pendaftaran ini.',
                ],
            ],
        ],
        'catatan' => 'Bukti persetujuan (versi, waktu, alamat IP, dan peramban) disimpan untuk keperluan audit dan keamanan sistem.',
    ],

];
