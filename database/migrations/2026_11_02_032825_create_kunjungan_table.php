<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kunjungan', function (Blueprint $table) {
            $table->id();

            $table->foreignId('pasien_id')
                ->constrained('pasien');

            $table->foreignId('dokter_id')
                ->nullable()
                ->constrained('dokter');

            $table->date('tanggal_kunjungan');

            $table->integer('nomor_antrean');

            $table->string('asal_pendaftaran', 20)
                ->default('langsung');

            $table->string('status_kunjungan', 30)
                ->default('menunggu');

            $table->text('keluhan_awal')->nullable();

            $table->timestamps();

            $table->unique([
                'tanggal_kunjungan',
                'nomor_antrean'
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kunjungan');
    }
};