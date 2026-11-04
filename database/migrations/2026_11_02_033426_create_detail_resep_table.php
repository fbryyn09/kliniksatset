<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detail_resep', function (Blueprint $table) {
            $table->id();

            $table->foreignId('resep_id')
                ->constrained('resep');

            $table->foreignId('obat_id')
                ->constrained('obat');

            $table->integer('jumlah');

            $table->string('dosis');

            $table->string('aturan_pakai');

            $table->text('catatan')->nullable();

            $table->decimal('harga_satuan', 12, 2);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_resep');
    }
};