<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pasien', function (Blueprint $table) {
            $table->index('nama_pasien', 'pasien_nama_pasien_index');
        });

        Schema::table('kunjungan', function (Blueprint $table) {
            $table->index(
                ['tanggal_kunjungan', 'status_kunjungan'],
                'kunjungan_tanggal_status_index'
            );
            $table->index(
                ['dokter_id', 'tanggal_kunjungan'],
                'kunjungan_dokter_tanggal_index'
            );
        });

        Schema::table('obat', function (Blueprint $table) {
            $table->index('nama_obat', 'obat_nama_obat_index');
        });

        Schema::table('tagihan', function (Blueprint $table) {
            $table->index('status_tagihan', 'tagihan_status_index');
        });

        Schema::table('pembayaran', function (Blueprint $table) {
            $table->index('tanggal_pembayaran', 'pembayaran_tanggal_index');
        });
    }

    public function down(): void
    {
        Schema::table('pembayaran', function (Blueprint $table) {
            $table->dropIndex('pembayaran_tanggal_index');
        });

        Schema::table('tagihan', function (Blueprint $table) {
            $table->dropIndex('tagihan_status_index');
        });

        Schema::table('obat', function (Blueprint $table) {
            $table->dropIndex('obat_nama_obat_index');
        });

        Schema::table('kunjungan', function (Blueprint $table) {
            $table->dropIndex('kunjungan_tanggal_status_index');
            $table->dropIndex('kunjungan_dokter_tanggal_index');
        });

        Schema::table('pasien', function (Blueprint $table) {
            $table->dropIndex('pasien_nama_pasien_index');
        });
    }
};
