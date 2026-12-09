@extends('seller.layout')

@section('title', 'Produk Saya')

@section('content')
<div class="sp-banner">
    <div class="sp-banner-text">
        <span class="sp-kicker">Katalog Toko</span>
        <h1>Produk Saya</h1>
        <p>Kelola harga, stok, berat pengiriman, dan status tampil produk toko Anda.</p>
    </div>
    <div class="sp-banner-actions">
        <div class="sp-mini-stat">
            <span>Total Katalog</span>
            <strong>{{ $products->total() }} Produk</strong>
        </div>
        <a href="{{ route('seller.products.create') }}" class="btn btn-light sp-add-btn">
            <x-seller.icon name="plus" :size="18" /> Tambah Produk
        </a>
    </div>
</div>

<form method="GET" class="sp-filter-bar">
    <div class="sp-search-wrap">
        <x-seller.icon name="search" :size="17" />
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama produk di katalog...">
    </div>
    <select name="category" class="sp-select">
        <option value="">Semua kategori</option>
        @foreach ($categories as $c)
            <option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->category_name }}</option>
        @endforeach
    </select>
    <button class="btn btn-primary sp-filter-btn" type="submit">Filter</button>
    @if (request()->filled('q') || request()->filled('category'))
        <a href="{{ route('seller.products.index') }}" class="btn btn-outline">Reset</a>
    @endif
</form>

<section class="panel table-panel sp-table-card">
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>Foto</th>
                    <th>Produk</th>
                    <th>Harga</th>
                    <th>Stok</th>
                    <th>Berat</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($products as $p)
                    <tr>
                        <td>
                            @if ($p->image_url)
                                <img class="thumb sp-thumb" src="{{ $p->image_url }}" alt="{{ $p->product_name }}">
                            @else
                                <span class="thumb sp-thumb-empty">Foto</span>
                            @endif
                        </td>
                        <td>
                            <strong class="sp-prod-name">{{ $p->product_name }}</strong>
                            <span class="sp-cat-badge">{{ $p->category?->category_name ?? 'Umum' }}</span>
                        </td>
                        <td class="sp-price-cell">Rp {{ number_format($p->price, 0, ',', '.') }}</td>
                        <td>
                            <span class="sp-stock-num">{{ $p->stock }}</span>
                            @if ($p->is_low)<span class="chip chip-low">Kritis</span>@endif
                        </td>
                        <td>{{ number_format($p->weight_gram, 0, ',', '.') }} g</td>
                        <td>
                            <span class="chip {{ $p->is_active ? 'chip-active' : 'chip-inactive' }}">
                                {{ $p->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td>
                            <div class="actions">
                                <a href="{{ route('seller.products.edit', $p) }}" class="btn btn-sm sp-btn-edit">
                                    <x-seller.icon name="edit" :size="15" /> Edit
                                </a>

                                <form method="POST" action="{{ route('seller.products.toggle', $p) }}">
                                    @csrf @method('PATCH')
                                    <button class="btn btn-sm sp-btn-toggle" type="submit">
                                        {{ $p->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>

                                <form method="POST" action="{{ route('seller.products.destroy', $p) }}"
                                      onsubmit="return confirm('Hapus produk ini?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-danger" type="submit" title="Hapus produk">
                                        <x-seller.icon name="trash" :size="15" />
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="empty">
                            Belum ada produk. Klik tombol <strong>+ Tambah Produk</strong> untuk mulai berjualan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('seller.partials.pager', ['paginator' => $products])
</section>
@endsection