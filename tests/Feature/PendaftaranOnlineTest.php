<?php

namespace Tests\Feature;

use App\Enums\StatusKunjungan;
use App\Enums\StatusPendaftaranOnline;
use App\Models\Dokter;
use App\Models\JadwalDokter;
use App\Models\Kunjungan;
use App\Models\Pasien;
use App\Models\PendaftaranOnline;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PendaftaranOnlineTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_can_open_registration_and_status_pages(): void
    {
        $this->get(route('pendaftaran-online.create'))
            ->assertOk()
            ->assertSee('Formulir Pendaftaran');

        $this->get(route('pendaftaran-online.status'))
            ->assertOk()
            ->assertSee('Cek Status Pendaftaran');
    }

    public function test_public_can_submit_online_registration_for_new_patient(): void
    {
        $tanggal = today()->addDay();
        [$dokter] = $this->buatDokterDenganJadwal($tanggal);

        $data = $this->dataPendaftaran($dokter, $tanggal);

        $response = $this->post(route('pendaftaran-online.store'), $data);

        $response
            ->assertRedirect(route('pendaftaran-online.status', [
                'nik' => $data['nik'],
                'tanggal_lahir' => $data['tanggal_lahir'],
            ]))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('pendaftaran_online', [
            'nik' => $data['nik'],
            'dokter_id' => $dokter->id,
            'status_pendaftaran' => StatusPendaftaranOnline::MenungguVerifikasi->value,
            'pasien_id' => null,
        ]);

        $this->assertDatabaseMissing('pasien', ['nik' => $data['nik']]);
        $this->assertDatabaseHas('log_aktivitas', ['aktivitas' => 'pendaftaran_online_dibuat']);
    }

    public function test_existing_patient_is_linked_to_online_registration(): void
    {
        $tanggal = today()->addDay();
        [$dokter] = $this->buatDokterDenganJadwal($tanggal);

        $pasien = Pasien::factory()->create([
            'nik' => '3201010101010022',
            'nama_pasien' => 'Pasien Lama',
        ]);

        $this->post(route('pendaftaran-online.store'), $this->dataPendaftaran($dokter, $tanggal, [
            'nik' => $pasien->nik,
            'nama_pasien' => $pasien->nama_pasien,
        ]))->assertSessionHas('success');

        $this->assertDatabaseHas('pendaftaran_online', [
            'nik' => $pasien->nik,
            'pasien_id' => $pasien->id,
        ]);
    }

    public function test_online_registration_counts_toward_doctor_quota(): void
    {
        $tanggal = today()->addDay();
        [$dokter] = $this->buatDokterDenganJadwal($tanggal, 1);

        $this->buatPendaftaran($dokter, $tanggal, [
            'nik' => '3201010101010033',
            'nama_pasien' => 'Pendaftar Pertama',
        ]);

        $response = $this->post(route('pendaftaran-online.store'), $this->dataPendaftaran($dokter, $tanggal, [
            'nik' => '3201010101010034',
            'nama_pasien' => 'Pendaftar Kedua',
        ]));

        $response->assertSessionHasErrors('dokter_id');
        $this->assertSame(1, PendaftaranOnline::count());
    }

    public function test_schedule_endpoint_shows_remaining_quota(): void
    {
        $tanggal = today()->addDay();
        [$dokter] = $this->buatDokterDenganJadwal($tanggal, 5);

        $this->buatPendaftaran($dokter, $tanggal);

        $response = $this->getJson(route('pendaftaran-online.jadwal', [
            'tanggal_kunjungan' => $tanggal->toDateString(),
        ]));

        $response
            ->assertOk()
            ->assertJsonFragment([
                'dokter_id' => $dokter->id,
                'kuota_pasien' => 5,
                'sisa_kuota' => 4,
            ]);
    }

    public function test_patient_lookup_returns_registered_patient_data(): void
    {
        $pasien = Pasien::factory()->create([
            'nik' => '3201010101010044',
            'nama_pasien' => 'Pasien Terdaftar',
        ]);

        $this->getJson(route('pendaftaran-online.cek-pasien', ['nik' => $pasien->nik]))
            ->assertOk()
            ->assertJson([
                'ditemukan' => true,
            ])
            ->assertJsonPath('pasien.nama_pasien', 'Pasien Terdaftar');
    }

    public function test_status_lookup_requires_matching_nik_and_birth_date(): void
    {
        $tanggal = today()->addDay();
        [$dokter] = $this->buatDokterDenganJadwal($tanggal);

        $pendaftaran = $this->buatPendaftaran($dokter, $tanggal, [
            'nik' => '3201010101010055',
            'nama_pasien' => 'Pasien Status',
            'tanggal_lahir' => '1992-02-02',
        ]);

        $this->get(route('pendaftaran-online.status', [
            'nik' => $pendaftaran->nik,
            'tanggal_lahir' => '1992-02-02',
        ]))
            ->assertOk()
            ->assertSee('Pasien Status');

        $this->get(route('pendaftaran-online.status', [
            'nik' => $pendaftaran->nik,
            'tanggal_lahir' => '1980-01-01',
        ]))
            ->assertOk()
            ->assertSee('Pendaftaran tidak ditemukan');
    }

    public function test_staff_can_accept_online_registration(): void
    {
        $petugas = User::factory()->petugas()->create();
        $tanggal = today()->addDay();
        [$dokter] = $this->buatDokterDenganJadwal($tanggal);
        $pendaftaran = $this->buatPendaftaran($dokter, $tanggal);

        $this->actingAs($petugas)
            ->get(route('petugas.pendaftaran-online.index'))
            ->assertOk()
            ->assertSee($pendaftaran->nama_pasien);

        $this->actingAs($petugas)
            ->get(route('petugas.pendaftaran-online.show', $pendaftaran->id))
            ->assertOk();

        $this->actingAs($petugas)
            ->patch(route('petugas.pendaftaran-online.terima', $pendaftaran->id))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('pendaftaran_online', [
            'id' => $pendaftaran->id,
            'status_pendaftaran' => StatusPendaftaranOnline::Diterima->value,
            'diverifikasi_oleh' => $petugas->id,
        ]);

        $this->assertDatabaseHas('log_aktivitas', ['aktivitas' => 'pendaftaran_online_diterima']);
    }

    public function test_staff_can_reject_online_registration_with_reason(): void
    {
        $petugas = User::factory()->petugas()->create();
        $tanggal = today()->addDay();
        [$dokter] = $this->buatDokterDenganJadwal($tanggal);
        $pendaftaran = $this->buatPendaftaran($dokter, $tanggal);

        $this->actingAs($petugas)
            ->patch(route('petugas.pendaftaran-online.tolak', $pendaftaran->id), [
                'alasan_penolakan' => 'Jadwal dokter sudah penuh.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('pendaftaran_online', [
            'id' => $pendaftaran->id,
            'status_pendaftaran' => StatusPendaftaranOnline::Ditolak->value,
            'alasan_penolakan' => 'Jadwal dokter sudah penuh.',
            'diverifikasi_oleh' => $petugas->id,
        ]);
    }

    public function test_rejecting_registration_requires_reason(): void
    {
        $petugas = User::factory()->petugas()->create();
        $tanggal = today()->addDay();
        [$dokter] = $this->buatDokterDenganJadwal($tanggal);
        $pendaftaran = $this->buatPendaftaran($dokter, $tanggal);

        $this->actingAs($petugas)
            ->patch(route('petugas.pendaftaran-online.tolak', $pendaftaran->id), [])
            ->assertSessionHasErrors('alasan_penolakan');

        $this->assertDatabaseHas('pendaftaran_online', [
            'id' => $pendaftaran->id,
            'status_pendaftaran' => StatusPendaftaranOnline::MenungguVerifikasi->value,
        ]);
    }

    public function test_accepted_registration_can_be_converted_to_visit(): void
    {
        $petugas = User::factory()->petugas()->create();
        $tanggal = today()->addDay();
        [$dokter] = $this->buatDokterDenganJadwal($tanggal);

        $pendaftaran = $this->buatPendaftaran($dokter, $tanggal, [
            'nik' => '3201010101010066',
            'nama_pasien' => 'Pasien Hadir',
            'status_pendaftaran' => StatusPendaftaranOnline::Diterima->value,
        ]);

        $this->actingAs($petugas)
            ->post(route('petugas.pendaftaran-online.konversi', $pendaftaran->id))
            ->assertRedirect(route('petugas.pendaftaran-online.show', $pendaftaran->id))
            ->assertSessionHas('success');

        $kunjungan = Kunjungan::firstOrFail();

        $this->assertSame($dokter->id, $kunjungan->dokter_id);
        $this->assertSame($tanggal->toDateString(), $kunjungan->tanggal_kunjungan->toDateString());
        $this->assertSame(1, $kunjungan->nomor_antrean);
        $this->assertSame('online', $kunjungan->asal_pendaftaran);
        $this->assertSame(StatusKunjungan::Menunggu->value, $kunjungan->status_kunjungan);

        $this->assertDatabaseHas('pasien', [
            'nik' => $pendaftaran->nik,
            'nama_pasien' => 'Pasien Hadir',
        ]);

        $pendaftaran->refresh();

        $this->assertSame(StatusPendaftaranOnline::Hadir->value, $pendaftaran->status_pendaftaran);
        $this->assertNotNull($pendaftaran->pasien_id);
        $this->assertSame($kunjungan->pasien_id, $pendaftaran->pasien_id);
        $this->assertDatabaseHas('log_aktivitas', ['aktivitas' => 'pendaftaran_online_konversi']);
    }

    public function test_registration_must_be_accepted_before_conversion(): void
    {
        $petugas = User::factory()->petugas()->create();
        $tanggal = today()->addDay();
        [$dokter] = $this->buatDokterDenganJadwal($tanggal);
        $pendaftaran = $this->buatPendaftaran($dokter, $tanggal);

        $this->actingAs($petugas)
            ->post(route('petugas.pendaftaran-online.konversi', $pendaftaran->id))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(0, Kunjungan::count());
        $this->assertDatabaseHas('pendaftaran_online', [
            'id' => $pendaftaran->id,
            'status_pendaftaran' => StatusPendaftaranOnline::MenungguVerifikasi->value,
        ]);
    }

    public function test_doctor_cannot_access_online_registration_verification(): void
    {
        $dokter = User::factory()->dokter()->create();

        $this->actingAs($dokter)
            ->get(route('petugas.pendaftaran-online.index'))
            ->assertForbidden();
    }

    /**
     * @return array{0: Dokter, 1: JadwalDokter}
     */
    private function buatDokterDenganJadwal(Carbon $tanggal, int $kuota = 10): array
    {
        $pengguna = User::factory()->dokter()->create();
        $dokter = Dokter::factory()->forUser($pengguna)->create();

        $jadwal = JadwalDokter::factory()->create([
            'dokter_id' => $dokter->id,
            'hari' => $this->namaHari($tanggal),
            'kuota_pasien' => $kuota,
            'status_aktif' => true,
        ]);

        return [$dokter, $jadwal];
    }

    /**
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    private function dataPendaftaran(Dokter $dokter, Carbon $tanggal, array $override = []): array
    {
        return array_merge([
            'nik' => '3201010101010011',
            'nama_pasien' => 'Pasien Online',
            'tanggal_lahir' => '1992-02-02',
            'jenis_kelamin' => 'L',
            'nomor_telepon' => '081234567811',
            'alamat' => 'Jl. Online No. 1',
            'dokter_id' => $dokter->id,
            'tanggal_kunjungan' => $tanggal->toDateString(),
            'keluhan_awal' => 'Demam sejak dua hari.',
        ], $override);
    }

    /**
     * @param  array<string, mixed>  $override
     */
    private function buatPendaftaran(
        Dokter $dokter,
        Carbon $tanggal,
        array $override = []
    ): PendaftaranOnline {
        return PendaftaranOnline::create(array_merge([
            'nik' => '3201010101010077',
            'nama_pasien' => 'Pendaftar Online',
            'tanggal_lahir' => '1991-01-01',
            'jenis_kelamin' => 'P',
            'nomor_telepon' => '081234567877',
            'alamat' => 'Jl. Pendaftaran No. 7',
            'dokter_id' => $dokter->id,
            'tanggal_kunjungan' => $tanggal->toDateString(),
            'keluhan_awal' => 'Keluhan awal pendaftar.',
            'status_pendaftaran' => StatusPendaftaranOnline::MenungguVerifikasi->value,
        ], $override));
    }

    private function namaHari(Carbon $tanggal): string
    {
        return [
            1 => 'senin',
            2 => 'selasa',
            3 => 'rabu',
            4 => 'kamis',
            5 => 'jumat',
            6 => 'sabtu',
            7 => 'minggu',
        ][$tanggal->dayOfWeekIso];
    }
}
