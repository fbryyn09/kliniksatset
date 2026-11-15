<?php

namespace App\Http\Controllers;

use App\Models\Dokter;
use App\Models\Peran;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;

class DokterController extends Controller
{
    public function index()
    {
        $dokter = Dokter::with('pengguna')
            ->latest()
            ->paginate(10);

        return view('admin.dokter.index', compact('dokter'));
    }

    public function create()
    {
        return view('admin.dokter.create');
    }

    public function show($id)
    {
        $dokter = Dokter::with('pengguna')->findOrFail($id);

        return view('admin.dokter.show', compact('dokter'));
    }

    public function edit($id)
    {
        $dokter = Dokter::with('pengguna')->findOrFail($id);

        return view('admin.dokter.edit', compact('dokter'));
    }

    public function update(Request $request, $id)
    {
        $dokter = Dokter::with('pengguna')->findOrFail($id);

        $validated = $request->validate([
            'nama_pengguna' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:pengguna,email,'.$dokter->pengguna_id,
            'nomor_str' => 'nullable|string|max:255|unique:dokter,nomor_str,'.$dokter->id,
            'spesialisasi' => 'nullable|string|max:255',
            'nomor_telepon' => 'nullable|string|max:20',
            'alamat' => 'nullable|string',
        ]);

        DB::transaction(function () use ($dokter, $validated) {

            $dokter->pengguna->update([
                'nama_pengguna' => $validated['nama_pengguna'],
                'email' => $validated['email'],
            ]);

            $dokter->update([
                'nomor_str' => $validated['nomor_str'] ?? null,
                'spesialisasi' => $validated['spesialisasi'] ?? null,
                'nomor_telepon' => $validated['nomor_telepon'] ?? null,
                'alamat' => $validated['alamat'] ?? null,
            ]);
        });

        return redirect()
            ->route('dokter.show', $dokter->id)
            ->with('success', 'Data dokter berhasil diperbarui.');
    }

    public function updateStatus($id)
    {
        $dokter = Dokter::with('pengguna')->findOrFail($id);

        $statusBaru = ! $dokter->pengguna->status_aktif;

        $dokter->pengguna->update([
            'status_aktif' => $statusBaru,
        ]);

        $pesan = $statusBaru
            ? 'Akun dokter berhasil diaktifkan.'
            : 'Akun dokter berhasil dinonaktifkan.';

        return redirect()
            ->route('dokter.index')
            ->with('success', $pesan);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_pengguna' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:pengguna,email',
            'password' => [
                'required',
                'string',
                'confirmed',
                Password::min((int) config('security.password.min_length', 12))
                    ->letters()
                    ->mixedCase()
                    ->numbers()
                    ->symbols(),
            ],
            'nomor_str' => 'nullable|string|max:255|unique:dokter,nomor_str',
            'spesialisasi' => 'nullable|string|max:255',
            'nomor_telepon' => 'nullable|string|max:20',
            'alamat' => 'nullable|string',
        ]);

        $peranDokter = Peran::where('nama_peran', 'dokter')->firstOrFail();

        DB::transaction(function () use ($validated, $peranDokter) {

            $pengguna = User::create([
                'peran_id' => $peranDokter->id,
                'nama_pengguna' => $validated['nama_pengguna'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'status_aktif' => true,
            ]);

            Dokter::create([
                'pengguna_id' => $pengguna->id,
                'nomor_str' => $validated['nomor_str'] ?? null,
                'spesialisasi' => $validated['spesialisasi'] ?? null,
                'nomor_telepon' => $validated['nomor_telepon'] ?? null,
                'alamat' => $validated['alamat'] ?? null,
            ]);
        });

        return redirect()
            ->route('dokter.index')
            ->with('success', 'Data dokter dan akun login berhasil ditambahkan.');
    }
}
