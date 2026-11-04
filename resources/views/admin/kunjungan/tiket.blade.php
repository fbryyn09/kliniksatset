<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Tiket Antrean {{ $kunjungan->nomor_antrean }}</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 24px;
            background: #f1f5f9;
            font-family: 'Segoe UI', Arial, sans-serif;
            color: #0f172a;
        }

        .tiket {
            width: 100%;
            max-width: 360px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08);
        }

        .klinik {
            text-align: center;
            padding-bottom: 16px;
            border-bottom: 2px dashed #cbd5e1;
        }

        .klinik h1 {
            margin: 0;
            font-size: 18px;
            letter-spacing: 0.5px;
        }

        .klinik p {
            margin: 4px 0 0;
            font-size: 12px;
            color: #64748b;
        }

        .antrean {
            text-align: center;
            padding: 22px 0 18px;
        }

        .antrean small {
            display: block;
            font-size: 12px;
            color: #64748b;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .antrean .nomor {
            font-size: 64px;
            font-weight: 800;
            line-height: 1;
            color: #2563eb;
        }

        .detail {
            border-top: 2px dashed #cbd5e1;
            padding-top: 16px;
            font-size: 13px;
        }

        .detail .baris {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 8px;
        }

        .detail .label {
            color: #64748b;
        }

        .detail .nilai {
            font-weight: 600;
            text-align: right;
        }

        .catatan {
            margin-top: 18px;
            padding: 10px 12px;
            border-radius: 8px;
            background: #eff6ff;
            color: #1d4ed8;
            font-size: 11px;
            line-height: 1.5;
            text-align: center;
        }

        .aksi {
            max-width: 360px;
            margin: 16px auto 0;
            display: flex;
            gap: 8px;
        }

        .aksi button,
        .aksi a {
            flex: 1;
            padding: 10px 12px;
            border: 0;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            text-align: center;
            text-decoration: none;
            cursor: pointer;
        }

        .aksi button {
            background: #2563eb;
            color: #ffffff;
        }

        .aksi a {
            background: #e2e8f0;
            color: #0f172a;
        }

        @media print {
            body {
                padding: 0;
                background: #ffffff;
            }

            .tiket {
                box-shadow: none;
                border: 1px solid #e2e8f0;
            }

            .aksi {
                display: none;
            }
        }
    </style>
</head>

<body onload="window.print()">

    <div class="tiket">
        <div class="klinik">
            <h1>{{ strtoupper(config('app.name')) }}</h1>
            <p>Sistem Informasi Pelayanan Klinik</p>
        </div>

        <div class="antrean">
            <small>Nomor Antrean</small>
            <div class="nomor">{{ str_pad($kunjungan->nomor_antrean, 3, '0', STR_PAD_LEFT) }}</div>
        </div>

        <div class="detail">
            <div class="baris">
                <span class="label">Nama Pasien</span>
                <span class="nilai">{{ $kunjungan->pasien->nama_pasien }}</span>
            </div>

            <div class="baris">
                <span class="label">No. Rekam Medis</span>
                <span class="nilai">{{ $kunjungan->pasien->nomor_rekam_medis }}</span>
            </div>

            <div class="baris">
                <span class="label">Dokter</span>
                <span class="nilai">{{ $kunjungan->dokter?->pengguna?->nama_pengguna ?? '-' }}</span>
            </div>

            <div class="baris">
                <span class="label">Tanggal</span>
                <span class="nilai">{{ $kunjungan->tanggal_kunjungan->translatedFormat('d F Y') }}</span>
            </div>

            <div class="baris">
                <span class="label">Waktu Daftar</span>
                <span class="nilai">{{ $kunjungan->waktu_daftar?->format('H:i') ?? $kunjungan->created_at?->format('H:i') ?? '-' }}</span>
            </div>

            <div class="baris">
                <span class="label">Status</span>
                <span class="nilai">{{ \App\Enums\StatusKunjungan::labelFor($kunjungan->status_kunjungan) }}</span>
            </div>
        </div>

        <div class="catatan">
            Mohon menunggu, nomor antrean akan dipanggil sesuai urutan.
            Simpan tiket ini sampai selesai pelayanan.
        </div>
    </div>

    <div class="aksi">
        <button type="button" onclick="window.print()">Cetak</button>
        <a href="{{ route('kunjungan.show', $kunjungan->id) }}">Tutup</a>
    </div>

</body>

</html>
