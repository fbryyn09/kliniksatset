<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengguna', function (Blueprint $table) {
            $table->foreignId('peran_id')
                ->after('id')
                ->constrained('peran');

            $table->renameColumn('name', 'nama_pengguna');

            $table->boolean('status_aktif')
                ->default(true)
                ->after('password');
        });
    }

    public function down(): void
    {
        Schema::table('pengguna', function (Blueprint $table) {
            $table->dropForeign(['peran_id']);
            $table->dropColumn(['peran_id', 'status_aktif']);
            $table->renameColumn('nama_pengguna', 'name');
        });
    }
};
