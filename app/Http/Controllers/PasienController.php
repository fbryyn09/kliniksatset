<?php

namespace App\Http\Controllers;

use App\Models\LogAktivitas;
use App\Models\Pasien;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PasienController extends Controller
{
    // Menampilkan daftar pasien
    public function index(Request $request)
    {
        $pencarian = trim((string) $request->query('q', ''));

        $pasien = Pasien::query()
            ->when($pencarian !== '', function ($query) use ($pencarian) {
                $query->where(function ($subQuery) use ($pencarian) {
                    $subQuery->where('nama_pasien', 'like', "%{$pencarian}%")
                        ->orWhere('nik', 'like', "%{$pencarian}%")
                        ->orWhere('nomor_rekam_medis', 'like', "%{$pencarian}%");
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.pasien.index', compact('pasien', 'pencarian'));
    }

    // Menampilkan form tambah pasien
    public function create()
    {
        return view('admin.pasien.create');
    }

    // Menampilkan detail pasien
    public function show($id)
    {
        $pasien = Pasien::findOrFail($id);

        $kunjungan = $pasien->kunjungan()
            ->with(['dokter.pengguna', 'rekamMedis'])
            ->latest('tanggal_kunjungan')
            ->latest('id')
            ->paginate(5, ['*'], 'kunjungan_page');

        return view('admin.pasien.show', compact('pasien', 'kunjungan'));
    }

    // Menyimpan data pasien
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nik' => ['nullable', 'digits:16', 'unique:pasien,nik'],
            'nama_pasien' => ['required', 'string', 'max:255'],
            'tanggal_lahir' => ['required', 'date', 'before_or_equal:today'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'nomor_telepon' => ['nullable', 'string', 'max:20'],
            'alamat' => ['nullable', 'string'],
            'pekerjaan' => ['nullable', 'string', 'max:100'],
        ]);

        $validated['nomor_rekam_medis'] =
            'RM-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));

        $pasien = Pasien::create($validated);

        LogAktivitas::catat(
            'pasien_dibuat',
            'Menambahkan pasien '.$pasien->nama_pasien.' ('.$pasien->nomor_rekam_medis.').'
        );

        return redirect()
            ->route('pasien.index')
            ->with('success', 'Data pasien berhasil ditambahkan.');
    }

    public function edit($id)
    {
        $pasien = Pasien::findOrFail($id);

        return view('admin.pasien.edit', compact('pasien'));
    }

    public function update(Request $request, $id)
    {
        $pasien = Pasien::findOrFail($id);

        $validated = $request->validate([
            'nik' => [
                'nullable',
                'digits:16',
                Rule::unique('pasien', 'nik')->ignore($pasien->id),
            ],
            'nama_pasien' => ['required', 'string', 'max:255'],
            'tanggal_lahir' => ['required', 'date', 'before_or_equal:today'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'nomor_telepon' => ['nullable', 'string', 'max:20'],
            'alamat' => ['nullable', 'string'],
            'pekerjaan' => ['nullable', 'string', 'max:100'],
        ]);

        $pasien->update($validated);

        LogAktivitas::catat(
            'pasien_diperbarui',
            'Memperbarui data pasien '.$pasien->nama_pasien.' ('.$pasien->nomor_rekam_medis.').'
        );

        return redirect()->route('pasien.show', $pasien->id)
            ->with('success', 'Data pasien berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $pasien = Pasien::findOrFail($id);

        // Periksa apakah pasien memiliki riwayat kunjungan
        if ($pasien->kunjungan()->exists()) {
            return redirect()->route('pasien.index')
                ->with('error', 'Pasien tidak dapat dihapus karena sudah memiliki riwayat kunjungan.');
        }

        $namaPasien = $pasien->nama_pasien;
        $nomorRekamMedis = $pasien->nomor_rekam_medis;

        $pasien->delete();

        LogAktivitas::catat(
            'pasien_dihapus',
            'Menghapus pasien '.$namaPasien.' ('.$nomorRekamMedis.').'
        );

        return redirect()->route('pasien.index')
            ->with('success', 'Data pasien berhasil dihapus.');
    }
}
