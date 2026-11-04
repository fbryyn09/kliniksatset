<?php

namespace App\Http\Controllers;

use App\Models\Dokter;
use App\Models\JadwalDokter;
use Illuminate\Http\Request;

class JadwalDokterController extends Controller
{
    // Menampilkan seluruh jadwal dokter
    public function index()
    {
        $jadwal = JadwalDokter::with('dokter.pengguna')
            ->orderBy('hari')
            ->orderBy('jam_mulai')
            ->get();

        return view('jadwal_dokter.index', compact('jadwal'));
    }

    // Menampilkan form tambah jadwal
    public function create()
    {
        $dokter = Dokter::with('pengguna')
            ->whereHas('pengguna', function ($query) {
                $query->where('status_aktif', true);
            })
            ->get();

        return view('jadwal_dokter.create', compact('dokter'));
    }

    // Menyimpan jadwal dokter
    public function store(Request $request)
    {
        $validated = $request->validate([
            'dokter_id' => [
                'required',
                'exists:dokter,id',
                'unique:jadwal_dokter,dokter_id,NULL,id,hari,'.$request->hari,
            ],
            'hari' => 'required|in:senin,selasa,rabu,kamis,jumat,sabtu,minggu',
            'jam_mulai' => 'required|date_format:H:i',
            'jam_selesai' => 'required|date_format:H:i|after:jam_mulai',
            'kuota_pasien' => 'required|integer|min:1|max:200',
        ], [
            'dokter_id.unique' => 'Dokter tersebut sudah memiliki jadwal pada hari yang dipilih.',
        ]);

        $validated['status_aktif'] = true;

        JadwalDokter::create($validated);

        return redirect()->route('jadwal-dokter.index')
            ->with('success', 'Jadwal dokter berhasil ditambahkan.');
    }

    // Menampilkan form edit jadwal
    public function edit($id)
    {
        $jadwal = JadwalDokter::findOrFail($id);

        $dokter = Dokter::with('pengguna')
            ->whereHas('pengguna', function ($query) {
                $query->where('status_aktif', true);
            })
            ->orWhere('id', $jadwal->dokter_id)
            ->get();

        return view('jadwal_dokter.edit', compact('jadwal', 'dokter'));
    }

    // Memperbarui jadwal dokter
    public function update(Request $request, $id)
    {
        $jadwal = JadwalDokter::findOrFail($id);

        $validated = $request->validate([
            'dokter_id' => [
                'required',
                'exists:dokter,id',
                'unique:jadwal_dokter,dokter_id,'.$jadwal->id.',id,hari,'.$request->hari,
            ],
            'hari' => 'required|in:senin,selasa,rabu,kamis,jumat,sabtu,minggu',
            'jam_mulai' => 'required|date_format:H:i',
            'jam_selesai' => 'required|date_format:H:i|after:jam_mulai',
            'kuota_pasien' => 'required|integer|min:1|max:200',
        ], [
            'dokter_id.unique' => 'Dokter tersebut sudah memiliki jadwal pada hari yang dipilih.',
        ]);

        $jadwal->update($validated);

        return redirect()->route('jadwal-dokter.index')
            ->with('success', 'Jadwal dokter berhasil diperbarui.');
    }

    // Menghapus jadwal dokter
    public function destroy($id)
    {
        $jadwal = JadwalDokter::findOrFail($id);

        $jadwal->delete();

        return redirect()->route('jadwal-dokter.index')
            ->with('success', 'Jadwal dokter berhasil dihapus.');
    }

    // Mengubah status aktif jadwal dokter
    public function updateStatus($id)
    {
        $jadwal = JadwalDokter::findOrFail($id);

        $jadwal->update([
            'status_aktif' => ! $jadwal->status_aktif,
        ]);

        return redirect()->route('jadwal-dokter.index')
            ->with('success', 'Status jadwal dokter berhasil diperbarui.');
    }
}
