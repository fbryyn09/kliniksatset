<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('persetujuan_ketentuan', function (Blueprint $table): void {
            $table->id();
            $table->string('jenis', 30);
            $table->string('versi', 20);
            $table->foreignId('pengguna_id')->nullable()->constrained('pengguna')->nullOnDelete();
            $table->foreignId('pendaftaran_id')->nullable()->constrained('pendaftaran_online')->nullOnDelete();
            $table->string('alamat_ip', 45)->nullable();
            $table->string('user_agent', 512)->nullable();
            $table->timestamp('diterima_pada');
            $table->timestamps();

            $table->index(['jenis', 'versi', 'pengguna_id']);
            $table->index('pendaftaran_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('persetujuan_ketentuan');
    }
};
