<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Kode OTP Terkirim - Klinik Umum</title>

    <style>
        body {
            font-family: Arial, Helvetica, sans-serif;
            background: #f3f4f6;
            color: #1f2937;
            margin: 0;
            padding: 0;
        }

        .kotak {
            max-width: 520px;
            margin: 48px auto;
            background: #ffffff;
            border-radius: 10px;
            padding: 32px;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.08);
            text-align: center;
        }

        .ikon {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            background: #dcfce7;
            color: #16a34a;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            margin: 0 auto 16px;
        }

        h1 {
            font-size: 20px;
            margin: 0 0 12px;
        }

        p {
            line-height: 1.6;
            margin: 0 0 12px;
        }

        .email {
            font-weight: bold;
            word-break: break-all;
        }

        .peringatan {
            background: #fef2f2;
            color: #b91c1c;
            border-radius: 8px;
            padding: 12px 16px;
            margin-bottom: 16px;
            text-align: left;
        }

        .petunjuk {
            color: #6b7280;
            font-size: 14px;
        }
    </style>
</head>

<body>

    <div class="kotak">
        <div class="ikon">&#10003;</div>

        <h1>Kode OTP Sudah Dikirim</h1>

        @if (! empty($error))
            <div class="peringatan">{{ $error }}</div>
        @else
            <p>
                Kode OTP telah dikirim ke <span class="email">{{ $email }}</span>.
            </p>
        @endif

        <p>
            Silakan kembali ke email Anda dan tunggu kode OTP 6 digit.
            Masukkan kode tersebut pada halaman login.
        </p>

        <p class="petunjuk">
            Tab ini akan menutup otomatis. Jika tidak, Anda bisa menutupnya
            dan kembali ke email.
        </p>
    </div>

    <script>
        setTimeout(function () {
            window.open('', '_self');
            window.close();
        }, 1500);
    </script>

</body>

</html>
