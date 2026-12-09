@extends('seller.layout')

@section('title', 'Kelola Stok')

@section('content')
@php
    $lowLimit = \App\Models\Product::LOW_STOCK;
    $onlyLow  = request()->boolean('low');
@endphp

<div class="sp-banner">
    <div class="sp-banner-text">
        <span class="sp-kicker">Inventaris Toko</span>
        <h1>Kelola Stok Produk</h1>
        <p>Pantau sisa persediaan dan perbarui jumlah stok secara cepat. Produk dengan stok &le; {{ $lowLimit }} ditandai kritis.</p>
    </div>
    <div class="sp-banner-actions">
        <div class="sp-mini-stat">
            <span>Stok Kritis</span>
            <strong>{{ $kritisCount }} Produk</strong>
        </div>
        <div class="sp-mini-stat">
            <span>Stok Aman</span>
            <strong>{{ $amanCount }} Produk</strong>
        </div>
    </div>
</div>

<div class="so-toolbar">
    <div class="so-tabs">
        <a href="{{ route('seller.stock.index', array_filter(['q' => request('q')])) }}"
           class="so-tab {{ ! $onlyLow ? 'active' : '' }}">
            <span>Semua Produk</span>
            <span class="so-tab-badge">{{ $totalProduk }}</span>
        </a>
        <a href="{{ route('seller.stock.index', array_filter(['q' => request('q'), 'low' => 1])) }}"
           class="so-tab {{ $onlyLow ? 'active' : '' }}">
            <span>Perlu Restok (Kritis)</span>
            <span class="so-tab-badge">{{ $kritisCount }}</span>
        </a>
    </div>

    <form method="GET" class="so-search-form">
        @if ($onlyLow)
            <input type="hidden" name="low" value="1">
        @endif
        <div class="sp-search-wrap so-search-input">
            <x-seller.icon name="search" :size="17" />
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama produk...">
        </div>
        <button class="btn btn-primary sp-filter-btn" type="submit">Cari</button>
        @if (request()->filled('q') || $onlyLow)
            <a href="{{ route('seller.stock.index') }}" class="btn btn-outline">Reset</a>
        @endif
    </form>
</div>

<section class="panel table-panel sp-table-card">
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>Produk</th>
                    <th>Kategori</th>
                    <th>Indikator &amp; Status Stok</th>
                    <th>Perbarui Stok</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($products as $p)
                    @php
                        $barPct = $p->is_low
                            ? max(10, min(100, round(($p->stock / max($lowLimit, 1)) * 50)))
                            : min(100, 50 + round(($p->stock / max($lowLimit * 3, 1)) * 50));
                    @endphp
                    <tr>
                        <td>
                            <div class="sk-prod-cell">
                                @if ($p->image_url)
                                    <img src="{{ $p->image_url }}" alt="{{ $p->product_name }}" class="sk-thumb">
                                @else
                                    <span class="sk-thumb sk-thumb-fallback">{{ strtoupper(mb_substr($p->product_name, 0, 1)) }}</span>
                                @endif
                                <div>
                                    <strong class="sp-prod-name">{{ $p->product_name }}</strong>
                                    <span class="sk-price-sub">Rp {{ number_format($p->price, 0, ',', '.') }}</span>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="sp-cat-badge">{{ $p->category?->category_name ?? 'Umum' }}</span>
                        </td>
                        <td>
                            <div class="sk-status-wrap">
                                <div class="sk-status-top">
                                    <span class="chip {{ $p->is_low ? 'chip-low' : 'chip-active' }}">
                                        {{ $p->is_low ? 'Kritis' : 'Aman' }}
                                    </span>
                                    <strong class="sk-qty-label">{{ $p->stock }} unit tersedia</strong>
                                </div>
                                <div class="sk-meter">
                                    <span class="sk-meter-fill {{ $p->is_low ? 'is-low' : 'is-safe' }}" style="width: {{ $barPct }}%"></span>
                                </div>
                            </div>
                        </td>
                        <td>
                            <form method="POST" action="{{ route('seller.stock.update', $p) }}" class="sk-update-form">
                                @csrf
                                @method('PATCH')
                                <div class="sk-quick-group">
                                    <button type="button" class="sk-step-btn" data-stock-delta="-1" title="Kurangi 1">-1</button>
                                    <input type="number" name="stock" min="0" value="{{ $p->stock }}" class="sk-stock-input" aria-label="Stok {{ $p->product_name }}">
                                    <button type="button" class="sk-step-btn" data-stock-delta="1" title="Tambah 1">+1</button>
                                    <button type="button" class="sk-step-btn is-plus" data-stock-delta="5" title="Tambah 5">+5</button>
                                    <button type="button" class="sk-step-btn is-plus" data-stock-delta="10" title="Tambah 10">+10</button>
                                </div>
                                <button class="btn btn-sm btn-primary sk-save-btn" type="submit">Simpan</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="empty">Tidak ada produk yang cocok dengan filter pencarian.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('seller.partials.pager', ['paginator' => $products])
</section>
@endsection