<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Global SawitSupply ({{ $dari->format('d M Y') }} - {{ $sampai->format('d M Y') }})</title>
    <style>
        * { box-sizing: border-box; font-family: 'Segoe UI', Arial, sans-serif; }
        body { color: #1e293b; margin: 0; padding: 28px 36px; font-size: 12px; background: #fff; }
        .header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #0f172a; padding-bottom: 14px; margin-bottom: 20px; }
        .brand { font-size: 20px; font-weight: 700; color: #0f172a; }
        .brand small { display: block; font-size: 11px; font-weight: 400; color: #64748b; margin-top: 2px; }
        .meta { text-align: right; font-size: 11px; color: #475569; line-height: 1.5; }
        .kpi-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 22px; }
        .kpi { border: 1px solid #cbd5e1; border-radius: 8px; padding: 12px; background: #f8fafc; }
        .kpi span { font-size: 10.5px; color: #64748b; display: block; }
        .kpi strong { font-size: 15px; color: #0f172a; display: block; margin: 4px 0; }
        .kpi small { font-size: 10px; color: #475569; }
        h2 { font-size: 13px; text-transform: uppercase; letter-spacing: .4px; color: #0f172a; margin: 18px 0 8px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        th, td { border: 1px solid #cbd5e1; padding: 8px 10px; text-align: left; }
        th { background: #f1f5f9; font-weight: 600; color: #334155; font-size: 11px; }
        .right { text-align: right; }
        .center { text-align: center; }
        .footer { margin-top: 24px; padding-top: 10px; border-top: 1px solid #e2e8f0; font-size: 10.5px; color: #64748b; display: flex; justify-content: space-between; }
        .no-print { background: #1e293b; color: #fff; padding: 10px 16px; border-radius: 8px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; }
        .no-print button { background: #10b981; color: #fff; border: 0; padding: 7px 14px; border-radius: 6px; font-weight: 600; cursor: pointer; }
        @media print { .no-print { display: none; } body { padding: 0; } }
    </style>
</head>
<body onload="window.print()">

    <div class="no-print">
        <span>Pratinjau Cetak PDF — Pilih <strong>Save as PDF</strong> pada dialog cetak browser.</span>
        <button onclick="window.print()">Cetak / Simpan PDF</button>
    </div>

    <div class="header">
        <div class="brand">
            SawitSupply — Laporan Global Platform
            <small>Ringkasan Pendapatan, Distribusi Kategori &amp; Performa Vendor</small>
        </div>
        <div class="meta">
            <strong>Periode:</strong> {{ $dari->locale('id')->translatedFormat('d M Y') }} – {{ $sampai->locale('id')->translatedFormat('d M Y') }}<br>
            <strong>Kategori:</strong> {{ request('kategori') ?: 'Semua Kategori' }}<br>
            <strong>Dicetak:</strong> {{ now()->locale('id')->translatedFormat('d M Y, H:i') }} WIB
        </div>
    </div>

    <div class="kpi-grid">
        <div class="kpi">
            <span>Total Pendapatan Platform</span>
            <strong>Rp {{ number_format($ringkasan['pendapatan'], 0, ',', '.') }}</strong>
            <small>{{ $ringkasan['pertumbuhan'] >= 0 ? '+' : '' }}{{ $ringkasan['pertumbuhan'] }}% dari bulan lalu</small>
        </div>
        <div class="kpi">
            <span>Total Transaksi Sukses</span>
            <strong>{{ number_format($ringkasan['transaksi'], 0, ',', '.') }}</strong>
            <small>Pesanan selesai</small>
        </div>
        <div class="kpi">
            <span>Produk Terlaris</span>
            <strong>{{ $ringkasan['terlaris'] }}</strong>
            <small>{{ number_format($ringkasan['terjual'], 0, ',', '.') }} terjual</small>
        </div>
        <div class="kpi">
            <span>Vendor Aktif</span>
            <strong>{{ $ringkasan['vendor_aktif'] }} Toko</strong>
            <small>Dari {{ $ringkasan['total_toko'] }} toko terdaftar</small>
        </div>
    </div>

    <h2>Distribusi Penjualan per Kategori</h2>
    <table>
        <thead>
            <tr>
                <th>Kategori Produk</th>
                <th class="right">Total Penjualan</th>
                <th class="right">Persentase</th>
            </tr>
        </thead>
        <tbody>
            @php $sumDist = collect($distribusi)->sum('nilai'); @endphp
            @foreach ($distribusi as $d)
                <tr>
                    <td>{{ $d['kategori'] }}</td>
                    <td class="right">Rp {{ number_format($d['nilai'], 0, ',', '.') }}</td>
                    <td class="right">{{ $sumDist > 0 ? round($d['nilai'] / $sumDist * 100) : 0 }}%</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>Rekapitulasi Performa Vendor</h2>
    <table>
        <thead>
            <tr>
                <th>Nama Vendor</th>
                <th>Wilayah</th>
                <th class="center">Total Produk</th>
                <th class="center">Pesanan Selesai</th>
                <th class="right">Total Omzet</th>
                <th class="right">Kontribusi</th>
                <th class="center">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($vendor as $v)
                @php $kontribusi = $totalOmzet > 0 ? round($v->omzet / $totalOmzet * 100) : 0; @endphp
                <tr>
                    <td>{{ $v->nama }}</td>
                    <td>{{ $v->wilayah }}</td>
                    <td class="center">{{ number_format($v->produk, 0, ',', '.') }}</td>
                    <td class="center">{{ number_format($v->pesanan, 0, ',', '.') }}</td>
                    <td class="right">Rp {{ number_format($v->omzet, 0, ',', '.') }}</td>
                    <td class="right">{{ $kontribusi }}%</td>
                    <td class="center">{{ ucfirst($v->status) }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="center">Belum ada data vendor.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        <span>SawitSupply — Bengkel Pemrograman Web, Politeknik Caltex Riau</span>
        <span>Dokumen dibuat otomatis oleh sistem Super Admin</span>
    </div>
</body>
</html>