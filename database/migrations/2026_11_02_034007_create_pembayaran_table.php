<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id();

            $table->foreignId('tagihan_id')
                ->constrained('tagihan');

            $table->foreignId('pengguna_id')
                ->constrained('pengguna');

            $table->string('nomor_pembayaran')->unique();

            $table->decimal('jumlah_bayar', 12, 2);

            $table->string('metode_pembayaran', 30);

            $table->dateTime('tanggal_pembayaran');

            $table->text('keterangan')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
    }
};