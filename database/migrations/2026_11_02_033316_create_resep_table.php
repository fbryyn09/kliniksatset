<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resep', function (Blueprint $table) {
            $table->id();

            $table->foreignId('kunjungan_id')
                ->unique()
                ->constrained('kunjungan');

            $table->foreignId('dokter_id')
                ->constrained('dokter');

            $table->date('tanggal_resep');

            $table->text('catatan_resep')->nullable();

            $table->string('status_resep', 30)
                ->default('menunggu');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resep');
    }
};