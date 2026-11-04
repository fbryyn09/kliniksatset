<?php

namespace Tests\Feature;

use App\Enums\StatusKunjungan;
use App\Models\Dokter;
use App\Models\JadwalDokter;
use App\Models\Kunjungan;
use App\Models\Pasien;
use App\Models\RekamMedis;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class KunjunganTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_visit_list_and_registration_form(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('kunjungan.index'))->assertOk();
        $this->actingAs($admin)->get(route('kunjungan.create'))->assertOk();
    }

    public function test_admin_can_register_a_new_patient_visit(): void
    {
        $admin = User::factory()->admin()->create();
        $dokter = $this->buatDokterDenganJadwalHariIni();

        $response = $this->actingAs($admin)->post(route('kunjungan.store'), [
            'nik' => '3201010101010001',
            'nama_pasien' => 'Pasien Baru',
            'tanggal_lahir' => '1990-01-01',
            'jenis_kelamin' => 'L',
            'nomor_telepon' => '081234567890',
            'alamat' => 'Jl. Klinik No. 1',
            'pekerjaan' => 'Karyawan',
            'dokter_id' => $dokter->id,
            'tanggal_kunjungan' => today()->toDateString(),
            'keluhan_awal' => 'Demam',
        ]);

        $response
            ->assertRedirect(route('kunjungan.index'))
            ->assertSessionHas('success');

        $pasien = Pasien::where('nik', '3201010101010001')->first();

        $this->assertNotNull($pasien);

        $this->assertDatabaseHas('kunjungan', [
            'pasien_id' => $pasien->id,
            'dokter_id' => $dokter->id,
            'nomor_antrean' => 1,
            'status_kunjungan' => StatusKunjungan::Menunggu->value,
        ]);

        $this->assertNotNull(
            Kunjungan::where('pasien_id', $pasien->id)->first()->waktu_daftar
        );
    }

    public function test_registration_reuses_an_existing_patient_by_nik(): void
    {
        $admin = User::factory()->admin()->create();
        $dokter = $this->buatDokterDenganJadwalHariIni();
        $pasien = Pasien::factory()->create(['nik' => '3201010101010002']);

        $this->actingAs($admin)->post(route('kunjungan.store'), [
            'nik' => $pasien->nik,
            'nama_pasien' => $pasien->nama_pasien,
            'tanggal_lahir' => $pasien->tanggal_lahir->toDateString(),
            'jenis_kelamin' => $pasien->jenis_kelamin,
            'dokter_id' => $dokter->id,
            'tanggal_kunjungan' => today()->toDateString(),
        ])->assertRedirect(route('kunjungan.index'));

        $this->assertSame(1, Pasien::count());
        $this->assertDatabaseHas('kunjungan', [
            'pasien_id' => $pasien->id,
            'dokter_id' => $dokter->id,
        ]);
    }

    public function test_registration_is_rejected_when_doctor_quota_is_full(): void
    {
        $admin = User::factory()->admin()->create();
        $dokter = $this->buatDokterDenganJadwalHariIni(kuota: 1);

        Kunjungan::factory()->create([
            'dokter_id' => $dokter->id,
            'tanggal_kunjungan' => today()->toDateString(),
            'status_kunjungan' => StatusKunjungan::Menunggu->value,
        ]);

        $response = $this->actingAs($admin)->post(route('kunjungan.store'), [
            'nik' => '3201010101010003',
            'nama_pasien' => 'Pasien Penuh',
            'tanggal_lahir' => '1995-05-05',
            'jenis_kelamin' => 'P',
            'dokter_id' => $dokter->id,
            'tanggal_kunjungan' => today()->toDateString(),
        ]);

        $response->assertSessionHasErrors('dokter_id');
        $this->assertSame(1, Kunjungan::count());
    }

    public function test_registration_is_rejected_when_doctor_has_no_schedule(): void
    {
        $admin = User::factory()->admin()->create();
        $dokter = Dokter::factory()->create();

        $response = $this->actingAs($admin)->post(route('kunjungan.store'), [
            'nik' => '3201010101010004',
            'nama_pasien' => 'Pasien Tanpa Jadwal',
            'tanggal_lahir' => '1995-05-05',
            'jenis_kelamin' => 'P',
            'dokter_id' => $dokter->id,
            'tanggal_kunjungan' => today()->toDateString(),
        ]);

        $response->assertSessionHasErrors('dokter_id');
        $this->assertSame(0, Kunjungan::count());
    }

    public function test_status_can_move_from_menunggu_to_dipanggil(): void
    {
        $admin = User::factory()->admin()->create();
        $kunjungan = Kunjungan::factory()->create();

        $this->actingAs($admin)
            ->patch(route('kunjungan.status', $kunjungan->id), [
                'status' => StatusKunjungan::Dipanggil->value,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $kunjungan->refresh();

        $this->assertSame(StatusKunjungan::Dipanggil->value, $kunjungan->status_kunjungan);
        $this->assertNotNull($kunjungan->waktu_dipanggil);
    }

    public function test_invalid_status_transition_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        $kunjungan = Kunjungan::factory()->create([
            'status_kunjungan' => StatusKunjungan::Menunggu->value,
        ]);

        $this->actingAs($admin)
            ->patch(route('kunjungan.status', $kunjungan->id), [
                'status' => StatusKunjungan::Selesai->value,
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(
            StatusKunjungan::Menunggu->value,
            $kunjungan->fresh()->status_kunjungan
        );
    }

    public function test_cancelling_a_visit_requires_a_reason(): void
    {
        $admin = User::factory()->admin()->create();
        $kunjungan = Kunjungan::factory()->create();

        $this->actingAs($admin)
            ->patch(route('kunjungan.status', $kunjungan->id), [
                'status' => StatusKunjungan::Batal->value,
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(
            StatusKunjungan::Menunggu->value,
            $kunjungan->fresh()->status_kunjungan
        );

        $this->actingAs($admin)
            ->patch(route('kunjungan.status', $kunjungan->id), [
                'status' => StatusKunjungan::Batal->value,
                'alasan_batal' => 'Pasien memilih pulang.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $kunjungan->refresh();

        $this->assertSame(StatusKunjungan::Batal->value, $kunjungan->status_kunjungan);
        $this->assertSame('Pasien memilih pulang.', $kunjungan->alasan_batal);
    }

    public function test_queue_ticket_can_be_printed(): void
    {
        $admin = User::factory()->admin()->create();
        $kunjungan = Kunjungan::factory()->create(['nomor_antrean' => 7]);

        $this->actingAs($admin)
            ->get(route('kunjungan.tiket', $kunjungan->id))
            ->assertOk()
            ->assertSee('007')
            ->assertSee($kunjungan->pasien->nama_pasien);
    }

    public function test_doctor_can_only_access_their_own_patients(): void
    {
        $dokterUser = User::factory()->dokter()->create();
        $dokterLainUser = User::factory()->dokter()->create();

        $dokter = Dokter::factory()->forUser($dokterUser)->create();
        $dokterLain = Dokter::factory()->forUser($dokterLainUser)->create();

        $kunjungan = Kunjungan::factory()->create([
            'dokter_id' => $dokter->id,
        ]);

        $this->actingAs($dokterUser)
            ->get(route('dokter.kunjungan.show', $kunjungan->id))
            ->assertOk();

        $this->actingAs($dokterLainUser)
            ->get(route('dokter.kunjungan.show', $kunjungan->id))
            ->assertNotFound();
    }

    public function test_admin_can_view_visit_detail_with_medical_record(): void
    {
        $admin = User::factory()->admin()->create();
        $kunjungan = Kunjungan::factory()->create();

        RekamMedis::create([
            'kunjungan_id' => $kunjungan->id,
            'keluhan' => 'Demam',
            'hasil_pemeriksaan' => 'Suhu 38 derajat',
            'diagnosis' => 'Demam tifoid',
        ]);

        $this->actingAs($admin)
            ->get(route('kunjungan.show', $kunjungan->id))
            ->assertOk()
            ->assertSee('Hasil Pemeriksaan Medis')
            ->assertSee('Demam tifoid');
    }

    public function test_doctor_queue_only_lists_their_own_patients(): void
    {
        $dokterUser = User::factory()->dokter()->create();
        $dokter = Dokter::factory()->forUser($dokterUser)->create();
        $dokterLain = Dokter::factory()->create();

        $pasienSendiri = Pasien::factory()->create(['nama_pasien' => 'Pasien Dokter Ini']);
        $pasienLain = Pasien::factory()->create(['nama_pasien' => 'Pasien Dokter Lain']);

        Kunjungan::factory()->create([
            'pasien_id' => $pasienSendiri->id,
            'dokter_id' => $dokter->id,
            'tanggal_kunjungan' => today()->toDateString(),
        ]);

        Kunjungan::factory()->create([
            'pasien_id' => $pasienLain->id,
            'dokter_id' => $dokterLain->id,
            'tanggal_kunjungan' => today()->toDateString(),
        ]);

        $this->actingAs($dokterUser)
            ->get(route('dokter.antrean'))
            ->assertOk()
            ->assertSee('Pasien Dokter Ini')
            ->assertDontSee('Pasien Dokter Lain');
    }

    public function test_doctor_can_save_an_examination_and_finish_the_visit(): void
    {
        $dokterUser = User::factory()->dokter()->create();
        $dokter = Dokter::factory()->forUser($dokterUser)->create();

        $kunjungan = Kunjungan::factory()->create([
            'dokter_id' => $dokter->id,
            'status_kunjungan' => StatusKunjungan::Menunggu->value,
        ]);

        $this->actingAs($dokterUser)
            ->post(route('dokter.pemeriksaan.store', $kunjungan->id), [
                'keluhan' => 'Demam dan batuk',
                'hasil_pemeriksaan' => 'Faring hiperemis',
                'berat_badan' => 65,
                'tinggi_badan' => 170,
                'suhu_tubuh' => 38.5,
                'tekanan_darah' => '120/80',
                'diagnosis' => 'ISPA',
                'catatan_dokter' => 'Istirahat dan banyak minum.',
            ])
            ->assertRedirect(route('dokter.kunjungan.show', $kunjungan->id))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('rekam_medis', [
            'kunjungan_id' => $kunjungan->id,
            'diagnosis' => 'ISPA',
        ]);

        $kunjungan->refresh();

        $this->assertSame(StatusKunjungan::Selesai->value, $kunjungan->status_kunjungan);
        $this->assertNotNull($kunjungan->waktu_selesai);
    }

    private function buatDokterDenganJadwalHariIni(int $kuota = 20): Dokter
    {
        $dokter = Dokter::factory()->create();

        JadwalDokter::factory()
            ->hari($this->namaHari(today()))
            ->kuota($kuota)
            ->create(['dokter_id' => $dokter->id]);

        return $dokter;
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
