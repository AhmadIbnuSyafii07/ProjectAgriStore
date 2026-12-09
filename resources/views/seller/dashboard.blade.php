@extends('seller.layout')

@section('title', 'Dashboard')

@section('content')
@php
    $weeklyMax     = max(max($weekly), 1);
    $monthlyRawMap = $monthlyRaw ?? array_map(fn ($v) => $v * 1000000, $monthly);
    $monthlyMax    = max(max($monthlyRawMap), 1);
    $adaPendapatan = array_sum($monthlyRawMap) > 0;

    $total = array_sum($status);
    $pct   = fn ($n) => $total > 0 ? round($n / $total * 100) : 0;
    $p     = $pct($status['processed']);
    $s     = $p + $pct($status['shipped']);
    $donut = $total > 0
        ? "conic-gradient(#4F46E5 0 {$p}%, #14B8A6 {$p}% {$s}%, #F97316 {$s}% 100%)"
        : 'conic-gradient(#E8EAF7 0 100%)';
    $legend = ['processed' => 'Diproses', 'shipped' => 'Dikirim', 'pending' => 'Menunggu'];
@endphp

<section class="hero">
    <p class="hero-sub">Halo, {{ auth()->user()->name }}</p>
    <div class="hero-title">Rp {{ number_format($stats['month_revenue'], 0, ',', '.') }}</div>
    <div class="hero-chips">
        <span>Pendapatan bulan ini</span>
        <span>
            @if ($stats['new_orders'] > 0)
                {{ $stats['new_orders'] }} pesanan perlu diproses
            @else
                Belum ada pesanan yang perlu diproses
            @endif
        </span>
    </div>
    <div class="hero-acts">
        <a href="{{ route('seller.products.create') }}" class="btn btn-light">Tambah Produk</a>
        <a href="{{ route('seller.orders.index', ['status' => 'new']) }}" class="btn btn-glass">Lihat Pesanan</a>
    </div>

    <svg class="hero-deco" viewBox="0 0 330 250" fill="none" aria-hidden="true">
        <defs><radialGradient id="orb" cx=".35" cy=".3" r=".8"><stop offset="0" stop-color="#fff" stop-opacity=".75"/><stop offset="1" stop-color="#fff" stop-opacity=".05"/></radialGradient></defs>
        <g stroke="#fff"><circle cx="235" cy="140" r="170" stroke-opacity=".08"/><circle cx="235" cy="140" r="130" stroke-opacity=".12"/><circle cx="235" cy="140" r="90" stroke-opacity=".18"/>
        <path d="M0 235C90 170 190 245 330 110" stroke-opacity=".4" stroke-width="1.5"/><path d="M0 215C90 150 190 225 330 90" stroke-opacity=".22"/></g>
        <circle cx="235" cy="140" r="52" fill="url(#orb)"/><circle cx="235" cy="140" r="52" stroke="#fff" stroke-opacity=".45"/>
    </svg>
    <div class="glass" style="right:300px;top:34px">Pesanan baru<b>{{ $stats['new_orders'] }}</b></div>
    <div class="glass" style="right:60px;top:150px">Produk aktif<b>{{ $stats['active_products'] }}</b></div>
</section>

<section class="stats">
    <article class="stat">
        <span class="stat-ico"><x-seller.icon name="box" :size="22" /></span>
        <div><small>Pesanan baru</small><strong>{{ $stats['new_orders'] }}</strong></div>
    </article>
    <article class="stat">
        <span class="stat-ico"><x-seller.icon name="check" :size="22" /></span>
        <div><small>Produk aktif</small><strong>{{ $stats['active_products'] }}</strong></div>
    </article>
    <article class="stat stat-warn">
        <span class="stat-ico"><x-seller.icon name="alert" :size="22" /></span>
        <div><small>Stok menipis</small><strong>{{ $stats['low_stock'] }}</strong></div>
    </article>
    <article class="stat">
        <span class="stat-ico"><x-seller.icon name="wallet" :size="22" /></span>
        <div><small>Pendapatan bulan ini</small><strong>Rp {{ number_format($stats['month_revenue'], 0, ',', '.') }}</strong></div>
    </article>
</section>

<section class="grid-2">
    <article class="panel">
        <h2>Penjualan 7 hari (jumlah pesanan)</h2>
        <div class="bars bars-lg">
            @foreach ($weekly as $day => $val)
                <div class="bar-col" title="{{ $day }}: {{ $val }} pesanan">
                    <div class="bar" style="height: {{ $val > 0 ? max(12, round($val / $weeklyMax * 100)) : 4 }}%; {{ $val === 0 ? 'opacity:.22;' : '' }}"></div>
                    <span>{{ $day }}</span>
                </div>
            @endforeach
        </div>
    </article>

    <article class="panel">
        <h2>Status pesanan</h2>
        <div class="donut-wrap">
            <div class="donut" style="background: {{ $donut }}">
                <div class="donut-hole"><strong>{{ $total }}</strong><span>pesanan</span></div>
            </div>
            <ul class="legend">
                @foreach ($legend as $key => $label)
                    <li><i class="sw sw-{{ $key }}"></i>{{ $label }} {{ $pct($status[$key]) }}%</li>
                @endforeach
            </ul>
        </div>
    </article>
</section>

<section class="panel table-panel">
    <div class="table-scroll">
        <table>
            <thead>
                <tr><th>Kode</th><th>Pembeli</th><th>Produk</th><th>Total</th><th>Status</th><th>Aksi</th></tr>
            </thead>
            <tbody>
                @forelse ($orders as $o)
                    <tr>
                        <td class="mono">#{{ $o->order_number }}</td>
                        <td>{{ $o->buyer?->name }}</td>
                        <td>{{ $o->product_summary }}</td>
                        <td>Rp {{ number_format($o->grand_total, 0, ',', '.') }}</td>
                        <td><span class="chip chip-{{ $o->order_status }}">{{ $o->order_label }}</span></td>
                        <td><a href="{{ route('seller.orders.show', $o) }}" class="btn btn-sm btn-primary">Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty">Belum ada pesanan. Pesanan baru akan muncul di sini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<section class="grid-2">
    <article class="panel">
        <h2>Kelola stok</h2>
        @if ($lowStockItems->isEmpty())
            <p class="muted">Semua stok aman.</p>
        @else
            <ul class="stock-list">
                @foreach ($lowStockItems as $item)
                    <li>
                        <div class="stock-top"><span>{{ $item->product_name }}</span><b>{{ $item->stock }} tersisa</b></div>
                        <div class="meter"><i style="width: {{ min(100, round($item->stock / \App\Models\Product::LOW_STOCK * 100)) }}%"></i></div>
                    </li>
                @endforeach
            </ul>
        @endif
        <a href="{{ route('seller.stock.index') }}" class="link">Kelola semua stok</a>
    </article>

    <article class="panel">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:12px;">
            <h2 style="margin:0;">Pendapatan bulanan ({{ now()->year }})</h2>
            <small style="color:#64748b;font-weight:600;">Total: Rp {{ number_format(array_sum($monthlyRawMap), 0, ',', '.') }}</small>
        </div>
        <div class="bars bars-sm" style="height:150px;align-items:flex-end;">
            @foreach ($monthlyRawMap as $m => $rawVal)
                @php
                    $barPct = $adaPendapatan && $rawVal > 0
                        ? max(14, round($rawVal / $monthlyMax * 100))
                        : 5;
                @endphp
                <div class="bar-col" title="{{ $m }}: Rp {{ number_format($rawVal, 0, ',', '.') }}">
                    <div class="bar" style="height: {{ $barPct }}%; {{ $rawVal <= 0 ? 'opacity:.2;' : '' }}"></div>
                    <span>{{ $m }}</span>
                </div>
            @endforeach
        </div>
    </article>
</section>
@endsection