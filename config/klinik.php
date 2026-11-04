<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Biaya Pemeriksaan Default
    |--------------------------------------------------------------------------
    |
    | Nilai awal biaya pemeriksaan saat tagihan kunjungan dibuat. Nilai ini
    | masih dapat disesuaikan oleh petugas sebelum tagihan disimpan.
    |
    */

    'biaya_pemeriksaan_default' => (float) env('KLINIK_BIAYA_PEMERIKSAAN', 50000),

];
