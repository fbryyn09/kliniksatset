<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('log_aktivitas', function (Blueprint $table) {
            $table->id();

            $table->foreignId('pengguna_id')
                ->nullable()
                ->constrained('pengguna')
                ->nullOnDelete();

            $table->string('aktivitas', 100);

            $table->text('deskripsi')->nullable();

            $table->string('alamat_ip', 45)->nullable();

            $table->text('user_agent')->nullable();

            $table->string('status', 20)->default('berhasil');

            $table->timestamps();

            $table->index('aktivitas');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_aktivitas');
    }
};