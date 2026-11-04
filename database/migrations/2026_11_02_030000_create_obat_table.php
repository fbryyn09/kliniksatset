<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('obat', function (Blueprint $table) {
            $table->id();

            $table->string('kode_obat')->unique();
            $table->string('nama_obat');
            $table->string('kategori')->nullable();

            $table->string('satuan');
            $table->integer('stok')->default(0);
            $table->integer('stok_minimum')->default(5);

            $table->decimal('harga_beli', 12, 2)->default(0);
            $table->decimal('harga_jual', 12, 2)->default(0);

            $table->date('tanggal_kedaluwarsa')->nullable();
            $table->boolean('status_aktif')->default(true);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('obat');
    }
};
