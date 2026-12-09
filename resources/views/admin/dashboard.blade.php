@extends('layouts.layouts_admin.admin')

@section('title', 'Dashboard')
@section('page_title', 'Dashboard Super Admin')
@section('subtitle', 'Ringkasan aktivitas platform SawitSupply hari ini.')

@section('content')
    @if (session('success'))
        <div class="alert success">{{ session('success') }}</div>
    @endif

    {{-- 4 KARTU STATISTIK GRADASI + SPARKLINE (Dapat Diklik ke Halaman Kelola) --}}
    <section class="stats v3-stats">
        @foreach ($stats as $s)
            <a href="{{ $s['route'] }}" class="stat v3-stat v3-stat-link {{ $s['color'] }}" title="Buka halaman {{ $s['title'] }}">
                <div class="stat-head">
                    <span class="stat-title">{{ $s['title'] }}</span>
                    <span class="stat-icon">
                        <x-admin.icon :name="$s['icon']" :size="16" />
                    </span>
                </div>
                <strong class="stat-value">{{ $s['value'] }}</strong>
                <div class="stat-foot">
                    <div class="stat-meta">
                        <span>{{ $s['label'] }} · {{ $s['note'] }}</span>
                    </div>
                    <svg viewBox="0 0 100 40" preserveAspectRatio="none" class="spark">
                        <path d="{{ $s['path']['area'] }}" fill="rgba(255,255,255,.18)"/>
                        <path d="{{ $s['path']['line'] }}" fill="none" stroke="rgba(255,255,255,.85)" stroke-width="2.2" stroke-linecap="round" vector-effect="non-scaling-stroke"/>
                    </svg>
                </div>
            </a>
        @endforeach
    </section>

    {{-- TOKO MENUNGGU PERSETUJUAN --}}
    <section class="card v3-card">
        <div class="table-head">
            <h2 class="card-title">Toko Baru Menunggu Persetujuan (Verifikasi Vendor)</h2>
            @if ($tokoMenunggu > $pendingStores->count())
                <a href="{{ route('admin.toko', ['status' => 'menunggu']) }}" class="dash-link">Lihat semua ({{ $tokoMenunggu }})</a>
            @endif
        </div>
        <table class="table">
            <thead>
                <tr>
                    <th>Nama Toko</th><th>Email Pendaftar</th><th>Tanggal Daftar</th>
                    <th>Status</th><th class="center">Aksi Verifikasi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pendingStores as $toko)
                    <tr>
                        <td>{{ $toko['nama'] }}</td>
                        <td>{{ $toko['email'] }}</td>
                        <td>{{ $toko['tanggal'] }}</td>
                        <td><span class="pill pending">Pending</span></td>
                        <td class="center">
                            <form method="POST" action="{{ route('admin.toko.setujui', $toko['id']) }}" class="inline-form">
                                @csrf @method('PATCH')
                                <button class="btn approve"><x-admin.icon name="check" :size="12" /> Setujui</button>
                            </form>
                            <form method="POST" action="{{ route('admin.toko.tolak', $toko['id']) }}" class="inline-form">
                                @csrf @method('PATCH')
                                <button class="btn reject"><x-admin.icon name="x" :size="12" /> Tolak</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty">Tidak ada toko yang menunggu verifikasi.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>

    {{-- GRAFIK + TRANSAKSI --}}
    <section class="grid-2">
        <div class="card v3-card">
            <div class="table-head">
                <h2 class="card-title">Statistik Transaksi Bulanan ({{ now()->year }})</h2>
                <span class="v3-chart-hint">Arahkan kursor ke titik</span>
            </div>

            @if ($adaData)
                <div class="v3-chart-wrap" id="adminChartWrap">
                    <div class="v3-chart-tooltip" id="adminChartTooltip"></div>
                    <svg viewBox="0 0 400 200" preserveAspectRatio="none" class="area-chart">
                        <defs>
                            <linearGradient id="areaGrad" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#38bdf8" stop-opacity="0.55"/>
                                <stop offset="50%" stop-color="#7c3aed" stop-opacity="0.35"/>
                                <stop offset="100%" stop-color="#311042" stop-opacity="0.02"/>
                            </linearGradient>
                        </defs>
                        {{-- Garis kisi halus --}}
                        <line x1="0" y1="40" x2="400" y2="40" stroke="rgba(255,255,255,0.06)" stroke-width="1"/>
                        <line x1="0" y1="90" x2="400" y2="90" stroke="rgba(255,255,255,0.06)" stroke-width="1"/>
                        <line x1="0" y1="140" x2="400" y2="140" stroke="rgba(255,255,255,0.06)" stroke-width="1"/>
                        <path d="{{ $chart['area'] }}" fill="url(#areaGrad)"/>
                        <path d="{{ $chart['line'] }}" fill="none" stroke="#38bdf8" stroke-width="2.5" stroke-linecap="round" vector-effect="non-scaling-stroke"/>

                        {{-- Titik interaktif per bulan --}}
                        @foreach ($chartPoints as $pt)
                            <circle
                                cx="{{ $pt['x'] }}"
                                cy="{{ $pt['y'] }}"
                                r="{{ $pt['nilai'] > 0 ? 4.2 : 2.5 }}"
                                class="v3-chart-dot {{ $pt['nilai'] > 0 ? 'has-val' : '' }}"
                                data-bulan="{{ $pt['bulan'] }} {{ now()->year }}"
                                data-nominal="{{ $pt['nominal'] }}"
                            />
                        @endforeach
                    </svg>
                </div>
            @else
                <div class="chart-empty">Belum ada data transaksi.<br>Grafik terisi otomatis saat pesanan masuk.</div>
            @endif
            <div class="months">
                @foreach ($bulan as $b)
                    <span>{{ $b }}</span>
                @endforeach
            </div>
        </div>

        <div class="card v3-card">
            <div class="table-head">
                <h2 class="card-title">Transaksi Terbaru Global</h2>
                <a href="{{ route('admin.transaksi') }}" class="dash-link">Lihat Semua &rarr;</a>
            </div>

            <div class="v3-status-strip">
                <span class="v3-st-chip proc">Diproses: <strong>{{ $ringkasanStatus['diproses'] }}</strong></span>
                <span class="v3-st-chip ship">Dikirim: <strong>{{ $ringkasanStatus['dikirim'] }}</strong></span>
                <span class="v3-st-chip done">Selesai: <strong>{{ $ringkasanStatus['selesai'] }}</strong></span>
            </div>

            <table class="table compact">
                <thead>
                    <tr><th>No. Invoice</th><th>Pembeli</th><th>Vendor</th><th>Total</th><th>Status</th></tr>
                </thead>
                <tbody>
                    @forelse ($transaksi as $t)
                        <tr>
                            <td class="inv-code">{{ $t['invoice'] }}</td>
                            <td>{{ $t['pembeli'] }}</td>
                            <td>{{ $t['vendor'] }}</td>
                            <td class="td-price">{{ $t['total'] }}</td>
                            <td><span class="tag {{ $t['kelas'] }}"><i class="st-dot"></i>{{ $t['label'] }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty">Belum ada transaksi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- PERINGKAT TOKO TERLARIS --}}
    <section class="card v3-card">
        <div class="table-head">
            <h2 class="card-title">Peringkat Toko Berdasarkan Volume Penjualan</h2>
            <a href="{{ route('admin.laporan') }}" class="dash-link">Laporan Global &rarr;</a>
        </div>

        @if (count($topToko) > 0)
            @php $maxOmzet = max(array_column($topToko, 'raw')) ?: 1; @endphp
            <div class="v3-top-stores">
                @foreach ($topToko as $idx => $tk)
                    <div class="v3-store-row">
                        <div class="v3-store-rank">#{{ $idx + 1 }}</div>
                        <div class="v3-store-info">
                            <div class="v3-store-top">
                                <strong>{{ $tk['nama'] }}</strong>
                                <span class="v3-store-omzet">{{ $tk['omzet'] }}</span>
                            </div>
                            <div class="v3-store-sub">
                                <span>{{ $tk['wilayah'] }} · {{ $tk['orders'] }} pesanan</span>
                            </div>
                            <div class="v3-store-bar">
                                <span style="width: {{ max(8, round(($tk['raw'] / $maxOmzet) * 100)) }}%;"></span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="empty" style="padding:18px 0;">Belum ada data penjualan toko.</div>
        @endif
    </section>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const wrap = document.getElementById('adminChartWrap');
        const tip  = document.getElementById('adminChartTooltip');
        if (!wrap || !tip) return;

        wrap.querySelectorAll('.v3-chart-dot').forEach(dot => {
            dot.addEventListener('mouseenter', function () {
                tip.innerHTML = '<strong>' + this.dataset.bulan + '</strong><span>' + this.dataset.nominal + '</span>';
                tip.classList.add('show');
            });
            dot.addEventListener('mousemove', function (e) {
                const rect = wrap.getBoundingClientRect();
                tip.style.left = (e.clientX - rect.left) + 'px';
                tip.style.top  = (e.clientY - rect.top - 12) + 'px';
            });
            dot.addEventListener('mouseleave', function () {
                tip.classList.remove('show');
            });
        });
    });
    </script>
@endsection