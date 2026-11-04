@extends('layouts.app')

@section('title', 'Buat Resep')
@section('page-title', 'Buat Resep')
@section('page-subtitle', 'Tulis resep obat untuk pasien')

@section('content')
    <div class="container-fluid py-4">

        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold mb-1">Buat Resep</h4>
                <p class="text-muted mb-0">
                    Resep untuk {{ $kunjungan->pasien->nama_pasien }}
                    ({{ $kunjungan->pasien->nomor_rekam_medis }}).
                </p>
            </div>

            <a href="{{ route('dokter.kunjungan.show', $kunjungan->id) }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger">
                <strong>Periksa kembali data yang dimasukkan:</strong>
                <ul class="mb-0 mt-2">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('dokter.resep.store', $kunjungan->id) }}" method="POST">
            @csrf

            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0">Catatan Resep</h6>
                </div>

                <div class="card-body">
                    <label for="catatan_resep" class="form-label">Catatan untuk Farmasi</label>
                    <textarea name="catatan_resep" id="catatan_resep" class="form-control" rows="2"
                        placeholder="Contoh: Berikan setelah makan">{{ old('catatan_resep') }}</textarea>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0">Item Obat</h6>

                    <button type="button" id="tambah-item" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-plus-circle me-1"></i> Tambah Obat
                    </button>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3" style="min-width: 220px;">Obat</th>
                                    <th style="min-width: 100px;">Jumlah</th>
                                    <th style="min-width: 140px;">Dosis</th>
                                    <th style="min-width: 180px;">Aturan Pakai</th>
                                    <th style="min-width: 160px;">Catatan</th>
                                    <th class="text-center" style="width: 60px;">Aksi</th>
                                </tr>
                            </thead>

                            <tbody id="item-resep">
                                @php
                                    $items = old('items', [
                                        [
                                            'obat_id' => '',
                                            'jumlah' => 1,
                                            'dosis' => '',
                                            'aturan_pakai' => '',
                                            'catatan' => '',
                                        ],
                                    ]);
                                @endphp

                                @foreach ($items as $index => $item)
                                    <tr class="item-row">
                                        <td class="ps-3">
                                            <select name="items[{{ $index }}][obat_id]" class="form-select obat-select" required>
                                                <option value="">-- Pilih obat --</option>

                                                @foreach ($obat as $obatItem)
                                                    <option value="{{ $obatItem->id }}"
                                                        data-stok="{{ $obatItem->stok }}"
                                                        data-satuan="{{ $obatItem->satuan }}"
                                                        data-harga="{{ (float) $obatItem->harga_jual }}"
                                                        @selected(($item['obat_id'] ?? '') == $obatItem->id)>
                                                        {{ $obatItem->nama_obat }}
                                                        ({{ $obatItem->satuan }}, stok {{ $obatItem->stok }})
                                                    </option>
                                                @endforeach
                                            </select>
                                            <small class="text-muted obat-info d-block mt-1"></small>
                                        </td>

                                        <td>
                                            <input type="number" name="items[{{ $index }}][jumlah]"
                                                class="form-control" value="{{ $item['jumlah'] ?? 1 }}" min="1" required>
                                        </td>

                                        <td>
                                            <input type="text" name="items[{{ $index }}][dosis]"
                                                class="form-control" value="{{ $item['dosis'] ?? '' }}"
                                                placeholder="3 x 1" required>
                                        </td>

                                        <td>
                                            <input type="text" name="items[{{ $index }}][aturan_pakai]"
                                                class="form-control" value="{{ $item['aturan_pakai'] ?? '' }}"
                                                placeholder="Sesudah makan" required>
                                        </td>

                                        <td>
                                            <input type="text" name="items[{{ $index }}][catatan]"
                                                class="form-control" value="{{ $item['catatan'] ?? '' }}"
                                                placeholder="Opsional">
                                        </td>

                                        <td class="text-center">
                                            <button type="button" class="btn btn-sm btn-outline-danger hapus-item"
                                                title="Hapus item">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>

                        </table>
                    </div>
                </div>

                <div class="card-footer bg-white d-flex justify-content-end gap-2">
                    <a href="{{ route('dokter.kunjungan.show', $kunjungan->id) }}"
                        class="btn btn-outline-secondary">Batal</a>

                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i> Simpan Resep
                    </button>
                </div>
            </div>
        </form>

    </div>

    <template id="template-item">
        <tr class="item-row">
            <td class="ps-3">
                <select name="items[__INDEX__][obat_id]" class="form-select obat-select" required>
                    <option value="">-- Pilih obat --</option>

                    @foreach ($obat as $obatItem)
                        <option value="{{ $obatItem->id }}"
                            data-stok="{{ $obatItem->stok }}"
                            data-satuan="{{ $obatItem->satuan }}"
                            data-harga="{{ (float) $obatItem->harga_jual }}">
                            {{ $obatItem->nama_obat }}
                            ({{ $obatItem->satuan }}, stok {{ $obatItem->stok }})
                        </option>
                    @endforeach
                </select>
                <small class="text-muted obat-info d-block mt-1"></small>
            </td>

            <td>
                <input type="number" name="items[__INDEX__][jumlah]" class="form-control" value="1" min="1" required>
            </td>

            <td>
                <input type="text" name="items[__INDEX__][dosis]" class="form-control"
                    placeholder="3 x 1" required>
            </td>

            <td>
                <input type="text" name="items[__INDEX__][aturan_pakai]" class="form-control"
                    placeholder="Sesudah makan" required>
            </td>

            <td>
                <input type="text" name="items[__INDEX__][catatan]" class="form-control"
                    placeholder="Opsional">
            </td>

            <td class="text-center">
                <button type="button" class="btn btn-sm btn-outline-danger hapus-item" title="Hapus item">
                    <i class="bi bi-trash"></i>
                </button>
            </td>
        </tr>
    </template>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const container = document.getElementById('item-resep');
            const template = document.getElementById('template-item');
            const tombolTambah = document.getElementById('tambah-item');
            let counter = {{ count($items) }};

            function perbaruiInfo(select) {
                const baris = select.closest('.item-row');
                const info = baris.querySelector('.obat-info');
                const opsi = select.options[select.selectedIndex];

                if (!opsi || !opsi.value) {
                    info.textContent = '';

                    return;
                }

                const stok = opsi.dataset.stok;
                const satuan = opsi.dataset.satuan;
                const harga = Number(opsi.dataset.harga || 0);

                info.textContent = 'Stok tersedia: ' + stok + ' ' + satuan +
                    ' · Harga: Rp ' + harga.toLocaleString('id-ID');
            }

            container.addEventListener('change', function(event) {
                if (event.target.classList.contains('obat-select')) {
                    perbaruiInfo(event.target);
                }
            });

            container.addEventListener('click', function(event) {
                const tombol = event.target.closest('.hapus-item');

                if (!tombol) {
                    return;
                }

                const baris = tombol.closest('.item-row');

                if (container.querySelectorAll('.item-row').length <= 1) {
                    window.alert('Resep minimal harus memiliki satu item obat.');

                    return;
                }

                baris.remove();
            });

            tombolTambah.addEventListener('click', function() {
                const html = template.innerHTML.replace(/__INDEX__/g, counter++);
                const wrapper = document.createElement('tbody');
                wrapper.innerHTML = html.trim();

                const baris = wrapper.firstElementChild;
                container.appendChild(baris);
            });

            container.querySelectorAll('.obat-select').forEach(perbaruiInfo);
        });
    </script>
@endpush
