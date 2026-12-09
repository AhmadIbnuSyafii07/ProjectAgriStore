@extends('layouts.layouts_buyer.buyer')

@section('title', $product->product_name)

@section('content')
@php
    $habis    = $product->stock <= 0;
    $menipis  = ! $habis && $product->stock <= 15;
    $hargaNum = (float) $product->price;
    $hargaFmt = 'Rp ' . number_format($hargaNum, 0, ',', '.');
    $satuan   = $product->unit ?? 'Pcs';
    $namaKat  = $product->category->category_name ?? 'Produk Kebun';

    // Deteksi otomatis nama kolom gambar di database / model
    $rawImg = $product->image_url
        ?? $product->image_path
        ?? $product->image
        ?? $product->gambar
        ?? $product->photo
        ?? $product->foto
        ?? '';

    $gambarUrl = '';
    if (! empty($rawImg)) {
        if (\Illuminate\Support\Str::startsWith($rawImg, ['http://', 'https://', 'data:'])) {
            $gambarUrl = $rawImg;
        } elseif (\Illuminate\Support\Str::startsWith($rawImg, ['storage/', '/storage/'])) {
            $gambarUrl = asset(ltrim($rawImg, '/'));
        } elseif (file_exists(public_path($rawImg))) {
            $gambarUrl = asset(ltrim($rawImg, '/'));
        } else {
            $gambarUrl = asset('storage/' . ltrim($rawImg, '/'));
        }
    }

    $chatUrl = route('buyer.chat', [
        'vendor' => $product->vendor_id,
        'produk' => $product->product_name,
        'harga'  => $hargaFmt,
        'satuan' => $satuan,
        'stok'   => $product->stock,
        'gambar' => $gambarUrl,
    ]);
@endphp

<div class="ag-det-wrap">
    {{-- Breadcrumb --}}
    <div class="ag-det-crumb">
        <a href="{{ route('buyer.beranda') }}">Beranda</a>
        <span>›</span>
        <a href="{{ route('buyer.katalog') }}">Katalog</a>
        <span>›</span>
        <span>{{ $product->product_name }}</span>
    </div>

    @if (session('success'))
        <div class="ag-det-alert success">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="ag-det-alert error">{{ session('error') }}</div>
    @endif

    {{-- KARTU DETAIL PRODUK UTAMA --}}
    <div class="ag-det-card">
        {{-- Kolom Kiri: Foto Produk --}}
        <div class="ag-det-gallery">
            <span class="ag-det-badge-kat">{{ $namaKat }}</span>

            @if ($habis)
                <span class="ag-det-badge-stok out">Stok Habis</span>
            @elseif ($menipis)
                <span class="ag-det-badge-stok low">Sisa {{ $product->stock }} {{ $satuan }}</span>
            @else
                <span class="ag-det-badge-stok ok">Tersedia · {{ $product->stock }} {{ $satuan }}</span>
            @endif

            @if ($gambarUrl)
                <img id="detailProductImg" src="{{ $gambarUrl }}" alt="{{ $product->product_name }}">
                <div id="fallbackIconBox" class="ag-det-fallback-icon is-hidden">
                    <x-buyer.icon :name="$kategori[$namaKat] ?? 'sack'" :size="72" />
                    <p>{{ $namaKat }}</p>
                </div>
            @else
                <div class="ag-det-fallback-icon">
                    <x-buyer.icon :name="$kategori[$namaKat] ?? 'sack'" :size="72" />
                    <p>{{ $namaKat }}</p>
                </div>
            @endif
        </div>

        {{-- Kolom Kanan: Info & Tombol Transaksi --}}
        <div class="ag-det-info-col">
            <div>
                <div class="ag-det-shop">
                    <span>✓ {{ $namaToko }}</span>
                </div>

                <h1 class="ag-det-title">{{ $product->product_name }}</h1>

                <div class="ag-det-meta">
                    <span class="ag-det-rate-chip">
                        ★ {{ $ulasanList->count() > 0 ? number_format($ratingRata, 1, ',', '.') : 'Baru' }}
                        ({{ $ulasanList->count() }} ulasan)
                    </span>
                    <span>•</span>
                    <span>
                        Stok:
                        <strong class="ag-det-stok-txt {{ $habis ? 'is-out' : 'is-ok' }}">
                            {{ $habis ? 'Habis' : $product->stock . ' ' . $satuan }}
                        </strong>
                    </span>
                    @if (! empty($product->weight_kg))
                        <span>•</span>
                        <span>Berat: <strong>{{ $product->weight_kg }} kg</strong></span>
                    @endif
                </div>

                {{-- Kotak Harga Hijau-Emas Menonjol --}}
                <div class="ag-det-price-box">
                    <div>
                        <small>Harga Satuan Resmi</small>
                        <strong>{{ $hargaFmt }}</strong>
                        <span class="unit">/ {{ $satuan }}</span>
                    </div>
                    <div class="ag-det-sub-live">
                        <span>Estimasi Subtotal</span>
                        <b id="liveSubtotal">{{ $hargaFmt }}</b>
                    </div>
                </div>

                {{-- Deskripsi --}}
                <div class="ag-det-desc">
                    <h3>Deskripsi & Spesifikasi</h3>
                    <p>{{ $product->description ?: 'Produk perlengkapan dan kebutuhan perkebunan kelapa sawit berkualitas tinggi dari ' . $namaToko . '.' }}</p>
                </div>
            </div>

            {{-- Stepper Jumlah + Tombol Beli --}}
            <div>
                <div class="ag-det-qty-row">
                    <span class="ag-det-qty-label">Jumlah Pembelian:</span>
                    <div class="ag-qty-stepper">
                        <button type="button" id="btnQtyMinus" @disabled($habis)>−</button>
                        <input type="number"
                               id="detailQty"
                               value="1"
                               min="1"
                               max="{{ max(1, (int) $product->stock) }}"
                               data-harga="{{ (int) $hargaNum }}"
                               data-max="{{ max(1, (int) $product->stock) }}"
                               @disabled($habis)>
                        <button type="button" id="btnQtyPlus" @disabled($habis)>+</button>
                    </div>
                </div>

                <div class="ag-det-actions">
                    {{-- Tombol Beli Langsung --}}
                    <form method="POST" action="{{ route('buyer.beli.langsung', $product->id) }}">
                        @csrf
                        <input type="hidden" name="qty" id="qtyLangsung" value="1">
                        <button type="submit" class="ag-btn-buy" @disabled($habis)>
                            {{ $habis ? 'Stok Habis' : '⚡ Beli Langsung' }}
                        </button>
                    </form>

                    {{-- Tombol Tambah ke Keranjang --}}
                    <form method="POST" action="{{ route('buyer.keranjang.tambah', $product->id) }}">
                        @csrf
                        <input type="hidden" name="qty" id="qtyKeranjang" value="1">
                        <button type="submit" class="ag-btn-cart" @disabled($habis)>
                            + Keranjang
                        </button>
                    </form>

                    {{-- Tombol Chat Toko --}}
                    <a href="{{ $chatUrl }}" class="ag-btn-chat" title="Tanya penjual tentang produk ini">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                        </svg>
                        <span>Chat</span>
                    </a>
                </div>

                <div class="ag-det-trust">
                    <div>🛡️ Vendor Terverifikasi</div>
                    <div>📦 Siap Kirim ke Kebun</div>
                    <div>💳 Transfer / QRIS / COD</div>
                </div>
            </div>
        </div>
    </div>

    {{-- ULASAN PEMBELI --}}
    <div class="ag-det-reviews">
        <div class="ag-det-reviews-head">
            <h2>Ulasan Pembeli ({{ $ulasanList->count() }})</h2>
            @if ($ulasanList->count() > 0)
                <span class="ag-det-rate-chip">★ {{ number_format($ratingRata, 1, ',', '.') }} / 5,0</span>
            @endif
        </div>

        @forelse ($ulasanList as $rev)
            <div class="ag-det-rev-item">
                <div class="ag-det-rev-top">
                    <strong>{{ $rev->user->name ?? 'Pembeli' }}</strong>
                    <span>★ {{ $rev->rating }}/5</span>
                </div>
                <p>{{ $rev->komentar ?: 'Pembeli memberikan rating tanpa komentar.' }}</p>
            </div>
        @empty
            <p class="ag-det-rev-empty">Belum ada ulasan untuk produk ini.</p>
        @endforelse
    </div>
</div>
@endsection