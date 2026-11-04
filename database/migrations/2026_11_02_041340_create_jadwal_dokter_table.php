<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_dokter', function (Blueprint $table) {
            $table->id();

            $table->foreignId('dokter_id')
                ->constrained('dokter');

            $table->string('hari', 10);

            $table->time('jam_mulai');

            $table->time('jam_selesai');

            $table->unsignedSmallInteger('kuota_pasien')
                ->default(20);

            $table->boolean('status_aktif')
                ->default(true);

            $table->timestamps();

            $table->unique(['dokter_id', 'hari']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_dokter');
    }
};