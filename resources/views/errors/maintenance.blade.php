<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mode Pemeliharaan — {{ $p['nama_platform'] ?? 'SawitSupply' }}</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Inter', 'Segoe UI', system-ui, sans-serif; }
        body {
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 24px;
            background: radial-gradient(circle at 18% 20%, #24294d 0%, #0f1225 58%, #090b17 100%);
            color: #f8fafc;
        }
        .card {
            width: 100%;
            max-width: 520px;
            background: rgba(25, 29, 54, 0.72);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 22px;
            padding: 36px 32px;
            text-align: center;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.45);
        }
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 14px;
            border-radius: 999px;
            background: rgba(244, 63, 94, 0.16);
            border: 1px solid rgba(251, 113, 133, 0.35);
            color: #fda4af;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 18px;
        }
        .dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #fb7185;
            box-shadow: 0 0 10px #fb7185;
        }
        h1 {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 12px;
            letter-spacing: -0.3px;
        }
        p {
            font-size: 14px;
            line-height: 1.65;
            color: #94a3b8;
            margin-bottom: 24px;
        }
        .contact {
            background: rgba(15, 18, 37, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 14px;
            padding: 14px 18px;
            font-size: 13px;
            color: #cbd5e1;
            margin-bottom: 22px;
        }
        .contact strong { color: #ffffff; display: block; margin-bottom: 4px; }
        .actions { display: flex; justify-content: center; gap: 10px; flex-wrap: wrap; }
        .btn {
            display: inline-block;
            padding: 10px 18px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            transition: .2s;
        }
        .btn-primary {
            background: linear-gradient(135deg, #6366f1, #8b5cf6);
            color: #fff;
        }
        .btn-ghost {
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.12);
            color: #cbd5e1;
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="badge"><span class="dot"></span> Pemeliharaan Sistem</div>
        <h1>{{ $p['nama_platform'] ?? 'SawitSupply' }} Sedang Dalam Perbaikan</h1>
        <p>
            Kami sedang melakukan pembaruan layanan untuk meningkatkan kenyamanan transaksi Anda.
            Silakan kembali beberapa saat lagi.
        </p>

        <div class="contact">
            <strong>Butuh Bantuan Mendesak?</strong>
            @if (!empty($p['email_dukungan']))
                Email: {{ $p['email_dukungan'] }}
            @endif
            @if (!empty($p['telepon']))
                <br>Telepon: {{ $p['telepon'] }}
            @endif
        </div>

        <div class="actions">
            <a href="" class="btn btn-primary">Muat Ulang Halaman</a>
            <a href="{{ url('/login') }}" class="btn btn-ghost">Login Admin</a>
        </div>
    </div>
</body>
</html>