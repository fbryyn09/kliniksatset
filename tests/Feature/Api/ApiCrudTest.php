<?php

namespace Tests\Feature\Api;

use App\Enums\NamaPeran;
use App\Models\Dokter;
use App\Models\JadwalDokter;
use App\Models\Kunjungan;
use App\Models\Obat;
use App\Models\Pasien;
use App\Models\Peran;
use App\Models\User;
use App\Models\UserSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dapat_mengelola_pasien(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $store = $this->postJson('/api/v1/pasien', [
            'nik' => '3201010101010021',
            'nama_pasien' => 'Pasien API',
            'tanggal_lahir' => '1990-03-03',
            'jenis_kelamin' => 'P',
            'nomor_telepon' => '081234567821',
            'alamat' => 'Jl. API No. 21',
            'pekerjaan' => 'Karyawan',
        ]);

        $store->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.nama_pasien', 'Pasien API')
            ->assertJsonStructure(['data' => ['id', 'nomor_rekam_medis']]);

        $pasienId = (int) $store->json('data.id');

        $this->getJson('/api/v1/pasien?q=Pasien API')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $pasienId);

        $this->getJson('/api/v1/pasien/'.$pasienId)
            ->assertOk()
            ->assertJsonPath('data.nik', '3201010101010021');

        $this->putJson('/api/v1/pasien/'.$pasienId, [
            'nik' => '3201010101010021',
            'nama_pasien' => 'Pasien API Diperbarui',
            'tanggal_lahir' => '1990-03-03',
            'jenis_kelamin' => 'P',
            'nomor_telepon' => '081234567822',
            'alamat' => 'Jl. API No. 22',
        ])->assertOk()
            ->assertJsonPath('data.nama_pasien', 'Pasien API Diperbarui');

        $this->deleteJson('/api/v1/pasien/'.$pasienId)
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('pasien', ['id' => $pasienId]);
    }

    public function test_pasien_dengan_riwayat_kunjungan_tidak_dapat_dihapus(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $pasien = Pasien::factory()->create();

        Kunjungan::factory()->create(['pasien_id' => $pasien->id]);

        $this->deleteJson('/api/v1/pasien/'.$pasien->id)
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->assertDatabaseHas('pasien', ['id' => $pasien->id]);
    }

    public function test_validasi_pasien_mengembalikan_errors_terstruktur(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson('/api/v1/pasien', [
            'jenis_kelamin' => 'X',
        ])->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Data yang dikirim tidak valid.')
            ->assertJsonStructure([
                'errors' => ['nama_pasien', 'tanggal_lahir', 'jenis_kelamin'],
            ]);
    }

    public function test_admin_dapat_membuat_dokter_beserta_jadwal(): void
    {
        Peran::firstOrCreate(['nama_peran' => 'dokter']);

        Sanctum::actingAs(User::factory()->admin()->create());

        $dokter = $this->postJson('/api/v1/dokter', [
            'nama_pengguna' => 'Dr. API Baru',
            'email' => 'dokter.api.baru@klinik.test',
            'password' => 'DokterBaru123!',
            'password_confirmation' => 'DokterBaru123!',
            'nomor_str' => 'STR-API-001',
            'spesialisasi' => 'Dokter Umum',
            'nomor_telepon' => '081234567831',
            'alamat' => 'Jl. Dokter No. 31',
        ]);

        $dokter->assertCreated()
            ->assertJsonPath('data.pengguna.email', 'dokter.api.baru@klinik.test')
            ->assertJsonPath('data.nomor_str', 'STR-API-001');

        $dokterId = (int) $dokter->json('data.id');

        $jadwal = $this->postJson('/api/v1/jadwal-dokter', [
            'dokter_id' => $dokterId,
            'hari' => 'senin',
            'jam_mulai' => '08:00',
            'jam_selesai' => '12:00',
            'kuota_pasien' => 15,
        ]);

        $jadwal->assertCreated()
            ->assertJsonPath('data.hari', 'senin')
            ->assertJsonPath('data.kuota_pasien', 15);

        $jadwalId = (int) $jadwal->json('data.id');

        $this->getJson('/api/v1/jadwal-dokter?dokter_id='.$dokterId)
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->patchJson('/api/v1/jadwal-dokter/'.$jadwalId.'/status')
            ->assertOk()
            ->assertJsonPath('data.status_aktif', false);

        $this->putJson('/api/v1/dokter/'.$dokterId, [
            'nama_pengguna' => 'Dr. API Diperbarui',
            'email' => 'dokter.api.baru@klinik.test',
            'nomor_str' => 'STR-API-001',
            'spesialisasi' => 'Dokter Anak',
        ])->assertOk()
            ->assertJsonPath('data.pengguna.nama_pengguna', 'Dr. API Diperbarui');

        $this->patchJson('/api/v1/dokter/'.$dokterId.'/status')
            ->assertOk()
            ->assertJsonPath('data.pengguna.status_aktif', false);
    }

    public function test_petugas_dapat_mengelola_obat_dan_mutasi_stok(): void
    {
        Sanctum::actingAs(User::factory()->petugas()->create());

        $store = $this->postJson('/api/v1/obat', [
            'kode_obat' => 'OBT-API-001',
            'nama_obat' => 'Paracetamol API 500 mg',
            'kategori' => 'Analgesik',
            'satuan' => 'Tablet',
            'stok' => 10,
            'stok_minimum' => 5,
            'harga_beli' => 1000,
            'harga_jual' => 2000,
        ]);

        $store->assertCreated()
            ->assertJsonPath('data.kode_obat', 'OBT-API-001')
            ->assertJsonPath('data.stok', 10);

        $obatId = (int) $store->json('data.id');

        $this->postJson('/api/v1/obat/'.$obatId.'/stok', [
            'jenis_perubahan' => 'masuk',
            'jumlah' => 5,
            'keterangan' => 'Tambahan stok API',
        ])->assertOk()
            ->assertJsonPath('data.stok', 15);

        $this->postJson('/api/v1/obat/'.$obatId.'/stok', [
            'jenis_perubahan' => 'keluar',
            'jumlah' => 3,
        ])->assertOk()
            ->assertJsonPath('data.stok', 12);

        $this->assertDatabaseHas('obat', ['id' => $obatId, 'stok' => 12]);

        $this->getJson('/api/v1/obat/'.$obatId.'/riwayat-stok')
            ->assertOk()
            ->assertJsonPath('meta.total', 3);

        $this->patchJson('/api/v1/obat/'.$obatId.'/status')
            ->assertOk()
            ->assertJsonPath('data.status_aktif', false);

        $this->deleteJson('/api/v1/obat/'.$obatId)
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('obat', ['id' => $obatId]);
        $this->assertDatabaseMissing('riwayat_stok_obat', ['obat_id' => $obatId]);
    }

    public function test_mutasi_stok_keluar_tidak_boleh_melebihi_stok(): void
    {
        Sanctum::actingAs(User::factory()->petugas()->create());

        $obat = Obat::factory()->stok(2)->create();

        $this->postJson('/api/v1/obat/'.$obat->id.'/stok', [
            'jenis_perubahan' => 'keluar',
            'jumlah' => 5,
        ])->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Data yang dikirim tidak valid.')
            ->assertJsonStructure(['errors' => ['jumlah']]);

        $this->assertSame(2, $obat->refresh()->stok);
    }

    public function test_pembatasan_peran_berlaku_pada_endpoint_api(): void
    {
        $admin = User::factory()->admin()->create();
        $petugas = User::factory()->petugas()->create();
        $dokter = User::factory()->dokter()->create();
        Dokter::factory()->forUser($dokter)->create();

        Sanctum::actingAs($petugas);
        $this->getJson('/api/v1/pasien')->assertStatus(403);
        $this->getJson('/api/v1/laporan')->assertStatus(403);
        $this->getJson('/api/v1/obat')->assertOk();

        Sanctum::actingAs($dokter);
        $this->getJson('/api/v1/obat')->assertStatus(403);
        $this->getJson('/api/v1/dokter/dashboard')->assertOk();

        Sanctum::actingAs($admin);
        $this->getJson('/api/v1/pasien')->assertOk();
        $this->getJson('/api/v1/obat')->assertOk();
        $this->getJson('/api/v1/dokter/dashboard')->assertStatus(403);
    }

    public function test_admin_tidak_dapat_membuat_akun_admin(): void
    {
        $admin = User::factory()->admin()->create();

        Sanctum::actingAs($admin);

        $this->postJson('/api/v1/pengguna', [
            'nama_pengguna' => 'Admin Kedua',
            'email' => 'admin.kedua@klinik.test',
            'peran' => 'admin',
            'password' => 'AdminKedua123!',
            'password_confirmation' => 'AdminKedua123!',
        ])->assertStatus(403)
            ->assertJsonPath('success', false);
    }

    public function test_super_admin_dapat_mengganti_role_pengguna_via_api(): void
    {
        Sanctum::actingAs(User::factory()->superAdmin()->create());
        $petugas = User::factory()->petugas()->create();

        Peran::firstOrCreate(['nama_peran' => NamaPeran::Dokter->value]);

        $this->patchJson('/api/v1/pengguna/'.$petugas->id.'/peran', [
            'peran' => NamaPeran::Dokter->value,
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.peran.nama_peran', NamaPeran::Dokter->value);

        $this->assertTrue($petugas->refresh()->hasRole(NamaPeran::Dokter));
    }

    public function test_admin_tidak_dapat_mengganti_role_pengguna_via_api(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $dokter = User::factory()->dokter()->create();

        $this->patchJson('/api/v1/pengguna/'.$dokter->id.'/peran', [
            'peran' => NamaPeran::Admin->value,
        ])->assertStatus(403)
            ->assertJsonPath('success', false);

        $this->assertTrue($dokter->refresh()->hasRole(NamaPeran::Dokter));
    }

    public function test_reset_password_api_mencabut_token_dan_sesi_target(): void
    {
        Sanctum::actingAs(User::factory()->superAdmin()->create());

        $petugas = User::factory()->petugas()->create();

        $petugas->createToken('perangkat-api-lama');

        UserSession::create([
            'user_id' => $petugas->id,
            'session_type' => 'api',
            'session_reference' => 'sesi-api-target-lama',
            'ip_address' => '10.20.30.40',
            'user_agent' => 'perangkat-api-lama',
            'device_info' => 'Desktop',
            'is_confirmed' => true,
            'confirmed_at' => now(),
            'expires_at' => now()->addDay(),
            'last_activity' => now(),
        ]);

        DB::table('sessions')->insert([
            'id' => 'sesi-laravel-target-lama',
            'user_id' => $petugas->id,
            'ip_address' => '10.20.30.40',
            'user_agent' => 'perangkat-api-lama',
            'payload' => '',
            'last_activity' => now()->timestamp,
        ]);

        $this->postJson('/api/v1/pengguna/'.$petugas->id.'/reset-password')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.email', $petugas->email)
            ->assertJsonStructure(['data' => ['password_sementara']]);

        $petugas->refresh();

        $this->assertTrue($petugas->must_change_password);
        $this->assertSame(0, $petugas->tokens()->count());
        $this->assertSame(0, UserSession::where('user_id', $petugas->id)->count());
        $this->assertDatabaseMissing('sessions', ['id' => 'sesi-laravel-target-lama']);
    }

    public function test_data_tidak_ditemukan_mengembalikan_404_json(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->getJson('/api/v1/pasien/999999')
            ->assertStatus(404)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Data tidak ditemukan.');
    }

    public function test_dokter_dan_jadwal_dapat_dihapus_bila_belum_memiliki_riwayat(): void
    {
        Peran::firstOrCreate(['nama_peran' => 'dokter']);

        Sanctum::actingAs(User::factory()->admin()->create());

        $dokter = Dokter::factory()->create();
        JadwalDokter::factory()->create(['dokter_id' => $dokter->id]);

        $this->deleteJson('/api/v1/dokter/'.$dokter->id)
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('dokter', ['id' => $dokter->id]);
        $this->assertDatabaseMissing('jadwal_dokter', ['dokter_id' => $dokter->id]);
    }
}
