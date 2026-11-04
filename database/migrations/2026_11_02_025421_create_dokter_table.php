<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dokter', function (Blueprint $table) {
            $table->id();

            $table->foreignId('pengguna_id')
                ->unique()
                ->constrained('pengguna')
                ->restrictOnDelete();

            $table->string('nomor_str')->nullable()->unique();
            $table->string('spesialisasi')->nullable();
            $table->string('nomor_telepon', 20)->nullable();
            $table->text('alamat')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dokter');
    }
};
