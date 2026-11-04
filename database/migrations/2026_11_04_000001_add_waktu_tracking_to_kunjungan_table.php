<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kunjungan', function (Blueprint $table) {
            $table->dateTime('waktu_daftar')->nullable();
            $table->dateTime('waktu_dipanggil')->nullable();
            $table->dateTime('waktu_selesai')->nullable();
            $table->text('alasan_batal')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('kunjungan', function (Blueprint $table) {
            $table->dropColumn([
                'waktu_daftar',
                'waktu_dipanggil',
                'waktu_selesai',
                'alasan_batal',
            ]);
        });
    }
};
