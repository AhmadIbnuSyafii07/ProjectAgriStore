@extends('seller.layout')

@section('title', 'Pesanan')

@section('content')
@php
    $activeStatus = (string) request('status', '');
    $tabs = [
        ''          => ['label' => 'Semua Pesanan',  'count' => $statusCounts['all'] ?? 0],
        'new'       => ['label' => 'Perlu Diproses', 'count' => $statusCounts['new'] ?? 0],
        'shipped'   => ['label' => 'Dikirim',        'count' => $statusCounts['shipped'] ?? 0],
        'completed' => ['label' => 'Selesai',        'count' => $statusCounts['completed'] ?? 0],
        'cancelled' => ['label' => 'Dibatalkan',     'count' => $statusCounts['cancelled'] ?? 0],
    ];
@endphp

<div class="sp-banner">
    <div class="sp-banner-text">
        <span class="sp-kicker">Manajemen Transaksi</span>
        <h1>Pesanan Toko</h1>
        <p>Pantau pembayaran, input nomor resi pengiriman, dan selesaikan pesanan pembeli dengan cepat.</p>
    </div>
    <div class="sp-banner-actions">
        <div class="sp-mini-stat">
            <span>Total Omzet Lunas</span>
            <strong>Rp {{ number_format($paidTotal ?? 0, 0, ',', '.') }}</strong>
        </div>
        @if (($statusCounts['new'] ?? 0) > 0)
            <a href="{{ route('seller.orders.index', ['status' => 'new']) }}" class="btn btn-light sp-add-btn">
                Proses {{ $statusCounts['new'] }} Pesanan Baru
            </a>
        @endif
    </div>
</div>

{{-- 4 Kartu Ringkasan Status Pesanan --}}
<section class="so-kpi-grid">
    <a href="{{ route('seller.orders.index', ['status' => 'new']) }}" class="so-kpi-card is-amber">
        <span class="so-kpi-ico"><x-seller.icon name="box" :size="22" /></span>
        <div>
            <small>Perlu Diproses</small>
            <strong>{{ $statusCounts['new'] ?? 0 }}</strong>
        </div>
    </a>
    <a href="{{ route('seller.orders.index', ['status' => 'shipped']) }}" class="so-kpi-card is-sky">
        <span class="so-kpi-ico"><x-seller.icon name="cart" :size="22" /></span>
        <div>
            <small>Sedang Dikirim</small>
            <strong>{{ $statusCounts['shipped'] ?? 0 }}</strong>
        </div>
    </a>
    <a href="{{ route('seller.orders.index', ['status' => 'completed']) }}" class="so-kpi-card is-emerald">
        <span class="so-kpi-ico"><x-seller.icon name="check" :size="22" /></span>
        <div>
            <small>Pesanan Selesai</small>
            <strong>{{ $statusCounts['completed'] ?? 0 }}</strong>
        </div>
    </a>
    <a href="{{ route('seller.orders.index') }}" class="so-kpi-card is-indigo">
        <span class="so-kpi-ico"><x-seller.icon name="list" :size="22" /></span>
        <div>
            <small>Semua Transaksi</small>
            <strong>{{ $statusCounts['all'] ?? 0 }}</strong>
        </div>
    </a>
</section>

{{-- Tab Status + Pencarian --}}
<div class="so-toolbar">
    <div class="so-tabs">
        @foreach ($tabs as $key => $tab)
            @php
                $params = array_filter(['status' => $key, 'q' => request('q')], fn ($v) => $v !== null && $v !== '');
            @endphp
            <a href="{{ route('seller.orders.index', $params) }}"
               class="so-tab {{ $activeStatus === $key ? 'active' : '' }}">
                <span>{{ $tab['label'] }}</span>
                <span class="so-tab-badge">{{ $tab['count'] }}</span>
            </a>
        @endforeach
    </div>

    <form method="GET" class="so-search-form">
        @if ($activeStatus !== '')
            <input type="hidden" name="status" value="{{ $activeStatus }}">
        @endif
        <div class="sp-search-wrap so-search-input">
            <x-seller.icon name="search" :size="17" />
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari no. pesanan atau nama pembeli...">
        </div>
        <button class="btn btn-primary sp-filter-btn" type="submit">Cari</button>
        @if (request()->filled('q') || $activeStatus !== '')
            <a href="{{ route('seller.orders.index') }}" class="btn btn-outline">Reset</a>
        @endif
    </form>
</div>

<section class="panel table-panel sp-table-card">
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>Kode Pesanan</th>
                    <th>Tanggal</th>
                    <th>Pembeli</th>
                    <th>Produk</th>
                    <th>Total</th>
                    <th>Pembayaran</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($orders as $o)
                    @php
                        $isCod = str_contains(strtoupper((string) ($o->payment?->payment_method ?? '')), 'COD');
                    @endphp
                    <tr>
                        <td class="mono so-code">#{{ $o->order_number }}</td>
                        <td>{{ $o->created_at->format('d M Y') }}</td>
                        <td>
                            <strong class="so-buyer-name">{{ $o->buyer?->name ?? 'Pembeli' }}</strong>
                        </td>
                        <td class="so-prod-cell">{{ $o->product_summary }}</td>
                        <td class="sp-price-cell">Rp {{ number_format($o->grand_total, 0, ',', '.') }}</td>
                        <td>
                            @if ($isCod && $o->payment_status !== 'paid')
                                <span class="chip chip-cod">COD (Bayar di Tempat)</span>
                            @else
                                <span class="chip chip-{{ $o->payment_status }}">{{ $o->payment_label }}</span>
                            @endif
                        </td>
                        <td><span class="chip chip-{{ $o->order_status }}">{{ $o->order_label }}</span></td>
                        <td>
                            <a href="{{ route('seller.orders.show', $o) }}" class="btn btn-sm btn-primary so-detail-btn">
                                <x-seller.icon name="eye" :size="15" /> Detail
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="empty">
                            Belum ada pesanan pada kategori ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('seller.partials.pager', ['paginator' => $orders])
</section>
@endsection