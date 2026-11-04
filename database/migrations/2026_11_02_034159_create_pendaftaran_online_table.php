<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pendaftaran_online', function (Blueprint $table) {
            $table->id();

            $table->string('nik', 16);

            $table->string('nama_pasien');

            $table->date('tanggal_lahir')->nullable();

            $table->string('jenis_kelamin', 1)->nullable();

            $table->string('nomor_telepon', 20);

            $table->text('alamat')->nullable();

            $table->foreignId('dokter_id')
                ->constrained('dokter');

            $table->date('tanggal_kunjungan');

            $table->text('keluhan_awal')->nullable();

            $table->string('kode_otp_hash')->nullable();

            $table->dateTime('otp_kedaluwarsa')->nullable();

            $table->integer('percobaan_otp')->default(0);

            $table->dateTime('otp_terverifikasi_pada')->nullable();

            $table->string('status_pendaftaran', 30)
                ->default('menunggu_verifikasi');

            $table->foreignId('diverifikasi_oleh')
                ->nullable()
                ->constrained('pengguna');

            $table->dateTime('diverifikasi_pada')->nullable();

            $table->text('alasan_penolakan')->nullable();

            $table->timestamps();

            $table->foreignId('pasien_id')
                ->nullable()
                ->constrained('pasien')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pendaftaran_online');
    }
};
