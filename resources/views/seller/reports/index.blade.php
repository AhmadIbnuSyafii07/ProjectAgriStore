@extends('seller.layout')

@section('title', 'Laporan Penjualan')

@section('content')
@php
    $topMax   = $top->isNotEmpty() ? max((int) $top->max(), 1) : 1;
    $todayStr = now()->toDateString();
    $weekStr  = now()->subDays(6)->toDateString();
    $monthStr = now()->startOfMonth()->toDateString();
@endphp

<div class="sp-banner">
    <div class="sp-banner-text">
        <span class="sp-kicker">Analitik &amp; Pembukuan</span>
        <h1>Laporan Penjualan</h1>
        <p>Rekap transaksi lunas periode <strong>{{ $from->format('d M Y') }}</strong> s/d <strong>{{ $to->format('d M Y') }}</strong>.</p>
    </div>
    <div class="sp-banner-actions no-print">
        <a class="btn btn-light sp-add-btn"
           href="{{ route('seller.reports.index', ['from' => $from->toDateString(), 'to' => $to->toDateString(), 'export' => 'csv']) }}">
            <x-seller.icon name="download" :size="17" /> Unduh Excel (CSV)
        </a>
        <button type="button" class="btn btn-glass sr-print-btn" id="srPrintBtn">
            <x-seller.icon name="print" :size="17" /> Cetak / PDF
        </button>
    </div>
</div>

{{-- Toolbar Filter Periode + Shortcut Rentang Cepat --}}
<div class="so-toolbar no-print">
    <div class="so-tabs">
        <a href="{{ route('seller.reports.index', ['from' => $todayStr, 'to' => $todayStr]) }}"
           class="so-tab {{ $from->toDateString() === $todayStr && $to->toDateString() === $todayStr ? 'active' : '' }}">
            Hari Ini
        </a>
        <a href="{{ route('seller.reports.index', ['from' => $weekStr, 'to' => $todayStr]) }}"
           class="so-tab {{ $from->toDateString() === $weekStr && $to->toDateString() === $todayStr ? 'active' : '' }}">
            7 Hari Terakhir
        </a>
        <a href="{{ route('seller.reports.index', ['from' => $monthStr, 'to' => $todayStr]) }}"
           class="so-tab {{ $from->toDateString() === $monthStr && $to->toDateString() === $todayStr ? 'active' : '' }}">
            Bulan Ini
        </a>
    </div>

    <form method="GET" class="sr-date-form">
        <label class="sr-date-field">
            <span>Dari</span>
            <input type="date" name="from" value="{{ $from->toDateString() }}">
        </label>
        <label class="sr-date-field">
            <span>Sampai</span>
            <input type="date" name="to" value="{{ $to->toDateString() }}">
        </label>
        <button class="btn btn-primary sp-filter-btn" type="submit">Tampilkan</button>
    </form>
</div>

{{-- 3 Kartu Ringkasan KPI Berwarna --}}
<section class="sr-kpi-grid">
    <article class="so-kpi-card is-emerald">
        <span class="so-kpi-ico"><x-seller.icon name="wallet" :size="22" /></span>
        <div>
            <small>Total Pendapatan Lunas</small>
            <strong>Rp {{ number_format($summary['revenue'], 0, ',', '.') }}</strong>
        </div>
    </article>
    <article class="so-kpi-card is-indigo">
        <span class="so-kpi-ico"><x-seller.icon name="cart" :size="22" /></span>
        <div>
            <small>Jumlah Pesanan</small>
            <strong>{{ $summary['orders'] }} Transaksi</strong>
        </div>
    </article>
    <article class="so-kpi-card is-amber">
        <span class="so-kpi-ico"><x-seller.icon name="box" :size="22" /></span>
        <div>
            <small>Total Barang Terjual</small>
            <strong>{{ $summary['items'] }} Unit</strong>
        </div>
    </article>
</section>

<section class="sr-content-grid">
    <article class="panel table-panel sp-table-card">
        <div class="sd-table-head">
            <h2>Rincian Transaksi Penjualan</h2>
            <span class="sr-count-pill">{{ $orders->count() }} pesanan</span>
        </div>
        <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <th>Kode Pesanan</th>
                        <th>Tanggal</th>
                        <th>Pembeli</th>
                        <th>Produk</th>
                        <th class="right">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $o)
                        <tr>
                            <td class="mono so-code">#{{ $o->order_number }}</td>
                            <td>{{ $o->created_at->format('d M Y') }}</td>
                            <td><strong class="so-buyer-name">{{ $o->buyer?->name ?? 'Pembeli' }}</strong></td>
                            <td class="so-prod-cell">{{ $o->product_summary }}</td>
                            <td class="right sp-price-cell">Rp {{ number_format($o->grand_total, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="empty">Tidak ada penjualan lunas pada rentang tanggal ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </article>

    <article class="panel">
        <div class="sd-row-head">
            <h2>Produk Terlaris</h2>
            <span class="sr-count-pill">Top {{ $top->count() }}</span>
        </div>
        @if ($top->isEmpty())
            <p class="muted">Belum ada data penjualan pada periode ini.</p>
        @else
            <div class="sr-top-list">
                @foreach ($top as $name => $qty)
                    @php
                        $rank   = $loop->iteration;
                        $barPct = max(12, round(((int) $qty / $topMax) * 100));
                    @endphp
                    <div class="sr-top-item">
                        <div class="sr-top-head">
                            <div class="sr-top-title">
                                <span class="sd-rank {{ $rank === 1 ? 'is-first' : '' }}">#{{ $rank }}</span>
                                <strong>{{ $name }}</strong>
                            </div>
                            <span class="sd-sold-pill">{{ $qty }} terjual</span>
                        </div>
                        <div class="sk-meter">
                            <span class="sk-meter-fill is-indigo" style="width: {{ $barPct }}%"></span>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </article>
</section>
@endsection