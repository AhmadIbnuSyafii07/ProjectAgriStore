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
    $c1    = $pct($status['completed']);
    $c2    = $c1 + $pct($status['processed']);
    $c3    = $c2 + $pct($status['shipped']);
    $donut = $total > 0
        ? "conic-gradient(#10B981 0 {$c1}%, #4F46E5 {$c1}% {$c2}%, #0EA5E9 {$c2}% {$c3}%, #F97316 {$c3}% 100%)"
        : 'conic-gradient(#E8EAF7 0 100%)';

    $legend = [
        'completed' => ['label' => 'Selesai',  'color' => '#10B981'],
        'processed' => ['label' => 'Diproses', 'color' => '#4F46E5'],
        'shipped'   => ['label' => 'Dikirim',  'color' => '#0EA5E9'],
        'pending'   => ['label' => 'Menunggu', 'color' => '#F97316'],
    ];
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

    <div class="glass sd-glass-rating">
        Rating toko
        <b>{{ ($stats['total_reviews'] ?? 0) > 0 ? '★ ' . number_format($stats['avg_rating'], 1, ',', '.') . ' (' . $stats['total_reviews'] . ')' : 'Baru' }}</b>
    </div>
    <a href="{{ route('seller.chat.index') }}" class="glass sd-glass-chat">
        Chat belum dibaca
        <b>{{ $stats['unread_chats'] ?? 0 }} pesan</b>
    </a>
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
                    <div class="bar {{ $val === 0 ? 'is-zero' : '' }}" style="height: {{ $val > 0 ? max(12, round($val / $weeklyMax * 100)) : 4 }}%"></div>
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
                @foreach ($legend as $key => $info)
                    <li>
                        <i class="sw" style="background: {{ $info['color'] }}"></i>
                        {{ $info['label'] }} {{ $pct($status[$key]) }}% ({{ $status[$key] }})
                    </li>
                @endforeach
            </ul>
        </div>
    </article>
</section>

<section class="panel table-panel">
    <div class="sd-table-head">
        <h2>Pesanan terbaru</h2>
        <a href="{{ route('seller.orders.index') }}" class="link sd-link-flat">Semua pesanan</a>
    </div>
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
        <div class="sd-row-head">
            <h2>Pendapatan bulanan ({{ now()->year }})</h2>
            <small class="sd-rev-total">Total: Rp {{ number_format(array_sum($monthlyRawMap), 0, ',', '.') }}</small>
        </div>
        <div class="bars bars-sm sd-monthly-bars">
            @foreach ($monthlyRawMap as $m => $rawVal)
                @php
                    $barPct = $adaPendapatan && $rawVal > 0
                        ? max(14, round($rawVal / $monthlyMax * 100))
                        : 5;
                @endphp
                <div class="bar-col" title="{{ $m }}: Rp {{ number_format($rawVal, 0, ',', '.') }}">
                    <div class="bar {{ $rawVal <= 0 ? 'is-zero' : '' }}" style="height: {{ $barPct }}%"></div>
                    <span>{{ $m }}</span>
                </div>
            @endforeach
        </div>
    </article>
</section>

<section class="grid-2 sd-bottom-grid">
    <article class="panel">
        <div class="sd-row-head">
            <h2>Produk terlaris</h2>
            <a href="{{ route('seller.products.index') }}" class="link sd-link-flat">Katalog toko</a>
        </div>
        @if ($topProducts->isEmpty())
            <p class="muted">Belum ada produk yang terjual.</p>
        @else
            <div class="sd-top-list">
                @foreach ($topProducts as $idx => $tp)
                    <div class="sd-top-item">
                        <div class="sd-top-left">
                            <span class="sd-rank {{ $idx === 0 ? 'is-first' : '' }}">#{{ $idx + 1 }}</span>
                            <div class="sd-top-info">
                                <strong class="sd-top-name">{{ $tp->product_name }}</strong>
                                <span class="sd-top-sub">Omzet: Rp {{ number_format($tp->total_omzet, 0, ',', '.') }}</span>
                            </div>
                        </div>
                        <span class="sd-sold-pill">{{ $tp->total_terjual }} terjual</span>
                    </div>
                @endforeach
            </div>
        @endif
    </article>

    <article class="panel">
        <div class="sd-row-head">
            <h2>Ulasan pembeli terbaru</h2>
            <span class="sd-rating-badge">
                {{ ($stats['total_reviews'] ?? 0) > 0 ? '★ ' . number_format($stats['avg_rating'], 1, ',', '.') . ' / 5,0' : 'Belum ada rating' }}
            </span>
        </div>
        @if ($recentReviews->isEmpty())
            <p class="muted">Belum ada ulasan dari pembeli. Ulasan akan muncul setelah pesanan selesai.</p>
        @else
            <div class="sd-rev-list">
                @foreach ($recentReviews as $rev)
                    <div class="sd-rev-item">
                        <div class="sd-rev-top">
                            <strong>{{ $rev->user->name ?? 'Pembeli' }}</strong>
                            <span class="sd-rev-stars">{{ str_repeat('★', $rev->rating) }}{{ str_repeat('☆', 5 - $rev->rating) }}</span>
                        </div>
                        <div class="sd-rev-prod">{{ $rev->product->product_name ?? 'Produk' }} · {{ $rev->created_at?->diffForHumans() }}</div>
                        <p class="sd-rev-text">"{{ $rev->komentar ?: 'Produk sesuai deskripsi dan dikirim dengan baik.' }}"</p>
                    </div>
                @endforeach
            </div>
        @endif
    </article>
</section>
@endsection