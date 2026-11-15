<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengguna', function (Blueprint $table) {
            $table->unsignedTinyInteger('gagal_login')
                ->default(0)
                ->after('status_aktif');

            $table->unsignedTinyInteger('jumlah_lockout')
                ->default(0)
                ->after('gagal_login');

            $table->timestamp('terkunci_sampai')
                ->nullable()
                ->after('jumlah_lockout');

            $table->timestamp('diblokir_pada')
                ->nullable()
                ->after('terkunci_sampai');

            $table->foreignId('diblokir_oleh')
                ->nullable()
                ->after('diblokir_pada')
                ->constrained('pengguna')
                ->nullOnDelete();

            $table->boolean('must_change_password')
                ->default(false)
                ->after('diblokir_oleh');

            $table->text('two_factor_secret')
                ->nullable()
                ->after('must_change_password');

            $table->timestamp('two_factor_confirmed_at')
                ->nullable()
                ->after('two_factor_secret');

            $table->text('two_factor_recovery_codes')
                ->nullable()
                ->after('two_factor_confirmed_at');
        });
    }

    public function down(): void
    {
        Schema::table('pengguna', function (Blueprint $table) {
            $table->dropForeign(['diblokir_oleh']);

            $table->dropColumn([
                'gagal_login',
                'jumlah_lockout',
                'terkunci_sampai',
                'diblokir_pada',
                'diblokir_oleh',
                'must_change_password',
                'two_factor_secret',
                'two_factor_confirmed_at',
                'two_factor_recovery_codes',
            ]);
        });
    }
};
