<?php

namespace Database\Seeders;

use App\Enums\JenisPerubahanStok;
use App\Enums\NamaPeran;
use App\Enums\StatusKunjungan;
use App\Enums\StatusPendaftaranOnline;
use App\Enums\StatusResep;
use App\Enums\StatusTagihan;
use App\Models\DetailResep;
use App\Models\Dokter;
use App\Models\JadwalDokter;
use App\Models\Kunjungan;
use App\Models\LogAktivitas;
use App\Models\Obat;
use App\Models\Pasien;
use App\Models\Pembayaran;
use App\Models\PendaftaranOnline;
use App\Models\Peran;
use App\Models\RekamMedis;
use App\Models\Resep;
use App\Models\RiwayatStokObat;
use App\Models\Tagihan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DemoDataSeeder extends Seeder
{
    private ?int $idPenggunaPetugas = null;

    /**
     * Mengisi data operasional demo: pasien, jadwal, kunjungan, rekam medis,
     * resep, tagihan, pembayaran, pendaftaran online, dan log aktivitas.
     *
     * Seeder ini aman dijalankan berulang kali karena memakai firstOrCreate.
     */
    public function run(): void
    {
        $this->siapkanAkunDasar();

        $dokter = $this->siapkanDokter();
        $pasien = $this->siapkanPasien();
        $obat = $this->siapkanObat();

        $this->siapkanJadwalDokter($dokter);
        $this->siapkanKunjungan($pasien, $dokter, $obat);
        $this->siapkanPendaftaranOnline($pasien, $dokter);
        $this->siapkanLogAktivitas();
    }

    /**
     * Memastikan akun dasar tersedia jika seeder dijalankan secara terpisah.
     */
    private function siapkanAkunDasar(): void
    {
        $perluAkun = Peran::count() === 0
            || User::where('email', 'petugas@klinik.com')->doesntExist();

        if (! $perluAkun) {
            return;
        }

        $this->call([
            PeranSeeder::class,
            SuperAdminSeeder::class,
            AdminSeeder::class,
            DokterSeeder::class,
            PetugasKlinikSeeder::class,
        ]);
    }

    /**
     * @return array<int, Dokter>
     */
    private function siapkanDokter(): array
    {
        $peranDokter = Peran::where('nama_peran', NamaPeran::Dokter->value)->firstOrFail();

        $daftar = [
            [
                'email' => 'dokter@klinik.com',
                'nama' => 'Dokter Klinik',
                'password' => 'DokterKlinik123!',
                'nomor_str' => 'STR-DUMMY-001',
                'spesialisasi' => 'Dokter Umum',
                'nomor_telepon' => '081234567890',
                'alamat' => 'Jl. Kesehatan No. 1',
            ],
            [
                'email' => 'dokter.anak@klinik.com',
                'nama' => 'dr. Siti Rahmawati',
                'password' => 'DokterAnak123!',
                'nomor_str' => 'STR-DEMO-002',
                'spesialisasi' => 'Dokter Anak',
                'nomor_telepon' => '081234567891',
                'alamat' => 'Jl. Kesehatan No. 3',
            ],
            [
                'email' => 'dokter.gigi@klinik.com',
                'nama' => 'drg. Budi Santoso',
                'password' => 'DokterGigi123!',
                'nomor_str' => 'STR-DEMO-003',
                'spesialisasi' => 'Dokter Gigi',
                'nomor_telepon' => '081234567892',
                'alamat' => 'Jl. Kesehatan No. 5',
            ],
        ];

        $hasil = [];

        foreach ($daftar as $data) {
            $pengguna = User::firstOrCreate(
                ['email' => $data['email']],
                [
                    'peran_id' => $peranDokter->id,
                    'nama_pengguna' => $data['nama'],
                    'password' => $data['password'],
                    'status_aktif' => true,
                ]
            );

            $hasil[] = Dokter::firstOrCreate(
                ['pengguna_id' => $pengguna->id],
                [
                    'nomor_str' => $data['nomor_str'],
                    'spesialisasi' => $data['spesialisasi'],
                    'nomor_telepon' => $data['nomor_telepon'],
                    'alamat' => $data['alamat'],
                ]
            );
        }

        return $hasil;
    }

    /**
     * @return array<int, Pasien>
     */
    private function siapkanPasien(): array
    {
        $daftar = [
            [
                'nomor_rekam_medis' => 'RM-DEMO-0001',
                'nik' => '3201010101850001',
                'nama_pasien' => 'Ahmad Fauzi',
                'tanggal_lahir' => '1985-04-12',
                'jenis_kelamin' => 'L',
                'nomor_telepon' => '081234567001',
                'alamat' => 'Jl. Merdeka No. 10, Bogor',
                'pekerjaan' => 'Karyawan Swasta',
            ],
            [
                'nomor_rekam_medis' => 'RM-DEMO-0002',
                'nik' => '3201014308900002',
                'nama_pasien' => 'Siti Aminah',
                'tanggal_lahir' => '1990-08-23',
                'jenis_kelamin' => 'P',
                'nomor_telepon' => '081234567002',
                'alamat' => 'Jl. Sudirman No. 25, Bogor',
                'pekerjaan' => 'Guru',
            ],
            [
                'nomor_rekam_medis' => 'RM-DEMO-0003',
                'nik' => '3201011501780003',
                'nama_pasien' => 'Budi Santoso',
                'tanggal_lahir' => '1978-01-15',
                'jenis_kelamin' => 'L',
                'nomor_telepon' => '081234567003',
                'alamat' => 'Jl. Diponegoro No. 7, Bogor',
                'pekerjaan' => 'Wiraswasta',
            ],
            [
                'nomor_rekam_medis' => 'RM-DEMO-0004',
                'nik' => '3201013011950004',
                'nama_pasien' => 'Dewi Lestari',
                'tanggal_lahir' => '1995-11-30',
                'jenis_kelamin' => 'P',
                'nomor_telepon' => '081234567004',
                'alamat' => 'Jl. Kartini No. 3, Bogor',
                'pekerjaan' => 'Mahasiswa',
            ],
            [
                'nomor_rekam_medis' => 'RM-DEMO-0005',
                'nik' => '3201010506000005',
                'nama_pasien' => 'Rizki Pratama',
                'tanggal_lahir' => '2000-06-05',
                'jenis_kelamin' => 'L',
                'nomor_telepon' => '081234567005',
                'alamat' => 'Jl. Pahlawan No. 18, Bogor',
                'pekerjaan' => 'Pelajar',
            ],
            [
                'nomor_rekam_medis' => 'RM-DEMO-0006',
                'nik' => '3201011703880006',
                'nama_pasien' => 'Nur Aisyah',
                'tanggal_lahir' => '1988-03-17',
                'jenis_kelamin' => 'P',
                'nomor_telepon' => '081234567006',
                'alamat' => 'Jl. Ahmad Yani No. 9, Bogor',
                'pekerjaan' => 'Perawat',
            ],
            [
                'nomor_rekam_medis' => 'RM-DEMO-0007',
                'nik' => '3201010909700007',
                'nama_pasien' => 'Agus Setiawan',
                'tanggal_lahir' => '1970-09-09',
                'jenis_kelamin' => 'L',
                'nomor_telepon' => '081234567007',
                'alamat' => 'Jl. Gajah Mada No. 14, Bogor',
                'pekerjaan' => 'Pensiunan',
            ],
            [
                'nomor_rekam_medis' => 'RM-DEMO-0008',
                'nik' => '3201012112980008',
                'nama_pasien' => 'Maya Sari',
                'tanggal_lahir' => '1998-12-21',
                'jenis_kelamin' => 'P',
                'nomor_telepon' => '081234567008',
                'alamat' => 'Jl. Melati No. 6, Bogor',
                'pekerjaan' => 'Desainer',
            ],
            [
                'nomor_rekam_medis' => 'RM-DEMO-0009',
                'nik' => '3201010707830009',
                'nama_pasien' => 'Hendra Wijaya',
                'tanggal_lahir' => '1983-07-07',
                'jenis_kelamin' => 'L',
                'nomor_telepon' => '081234567009',
                'alamat' => 'Jl. Kenanga No. 2, Bogor',
                'pekerjaan' => 'Pegawai Negeri',
            ],
            [
                'nomor_rekam_medis' => 'RM-DEMO-0010',
                'nik' => '3201011402100010',
                'nama_pasien' => 'Putri Handayani',
                'tanggal_lahir' => '2010-02-14',
                'jenis_kelamin' => 'P',
                'nomor_telepon' => '081234567010',
                'alamat' => 'Jl. Mawar No. 11, Bogor',
                'pekerjaan' => 'Pelajar',
            ],
        ];

        $hasil = [];

        foreach ($daftar as $data) {
            $hasil[] = Pasien::firstOrCreate(['nik' => $data['nik']], $data);
        }

        return $hasil;
    }

    /**
     * @return array<string, Obat>
     */
    private function siapkanObat(): array
    {
        $daftar = [
            [
                'kode_obat' => 'OBT-001',
                'nama_obat' => 'Paracetamol 500 mg',
                'kategori' => 'Analgesik',
                'satuan' => 'Tablet',
                'stok' => 500,
                'stok_minimum' => 50,
                'harga_beli' => 500,
                'harga_jual' => 1000,
                'tanggal_kedaluwarsa' => now()->addYears(2)->toDateString(),
            ],
            [
                'kode_obat' => 'OBT-002',
                'nama_obat' => 'Amoxicillin 500 mg',
                'kategori' => 'Antibiotik',
                'satuan' => 'Kapsul',
                'stok' => 300,
                'stok_minimum' => 50,
                'harga_beli' => 1500,
                'harga_jual' => 3000,
                'tanggal_kedaluwarsa' => now()->addYears(2)->toDateString(),
            ],
            [
                'kode_obat' => 'OBT-003',
                'nama_obat' => 'Ibuprofen 400 mg',
                'kategori' => 'Analgesik',
                'satuan' => 'Tablet',
                'stok' => 200,
                'stok_minimum' => 30,
                'harga_beli' => 800,
                'harga_jual' => 1800,
                'tanggal_kedaluwarsa' => now()->addYears(2)->toDateString(),
            ],
            [
                'kode_obat' => 'OBT-004',
                'nama_obat' => 'Cetirizine 10 mg',
                'kategori' => 'Antihistamin',
                'satuan' => 'Tablet',
                'stok' => 200,
                'stok_minimum' => 30,
                'harga_beli' => 700,
                'harga_jual' => 1500,
                'tanggal_kedaluwarsa' => now()->addYears(2)->toDateString(),
            ],
            [
                'kode_obat' => 'OBT-005',
                'nama_obat' => 'Omeprazole 20 mg',
                'kategori' => 'Antasida',
                'satuan' => 'Kapsul',
                'stok' => 150,
                'stok_minimum' => 30,
                'harga_beli' => 1200,
                'harga_jual' => 2500,
                'tanggal_kedaluwarsa' => now()->addYears(2)->toDateString(),
            ],
            [
                'kode_obat' => 'OBT-006',
                'nama_obat' => 'Vitamin C 500 mg',
                'kategori' => 'Vitamin',
                'satuan' => 'Tablet',
                'stok' => 300,
                'stok_minimum' => 50,
                'harga_beli' => 400,
                'harga_jual' => 1000,
                'tanggal_kedaluwarsa' => now()->addYears(2)->toDateString(),
            ],
            [
                'kode_obat' => 'OBT-007',
                'nama_obat' => 'Salbutamol Inhaler',
                'kategori' => 'Bronkodilator',
                'satuan' => 'Botol',
                'stok' => 3,
                'stok_minimum' => 5,
                'harga_beli' => 25000,
                'harga_jual' => 45000,
                'tanggal_kedaluwarsa' => now()->addYear()->toDateString(),
            ],
            [
                'kode_obat' => 'OBT-008',
                'nama_obat' => 'Dexamethasone 0,5 mg',
                'kategori' => 'Kortikosteroid',
                'satuan' => 'Tablet',
                'stok' => 120,
                'stok_minimum' => 20,
                'harga_beli' => 600,
                'harga_jual' => 1400,
                'tanggal_kedaluwarsa' => now()->addYears(2)->toDateString(),
            ],
            [
                'kode_obat' => 'OBT-009',
                'nama_obat' => 'Betadine Solution 60 ml',
                'kategori' => 'Antiseptik',
                'satuan' => 'Botol',
                'stok' => 4,
                'stok_minimum' => 5,
                'harga_beli' => 8000,
                'harga_jual' => 15000,
                'tanggal_kedaluwarsa' => now()->addYears(2)->toDateString(),
            ],
            [
                'kode_obat' => 'OBT-010',
                'nama_obat' => 'Antasida DOEN',
                'kategori' => 'Antasida',
                'satuan' => 'Tablet',
                'stok' => 180,
                'stok_minimum' => 30,
                'harga_beli' => 300,
                'harga_jual' => 800,
                'tanggal_kedaluwarsa' => now()->addYears(2)->toDateString(),
            ],
        ];

        $hasil = [];

        foreach ($daftar as $data) {
            $obat = Obat::firstOrCreate(['kode_obat' => $data['kode_obat']], $data);

            RiwayatStokObat::firstOrCreate(
                [
                    'obat_id' => $obat->id,
                    'keterangan' => 'Stok awal data demo',
                ],
                [
                    'pengguna_id' => $this->idPenggunaPetugas(),
                    'jenis_perubahan' => JenisPerubahanStok::Masuk->value,
                    'jumlah' => $obat->stok,
                    'stok_sebelum' => 0,
                    'stok_sesudah' => $obat->stok,
                ]
            );

            $hasil[$data['kode_obat']] = $obat;
        }

        return $hasil;
    }

    /**
     * @param  array<int, Dokter>  $dokter
     */
    private function siapkanJadwalDokter(array $dokter): void
    {
        $pola = [
            ['jam_mulai' => '08:00:00', 'jam_selesai' => '12:00:00', 'kuota_pasien' => 30],
            ['jam_mulai' => '13:00:00', 'jam_selesai' => '16:00:00', 'kuota_pasien' => 20],
            ['jam_mulai' => '09:00:00', 'jam_selesai' => '13:00:00', 'kuota_pasien' => 15],
        ];

        $hariKerja = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu'];

        foreach ($dokter as $index => $item) {
            $jadwal = $pola[$index % count($pola)];

            foreach ($hariKerja as $hari) {
                JadwalDokter::firstOrCreate(
                    [
                        'dokter_id' => $item->id,
                        'hari' => $hari,
                    ],
                    [
                        'jam_mulai' => $jadwal['jam_mulai'],
                        'jam_selesai' => $jadwal['jam_selesai'],
                        'kuota_pasien' => $jadwal['kuota_pasien'],
                        'status_aktif' => true,
                    ]
                );
            }
        }
    }

    /**
     * @param  array<int, Pasien>  $pasien
     * @param  array<int, Dokter>  $dokter
     * @param  array<string, Obat>  $obat
     */
    private function siapkanKunjungan(array $pasien, array $dokter, array $obat): void
    {
        $hariIni = today();

        $daftar = [
            // Antrean hari ini yang masih berjalan.
            ['offset' => 0, 'dokter' => 0, 'pasien' => 0, 'status' => StatusKunjungan::Menunggu->value, 'jam' => 8, 'keluhan' => 'Demam sejak 2 hari'],
            ['offset' => 0, 'dokter' => 1, 'pasien' => 1, 'status' => StatusKunjungan::Menunggu->value, 'jam' => 8, 'keluhan' => 'Batuk pilek dan demam'],
            ['offset' => 0, 'dokter' => 0, 'pasien' => 2, 'status' => StatusKunjungan::Dipanggil->value, 'jam' => 8, 'keluhan' => 'Nyeri kepala berulang'],
            ['offset' => 0, 'dokter' => 2, 'pasien' => 3, 'status' => StatusKunjungan::Diperiksa->value, 'jam' => 9, 'keluhan' => 'Sakit gigi berlubang'],

            // Kunjungan hari ini yang sudah selesai.
            ['offset' => 0, 'dokter' => 0, 'pasien' => 4, 'status' => StatusKunjungan::Selesai->value, 'jam' => 9, 'template' => 1, 'resep' => StatusResep::Diserahkan->value, 'tagihan' => StatusTagihan::Lunas->value, 'metode' => 'tunai'],
            ['offset' => 0, 'dokter' => 1, 'pasien' => 5, 'status' => StatusKunjungan::Selesai->value, 'jam' => 10, 'template' => 4, 'resep' => StatusResep::Diserahkan->value, 'tagihan' => StatusTagihan::Sebagian->value, 'metode' => 'qris'],

            // Kunjungan hari ini yang dibatalkan dan tidak hadir.
            ['offset' => 0, 'dokter' => 0, 'pasien' => 6, 'status' => StatusKunjungan::Batal->value, 'jam' => 10, 'keluhan' => 'Kontrol tekanan darah', 'alasan' => 'Pasien berhalangan hadir'],
            ['offset' => 0, 'dokter' => 2, 'pasien' => 7, 'status' => StatusKunjungan::TidakHadir->value, 'jam' => 11, 'keluhan' => 'Konsultasi sakit gigi'],

            // Kemarin.
            ['offset' => 1, 'dokter' => 0, 'pasien' => 0, 'status' => StatusKunjungan::Selesai->value, 'jam' => 8, 'template' => 0, 'resep' => StatusResep::Diserahkan->value, 'tagihan' => StatusTagihan::Lunas->value, 'metode' => 'transfer'],
            ['offset' => 1, 'dokter' => 1, 'pasien' => 1, 'status' => StatusKunjungan::Selesai->value, 'jam' => 9, 'template' => 1, 'resep' => StatusResep::Diserahkan->value, 'tagihan' => StatusTagihan::Lunas->value, 'metode' => 'debit'],
            ['offset' => 1, 'dokter' => 2, 'pasien' => 2, 'status' => StatusKunjungan::Selesai->value, 'jam' => 9, 'template' => 3, 'resep' => StatusResep::Diserahkan->value, 'tagihan' => StatusTagihan::Sebagian->value, 'metode' => 'tunai'],
            ['offset' => 1, 'dokter' => 0, 'pasien' => 3, 'status' => StatusKunjungan::Selesai->value, 'jam' => 10, 'template' => 2, 'resep' => StatusResep::Menunggu->value, 'tagihan' => StatusTagihan::BelumBayar->value, 'metode' => null],
            ['offset' => 1, 'dokter' => 1, 'pasien' => 4, 'status' => StatusKunjungan::Selesai->value, 'jam' => 11, 'template' => 5, 'resep' => StatusResep::Dibatalkan->value, 'tagihan' => StatusTagihan::BelumBayar->value, 'metode' => null],
            ['offset' => 1, 'dokter' => 0, 'pasien' => 5, 'status' => StatusKunjungan::Selesai->value, 'jam' => 11, 'template' => 7, 'resep' => StatusResep::Diserahkan->value, 'tagihan' => StatusTagihan::Lunas->value, 'metode' => 'qris'],

            // Dua hari lalu.
            ['offset' => 2, 'dokter' => 0, 'pasien' => 6, 'status' => StatusKunjungan::Selesai->value, 'jam' => 8, 'template' => 6, 'resep' => StatusResep::Diserahkan->value, 'tagihan' => StatusTagihan::Lunas->value, 'metode' => 'tunai'],
            ['offset' => 2, 'dokter' => 1, 'pasien' => 7, 'status' => StatusKunjungan::Selesai->value, 'jam' => 9, 'template' => 4, 'resep' => StatusResep::Diserahkan->value, 'tagihan' => StatusTagihan::Sebagian->value, 'metode' => 'debit'],
            ['offset' => 2, 'dokter' => 2, 'pasien' => 8, 'status' => StatusKunjungan::Selesai->value, 'jam' => 10, 'template' => 3, 'resep' => StatusResep::Disiapkan->value, 'tagihan' => StatusTagihan::BelumBayar->value, 'metode' => null],
            ['offset' => 2, 'dokter' => 0, 'pasien' => 9, 'status' => StatusKunjungan::Selesai->value, 'jam' => 11, 'template' => 0, 'resep' => StatusResep::Diserahkan->value, 'tagihan' => StatusTagihan::Lunas->value, 'metode' => 'transfer'],

            // Tiga hari lalu.
            ['offset' => 3, 'dokter' => 1, 'pasien' => 2, 'status' => StatusKunjungan::Selesai->value, 'jam' => 9, 'template' => 5, 'resep' => StatusResep::Diserahkan->value, 'tagihan' => StatusTagihan::Lunas->value, 'metode' => 'tunai'],
            ['offset' => 3, 'dokter' => 0, 'pasien' => 3, 'status' => StatusKunjungan::Selesai->value, 'jam' => 10, 'template' => 2, 'resep' => StatusResep::Diserahkan->value, 'tagihan' => StatusTagihan::Lunas->value, 'metode' => 'qris'],
            ['offset' => 3, 'dokter' => 2, 'pasien' => 4, 'status' => StatusKunjungan::Selesai->value, 'jam' => 11, 'template' => 3, 'resep' => StatusResep::Diserahkan->value, 'tagihan' => StatusTagihan::Sebagian->value, 'metode' => 'kredit'],

            // Empat hari lalu.
            ['offset' => 4, 'dokter' => 0, 'pasien' => 5, 'status' => StatusKunjungan::Selesai->value, 'jam' => 8, 'template' => 1, 'resep' => StatusResep::Diserahkan->value, 'tagihan' => StatusTagihan::Lunas->value, 'metode' => 'tunai'],
            ['offset' => 4, 'dokter' => 1, 'pasien' => 6, 'status' => StatusKunjungan::Selesai->value, 'jam' => 9, 'template' => 4, 'resep' => StatusResep::Diserahkan->value, 'tagihan' => StatusTagihan::Lunas->value, 'metode' => 'transfer'],
            ['offset' => 4, 'dokter' => 2, 'pasien' => 7, 'status' => StatusKunjungan::Selesai->value, 'jam' => 10, 'template' => 3, 'resep' => StatusResep::Diserahkan->value, 'tagihan' => StatusTagihan::Lunas->value, 'metode' => 'qris'],

            // Lima hari lalu.
            ['offset' => 5, 'dokter' => 0, 'pasien' => 8, 'status' => StatusKunjungan::Selesai->value, 'jam' => 8, 'template' => 7, 'resep' => StatusResep::Diserahkan->value, 'tagihan' => StatusTagihan::Lunas->value, 'metode' => 'tunai'],
            ['offset' => 5, 'dokter' => 1, 'pasien' => 9, 'status' => StatusKunjungan::Selesai->value, 'jam' => 9, 'template' => 5, 'resep' => StatusResep::Diserahkan->value, 'tagihan' => StatusTagihan::Sebagian->value, 'metode' => 'debit'],
        ];

        foreach ($daftar as $data) {
            $kunjungan = $this->buatKunjungan($data, $pasien, $dokter, $hariIni);

            if (isset($data['template'])) {
                $this->buatRekamMedis($kunjungan, $data['template']);
            }

            if (isset($data['resep'])) {
                $this->buatResep(
                    $kunjungan,
                    $dokter[$data['dokter']],
                    $obat,
                    $data['template'],
                    $data['resep']
                );
            }

            if (isset($data['tagihan'])) {
                $this->buatTagihan(
                    $kunjungan,
                    $dokter[$data['dokter']],
                    $data['tagihan'],
                    $data['metode'] ?? null
                );
            }
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, Pasien>  $pasien
     * @param  array<int, Dokter>  $dokter
     */
    private function buatKunjungan(array $data, array $pasien, array $dokter, Carbon $hariIni): Kunjungan
    {
        $tanggal = $hariIni->copy()->subDays($data['offset']);
        $pasienItem = $pasien[$data['pasien']];
        $dokterItem = $dokter[$data['dokter']];

        $kunjungan = Kunjungan::where('pasien_id', $pasienItem->id)
            ->where('dokter_id', $dokterItem->id)
            ->whereDate('tanggal_kunjungan', $tanggal->toDateString())
            ->first();

        if ($kunjungan) {
            return $kunjungan;
        }

        $nomorAntrean = (int) Kunjungan::whereDate('tanggal_kunjungan', $tanggal->toDateString())
            ->max('nomor_antrean') + 1;

        $waktuDaftar = $tanggal->copy()->setTime($data['jam'], 0);
        $status = $data['status'];

        $sudahDipanggil = in_array($status, [
            StatusKunjungan::Dipanggil->value,
            StatusKunjungan::Diperiksa->value,
            StatusKunjungan::Selesai->value,
        ], true);

        $sudahSelesai = in_array($status, [
            StatusKunjungan::Selesai->value,
            StatusKunjungan::Batal->value,
            StatusKunjungan::TidakHadir->value,
        ], true);

        return Kunjungan::create([
            'pasien_id' => $pasienItem->id,
            'dokter_id' => $dokterItem->id,
            'tanggal_kunjungan' => $tanggal->toDateString(),
            'nomor_antrean' => $nomorAntrean,
            'asal_pendaftaran' => 'langsung',
            'status_kunjungan' => $status,
            'keluhan_awal' => $data['keluhan'] ?? null,
            'waktu_daftar' => $waktuDaftar,
            'waktu_dipanggil' => $sudahDipanggil ? $waktuDaftar->copy()->addMinutes(15) : null,
            'waktu_selesai' => $sudahSelesai ? $waktuDaftar->copy()->addMinutes(45) : null,
            'alasan_batal' => $data['alasan'] ?? null,
        ]);
    }

    private function buatRekamMedis(Kunjungan $kunjungan, int $templateIndex): void
    {
        $template = $this->templateKlinis()[$templateIndex];

        RekamMedis::firstOrCreate(
            ['kunjungan_id' => $kunjungan->id],
            [
                'keluhan' => $template['keluhan'],
                'hasil_pemeriksaan' => $template['hasil'],
                'berat_badan' => $template['berat'],
                'tinggi_badan' => $template['tinggi'],
                'suhu_tubuh' => $template['suhu'],
                'tekanan_darah' => $template['tekanan'],
                'diagnosis' => $template['diagnosis'],
                'catatan_dokter' => $template['catatan'],
            ]
        );
    }

    /**
     * @param  array<string, Obat>  $obat
     */
    private function buatResep(
        Kunjungan $kunjungan,
        Dokter $dokter,
        array $obat,
        int $templateIndex,
        string $statusResep
    ): void {
        $template = $this->templateKlinis()[$templateIndex];

        $resep = Resep::firstOrCreate(
            ['kunjungan_id' => $kunjungan->id],
            [
                'dokter_id' => $dokter->id,
                'tanggal_resep' => $kunjungan->tanggal_kunjungan,
                'catatan_resep' => 'Resep demo untuk '.$template['diagnosis'].'.',
                'status_resep' => $statusResep,
            ]
        );

        if ($resep->wasRecentlyCreated || ! $resep->detailResep()->exists()) {
            foreach ($template['obat'] as $item) {
                $obatItem = $obat[$item['kode']];

                DetailResep::firstOrCreate(
                    [
                        'resep_id' => $resep->id,
                        'obat_id' => $obatItem->id,
                    ],
                    [
                        'jumlah' => $item['jumlah'],
                        'dosis' => $item['dosis'],
                        'aturan_pakai' => $item['aturan'],
                        'catatan' => $item['catatan'] ?? null,
                        'harga_satuan' => $obatItem->harga_jual,
                    ]
                );
            }
        }

        if ($resep->status_resep === StatusResep::Diserahkan->value) {
            $this->kurangiStokResep($resep, $template, $obat);
        }
    }

    /**
     * @param  array<string, mixed>  $template
     * @param  array<string, Obat>  $obat
     */
    private function kurangiStokResep(Resep $resep, array $template, array $obat): void
    {
        $keterangan = 'Dispensing resep #'.$resep->id;

        if (RiwayatStokObat::where('keterangan', $keterangan)->exists()) {
            return;
        }

        foreach ($template['obat'] as $item) {
            $obatItem = $obat[$item['kode']]->fresh();

            $stokSebelum = (int) $obatItem->stok;
            $jumlah = (int) $item['jumlah'];

            if ($jumlah > $stokSebelum) {
                continue;
            }

            $stokSesudah = $stokSebelum - $jumlah;

            $obatItem->update(['stok' => $stokSesudah]);

            RiwayatStokObat::create([
                'obat_id' => $obatItem->id,
                'pengguna_id' => $this->idPenggunaPetugas(),
                'jenis_perubahan' => JenisPerubahanStok::Keluar->value,
                'jumlah' => $jumlah,
                'stok_sebelum' => $stokSebelum,
                'stok_sesudah' => $stokSesudah,
                'keterangan' => $keterangan,
            ]);
        }
    }

    private function buatTagihan(
        Kunjungan $kunjungan,
        Dokter $dokter,
        string $statusTagihan,
        ?string $metodePembayaran
    ): void {
        $biayaPemeriksaan = match ($dokter->spesialisasi) {
            'Dokter Gigi' => 75000,
            'Dokter Anak' => 60000,
            default => 50000,
        };

        $biayaTindakan = $dokter->spesialisasi === 'Dokter Gigi' ? 25000 : 0;

        $resep = $kunjungan->resep()->with('detailResep')->first();

        $biayaObat = $resep
            ? (float) $resep->detailResep->sum(
                fn (DetailResep $detail) => $detail->jumlah * (float) $detail->harga_satuan
            )
            : 0;

        $totalTagihan = $biayaPemeriksaan + $biayaTindakan + $biayaObat;

        $nomorUrut = str_pad((string) $kunjungan->id, 5, '0', STR_PAD_LEFT);

        $tagihan = Tagihan::firstOrCreate(
            ['kunjungan_id' => $kunjungan->id],
            [
                'nomor_tagihan' => 'INV-DEMO-'.$nomorUrut,
                'biaya_pemeriksaan' => $biayaPemeriksaan,
                'biaya_obat' => $biayaObat,
                'biaya_tindakan' => $biayaTindakan,
                'biaya_lainnya' => 0,
                'total_tagihan' => $totalTagihan,
                'status_tagihan' => $statusTagihan,
            ]
        );

        $waktuTransaksi = $kunjungan->waktu_daftar?->copy()->addMinutes(50)
            ?? $kunjungan->tanggal_kunjungan->copy()->setTime(10, 0);

        if ($tagihan->wasRecentlyCreated) {
            DB::table('tagihan')->where('id', $tagihan->id)->update([
                'created_at' => $waktuTransaksi->toDateTimeString(),
                'updated_at' => $waktuTransaksi->toDateTimeString(),
            ]);
        }

        if ($statusTagihan === StatusTagihan::BelumBayar->value) {
            return;
        }

        $jumlahBayar = $statusTagihan === StatusTagihan::Lunas->value
            ? (float) $tagihan->total_tagihan
            : round((float) $tagihan->total_tagihan / 2, 2);

        Pembayaran::firstOrCreate(
            ['nomor_pembayaran' => 'PAY-DEMO-'.$nomorUrut],
            [
                'tagihan_id' => $tagihan->id,
                'pengguna_id' => $this->idPenggunaPetugas(),
                'jumlah_bayar' => $jumlahBayar,
                'metode_pembayaran' => $metodePembayaran ?? 'tunai',
                'tanggal_pembayaran' => $waktuTransaksi->copy()->addMinutes(10),
                'keterangan' => 'Pembayaran demo.',
            ]
        );
    }

    /**
     * @param  array<int, Pasien>  $pasien
     * @param  array<int, Dokter>  $dokter
     */
    private function siapkanPendaftaranOnline(array $pasien, array $dokter): void
    {
        $adminId = User::where('email', 'admin@klinik.com')->value('id');
        $hariIni = today();

        $daftar = [
            ['offset' => 1, 'pasien' => 0, 'dokter' => 0, 'status' => StatusPendaftaranOnline::MenungguVerifikasi->value, 'keluhan' => 'Kontrol demam', 'jam' => 9],
            ['offset' => 1, 'pasien' => 1, 'dokter' => 1, 'status' => StatusPendaftaranOnline::MenungguVerifikasi->value, 'keluhan' => 'Batuk pilek', 'jam' => 10],
            ['offset' => 2, 'pasien' => 2, 'dokter' => 0, 'status' => StatusPendaftaranOnline::Diterima->value, 'keluhan' => 'Nyeri kepala', 'jam' => 8],
            ['offset' => 2, 'pasien' => 3, 'dokter' => 2, 'status' => StatusPendaftaranOnline::Ditolak->value, 'keluhan' => 'Sakit gigi', 'jam' => 11, 'alasan' => 'Jadwal dokter pada tanggal tersebut sudah penuh.'],
            ['offset' => 0, 'pasien' => 4, 'dokter' => 0, 'status' => StatusPendaftaranOnline::Hadir->value, 'keluhan' => 'Kontrol tekanan darah', 'jam' => 8],
        ];

        foreach ($daftar as $data) {
            $tanggal = $hariIni->copy()->addDays($data['offset']);
            $pasienItem = $pasien[$data['pasien']];
            $dokterItem = $dokter[$data['dokter']];
            $status = $data['status'];

            $sudahDiverifikasi = in_array($status, [
                StatusPendaftaranOnline::Diterima->value,
                StatusPendaftaranOnline::Ditolak->value,
                StatusPendaftaranOnline::Hadir->value,
            ], true);

            $pendaftaran = PendaftaranOnline::where('nik', $pasienItem->nik)
                ->where('dokter_id', $dokterItem->id)
                ->whereDate('tanggal_kunjungan', $tanggal->toDateString())
                ->first();

            if ($pendaftaran) {
                continue;
            }

            PendaftaranOnline::create([
                'nik' => $pasienItem->nik,
                'nama_pasien' => $pasienItem->nama_pasien,
                'tanggal_lahir' => $pasienItem->tanggal_lahir,
                'jenis_kelamin' => $pasienItem->jenis_kelamin,
                'nomor_telepon' => $pasienItem->nomor_telepon,
                'alamat' => $pasienItem->alamat,
                'dokter_id' => $dokterItem->id,
                'tanggal_kunjungan' => $tanggal->toDateString(),
                'keluhan_awal' => $data['keluhan'],
                'otp_terverifikasi_pada' => $tanggal->copy()->setTime($data['jam'], 0),
                'status_pendaftaran' => $status,
                'diverifikasi_oleh' => $sudahDiverifikasi ? $adminId : null,
                'diverifikasi_pada' => $sudahDiverifikasi
                    ? $tanggal->copy()->setTime($data['jam'], 0)->addMinutes(15)
                    : null,
                'alasan_penolakan' => $data['alasan'] ?? null,
                'pasien_id' => $pasienItem->id,
            ]);
        }
    }

    private function siapkanLogAktivitas(): void
    {
        $adminId = User::where('email', 'admin@klinik.com')->value('id');
        $petugasId = User::where('email', 'petugas@klinik.com')->value('id');
        $dokterId = User::where('email', 'dokter@klinik.com')->value('id');

        $daftar = [
            ['login', 'Masuk ke sistem untuk demo.', $adminId],
            ['pasien_ditambahkan', 'Menambahkan pasien Ahmad Fauzi.', $petugasId],
            ['pasien_ditambahkan', 'Menambahkan pasien Siti Aminah.', $petugasId],
            ['kunjungan_dibuat', 'Mendaftarkan kunjungan pasien Budi Santoso.', $petugasId],
            ['kunjungan_dibuat', 'Mendaftarkan kunjungan pasien Dewi Lestari.', $petugasId],
            ['rekam_medis_disimpan', 'Menyimpan rekam medis kunjungan pasien Rizki Pratama.', $dokterId],
            ['rekam_medis_disimpan', 'Menyimpan rekam medis kunjungan pasien Nur Aisyah.', $dokterId],
            ['resep_dibuat', 'Membuat resep untuk kunjungan pasien Agus Setiawan.', $dokterId],
            ['resep_dibuat', 'Membuat resep untuk kunjungan pasien Maya Sari.', $dokterId],
            ['resep_disiapkan', 'Menandai resep sedang disiapkan.', $petugasId],
            ['resep_diserahkan', 'Menyerahkan obat dan memperbarui stok.', $petugasId],
            ['resep_diserahkan', 'Menyerahkan obat untuk pasien Hendra Wijaya.', $petugasId],
            ['tagihan_dibuat', 'Membuat tagihan INV-DEMO-00001.', $petugasId],
            ['tagihan_dibuat', 'Membuat tagihan INV-DEMO-00002.', $petugasId],
            ['pembayaran_dicatat', 'Mencatat pembayaran PAY-DEMO-00001.', $petugasId],
            ['pembayaran_dicatat', 'Mencatat pembayaran PAY-DEMO-00002.', $petugasId],
            ['obat_ditambahkan', 'Menambahkan obat Paracetamol 500 mg.', $petugasId],
            ['obat_ditambahkan', 'Menambahkan obat Amoxicillin 500 mg.', $petugasId],
            ['jadwal_ditambahkan', 'Menambahkan jadwal praktik dokter umum.', $adminId],
            ['logout', 'Keluar dari sistem.', $adminId],
        ];

        foreach ($daftar as $index => $data) {
            $log = LogAktivitas::firstOrCreate(
                ['deskripsi' => $data[1]],
                [
                    'pengguna_id' => $data[2],
                    'aktivitas' => $data[0],
                    'alamat_ip' => '127.0.0.1',
                    'user_agent' => 'DemoDataSeeder',
                    'status' => 'berhasil',
                ]
            );

            if ($log->wasRecentlyCreated) {
                $waktu = now()->subMinutes(($index + 1) * 45);

                DB::table('log_aktivitas')->where('id', $log->id)->update([
                    'created_at' => $waktu->toDateTimeString(),
                    'updated_at' => $waktu->toDateTimeString(),
                ]);
            }
        }
    }

    private function idPenggunaPetugas(): int
    {
        if ($this->idPenggunaPetugas === null) {
            $this->idPenggunaPetugas = (int) (
                User::where('email', 'petugas@klinik.com')->value('id')
                ?? User::where('email', 'admin@klinik.com')->value('id')
                ?? User::query()->value('id')
            );
        }

        return $this->idPenggunaPetugas;
    }

    /**
     * @return array<int, array{
     *     keluhan: string,
     *     hasil: string,
     *     berat: float,
     *     tinggi: float,
     *     suhu: float,
     *     tekanan: string,
     *     diagnosis: string,
     *     catatan: string,
     *     obat: array<int, array{kode: string, jumlah: int, dosis: string, aturan: string, catatan?: string|null}>
     * }>
     */
    private function templateKlinis(): array
    {
        return [
            [
                'keluhan' => 'Demam dan nyeri tenggorokan sejak 2 hari',
                'hasil' => 'Faring hiperemis, tonsil T1-T1, tidak ada eksudat',
                'berat' => 62.5,
                'tinggi' => 168.0,
                'suhu' => 38.2,
                'tekanan' => '120/80',
                'diagnosis' => 'Faringitis akut',
                'catatan' => 'Banyak minum air putih dan istirahat cukup',
                'obat' => [
                    ['kode' => 'OBT-001', 'jumlah' => 10, 'dosis' => '3x1', 'aturan' => 'Sesudah makan'],
                    ['kode' => 'OBT-002', 'jumlah' => 10, 'dosis' => '3x1', 'aturan' => 'Habiskan'],
                    ['kode' => 'OBT-006', 'jumlah' => 10, 'dosis' => '1x1', 'aturan' => 'Sesudah makan'],
                ],
            ],
            [
                'keluhan' => 'Batuk pilek dan demam sejak 3 hari',
                'hasil' => 'Ronki negatif, wheezing negatif, faring hiperemis ringan',
                'berat' => 55.0,
                'tinggi' => 160.0,
                'suhu' => 37.8,
                'tekanan' => '110/70',
                'diagnosis' => 'ISPA',
                'catatan' => 'Hindari makanan dan minuman dingin',
                'obat' => [
                    ['kode' => 'OBT-001', 'jumlah' => 10, 'dosis' => '3x1', 'aturan' => 'Sesudah makan'],
                    ['kode' => 'OBT-004', 'jumlah' => 10, 'dosis' => '1x1', 'aturan' => 'Malam hari'],
                    ['kode' => 'OBT-006', 'jumlah' => 10, 'dosis' => '1x1', 'aturan' => 'Sesudah makan'],
                ],
            ],
            [
                'keluhan' => 'Nyeri kepala berulang sejak 1 minggu',
                'hasil' => 'Tekanan darah 120/80, refleks fisiologis normal',
                'berat' => 70.0,
                'tinggi' => 172.0,
                'suhu' => 36.5,
                'tekanan' => '120/80',
                'diagnosis' => 'Tension headache',
                'catatan' => 'Kelola stres dan istirahat yang cukup',
                'obat' => [
                    ['kode' => 'OBT-001', 'jumlah' => 10, 'dosis' => '3x1', 'aturan' => 'Sesudah makan'],
                    ['kode' => 'OBT-003', 'jumlah' => 10, 'dosis' => '2x1', 'aturan' => 'Sesudah makan'],
                ],
            ],
            [
                'keluhan' => 'Nyeri gigi berlubang sejak 3 hari',
                'hasil' => 'Karies pada gigi molar kanan bawah, nyeri ketuk positif',
                'berat' => 58.0,
                'tinggi' => 165.0,
                'suhu' => 36.8,
                'tekanan' => '115/75',
                'diagnosis' => 'Karies dentis',
                'catatan' => 'Rujuk untuk tindakan penambalan',
                'obat' => [
                    ['kode' => 'OBT-001', 'jumlah' => 10, 'dosis' => '3x1', 'aturan' => 'Sesudah makan'],
                    ['kode' => 'OBT-002', 'jumlah' => 10, 'dosis' => '3x1', 'aturan' => 'Habiskan'],
                ],
            ],
            [
                'keluhan' => 'Gatal dan kemerahan pada kulit lengan',
                'hasil' => 'Eritema pada lengan, tanpa tanda infeksi',
                'berat' => 48.0,
                'tinggi' => 155.0,
                'suhu' => 36.7,
                'tekanan' => '110/70',
                'diagnosis' => 'Dermatitis alergika',
                'catatan' => 'Hindari pemicu alergi dan jaga kebersihan kulit',
                'obat' => [
                    ['kode' => 'OBT-004', 'jumlah' => 10, 'dosis' => '1x1', 'aturan' => 'Malam hari'],
                    ['kode' => 'OBT-008', 'jumlah' => 10, 'dosis' => '2x1', 'aturan' => 'Sesudah makan'],
                ],
            ],
            [
                'keluhan' => 'Nyeri lambung dan mual sejak 2 hari',
                'hasil' => 'Nyeri tekan epigastrium, bising usus normal',
                'berat' => 65.0,
                'tinggi' => 170.0,
                'suhu' => 36.6,
                'tekanan' => '125/80',
                'diagnosis' => 'Gastritis',
                'catatan' => 'Makan teratur dan hindari makanan pedas',
                'obat' => [
                    ['kode' => 'OBT-005', 'jumlah' => 10, 'dosis' => '1x1', 'aturan' => 'Sebelum makan'],
                    ['kode' => 'OBT-010', 'jumlah' => 10, 'dosis' => '3x1', 'aturan' => 'Sebelum makan'],
                ],
            ],
            [
                'keluhan' => 'Nyeri sendi lutut saat beraktivitas',
                'hasil' => 'Nyeri tekan pada sendi lutut kanan, tidak ada bengkak',
                'berat' => 75.0,
                'tinggi' => 165.0,
                'suhu' => 36.4,
                'tekanan' => '130/85',
                'diagnosis' => 'Osteoartritis ringan',
                'catatan' => 'Kurangi aktivitas berat dan jaga berat badan ideal',
                'obat' => [
                    ['kode' => 'OBT-003', 'jumlah' => 10, 'dosis' => '2x1', 'aturan' => 'Sesudah makan'],
                    ['kode' => 'OBT-006', 'jumlah' => 10, 'dosis' => '1x1', 'aturan' => 'Sesudah makan'],
                ],
            ],
            [
                'keluhan' => 'Nyeri otot punggung setelah aktivitas berat',
                'hasil' => 'Nyeri tekan otot paravertebral, rentang gerak normal',
                'berat' => 68.0,
                'tinggi' => 175.0,
                'suhu' => 36.5,
                'tekanan' => '120/80',
                'diagnosis' => 'Myalgia',
                'catatan' => 'Istirahat cukup dan hindari angkat beban berat',
                'obat' => [
                    ['kode' => 'OBT-001', 'jumlah' => 10, 'dosis' => '3x1', 'aturan' => 'Sesudah makan'],
                    ['kode' => 'OBT-003', 'jumlah' => 10, 'dosis' => '2x1', 'aturan' => 'Sesudah makan'],
                ],
            ],
        ];
    }
}
