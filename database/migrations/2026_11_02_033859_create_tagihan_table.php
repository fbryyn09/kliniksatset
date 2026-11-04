<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tagihan', function (Blueprint $table) {
            $table->id();

            $table->foreignId('kunjungan_id')
                ->unique()
                ->constrained('kunjungan');

            $table->string('nomor_tagihan')->unique();

            $table->decimal('biaya_pemeriksaan', 12, 2)
                ->default(0);

            $table->decimal('biaya_obat', 12, 2)
                ->default(0);

            $table->decimal('biaya_tindakan', 12, 2)
                ->default(0);

            $table->decimal('biaya_lainnya', 12, 2)
                ->default(0);

            $table->decimal('total_tagihan', 12, 2)
                ->default(0);

            $table->string('status_tagihan', 20)
                ->default('belum_bayar');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tagihan');
    }
};