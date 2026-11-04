<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_stok_obat', function (Blueprint $table) {
            $table->id();

            $table->foreignId('obat_id')
                ->constrained('obat');

            $table->foreignId('pengguna_id')
                ->nullable()
                ->constrained('pengguna');

            $table->string('jenis_perubahan', 20);

            $table->integer('jumlah');

            $table->integer('stok_sebelum');

            $table->integer('stok_sesudah');

            $table->string('keterangan')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_stok_obat');
    }
};