@extends('layouts.layouts_admin.admin')

@section('title', 'Dashboard')

@section('content')
    @if (session('success'))
        <div class="alert success">{{ session('success') }}</div>
    @endif

    {{-- KARTU STATISTIK (terhubung ke database) --}}
    <section class="stats">
        @foreach ($stats as $s)
            <div class="stat {{ $s['color'] }}">
                <div class="stat-head">
                    <span class="stat-title">{{ $s['title'] }}</span>
                    <span class="stat-icon"><x-admin.icon :name="$s['icon']" :size="18" /></span>
                </div>
                <strong class="stat-value">{{ $s['value'] }}</strong>
                <div class="stat-foot">
                    <div>
                        <span>{{ $s['label'] }}</span>
                        <span>{{ $s['note'] }}</span>
                    </div>
                    <svg viewBox="0 0 100 40" preserveAspectRatio="none" class="spark">
                        <path d="{{ $s['path']['area'] }}" fill="rgba(255,255,255,.22)"/>
                        <path d="{{ $s['path']['line'] }}" fill="none" stroke="#fff" stroke-width="2" vector-effect="non-scaling-stroke"/>
                    </svg>
                </div>
            </div>
        @endforeach
    </section>

    {{-- TOKO MENUNGGU PERSETUJUAN --}}
    <section class="card">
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
        <div class="card">
            <h2 class="card-title">Statistik Transaksi Bulanan ({{ now()->year }})</h2>
            @if ($adaData)
                <svg viewBox="0 0 400 200" preserveAspectRatio="none" class="area-chart">
                    <defs>
                        <linearGradient id="areaGrad" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0" stop-color="#22b8f0"/>
                            <stop offset=".55" stop-color="#3b82f6"/>
                            <stop offset="1" stop-color="#a855f7"/>
                        </linearGradient>
                    </defs>
                    <path d="{{ $chart['area'] }}" fill="url(#areaGrad)"/>
                    <path d="{{ $chart['line'] }}" fill="none" stroke="#0ea5e9" stroke-width="2.5" vector-effect="non-scaling-stroke"/>
                </svg>
            @else
                <div class="chart-empty">Belum ada data transaksi.<br>Grafik terisi otomatis saat pesanan masuk.</div>
            @endif
            <div class="months">
                @foreach ($bulan as $b)
                    <span>{{ $b }}</span>
                @endforeach
            </div>
        </div>

        <div class="card">
            <h2 class="card-title">Transaksi Terbaru Global</h2>
            <table class="table compact">
                <thead>
                    <tr><th>No. Invoice</th><th>Pembeli</th><th>Vendor</th><th>Total</th><th>Status</th></tr>
                </thead>
                <tbody>
                    @forelse ($transaksi as $t)
                        <tr>
                            <td>{{ $t['invoice'] }}</td>
                            <td>{{ $t['pembeli'] }}</td>
                            <td>{{ $t['vendor'] }}</td>
                            <td>{{ $t['total'] }}</td>
                            <td><span class="tag {{ $t['kelas'] }}">{{ $t['label'] }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty">Belum ada transaksi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection