<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rekam_medis', function (Blueprint $table) {
            $table->id();

            $table->foreignId('kunjungan_id')
                ->unique()
                ->constrained('kunjungan');

            $table->text('keluhan')->nullable();

            $table->text('hasil_pemeriksaan')->nullable();

            $table->decimal('berat_badan', 5, 2)->nullable();

            $table->decimal('tinggi_badan', 5, 2)->nullable();

            $table->decimal('suhu_tubuh', 4, 1)->nullable();

            $table->string('tekanan_darah', 20)->nullable();

            $table->text('diagnosis')->nullable();

            $table->text('catatan_dokter')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rekam_medis');
    }
};