{{-- Kartu produk. Butuh $p (array): nama, toko, rating, ulasan, harga, satuan, ikon, label, stok, (opsional) id, vendor_id, kategori, gambar. --}}
@php
    $habis    = ($p['stok'] ?? 1) <= 0;
    $menipis  = ! $habis && ($p['stok'] ?? 99) <= 15;
    $namaToko = preg_replace('/^(Toko\s+)+/i', 'Toko ', trim($p['toko'] ?? 'Toko Mitra'));
    $hargaFmt = 'Rp ' . number_format($p['harga'], 0, ',', '.');
    $kategori = $p['kategori'] ?? 'Produk Kebun';

    $chatUrl  = ! empty($p['vendor_id'])
        ? route('buyer.chat', [
            'vendor' => $p['vendor_id'],
            'produk' => $p['nama'],
            'harga'  => $hargaFmt,
            'satuan' => $p['satuan'] ?? '',
            'stok'   => $p['stok'] ?? 0,
            'gambar' => $p['gambar'] ?? '',
        ])
        : route('buyer.chat', [
            'produk' => $p['nama'],
            'harga'  => $hargaFmt,
            'satuan' => $p['satuan'] ?? '',
            'stok'   => $p['stok'] ?? 0,
            'gambar' => $p['gambar'] ?? '',
        ]);
@endphp

<article class="ag-pcard {{ $habis ? 'is-habis' : '' }}">
    {{-- Area Gambar / Placeholder Bergradasi Hangat --}}
    <div class="ag-pcard-media">
        @if (! empty($p['label']))
            <span class="ag-pcard-badge {{ strtolower($p['label']) === 'terlaris' ? 'is-gold' : 'is-green' }}">
                {{ $p['label'] }}
            </span>
        @endif

        <span class="ag-pcard-cat">{{ $kategori }}</span>

        @if (! empty($p['gambar']))
            <img src="{{ $p['gambar'] }}" alt="{{ $p['nama'] }}" loading="lazy">
        @else
            <div class="ag-pcard-placeholder">
                <div class="ag-pcard-icon-ring">
                    <x-buyer.icon :name="$p['ikon'] ?? 'sack'" :size="38" />
                </div>
                <small>{{ $kategori }}</small>
            </div>
        @endif

        @if ($habis)
            <span class="ag-pcard-stock-tag is-out">Habis</span>
        @elseif ($menipis)
            <span class="ag-pcard-stock-tag is-low">Stok menipis ({{ $p['stok'] }})</span>
        @endif
    </div>

    {{-- Detail Produk --}}
    <div class="ag-pcard-body">
        <div class="ag-pcard-shop">
            <span class="ag-ci-shop">{{ $namaToko }}</span>
        </div>

        <h3 class="ag-pcard-title" title="{{ $p['nama'] }}">{{ $p['nama'] }}</h3>

        <div class="ag-pcard-rating">
            @if (($p['ulasan'] ?? 0) > 0)
                <button type="button"
                        class="ag-rate-pill"
                        onclick='bukaModalUlasan(@json($p["nama"]), @json($p["rating"]), @json($p["ulasan"]), @json($p["list_ulasan"] ?? []))'
                        title="Klik untuk baca ulasan pembeli">
                    <span class="ag-star">★</span>
                    <b>{{ number_format($p['rating'], 1, ',', '.') }}</b>
                    <span>({{ $p['ulasan'] }} ulasan)</span>
                </button>
            @else
                <span class="ag-rate-empty">★ Belum ada ulasan</span>
            @endif
        </div>

        <div class="ag-pcard-foot">
            <div class="ag-pcard-price">
                <strong>{{ $hargaFmt }}</strong>
                <small>/ {{ $p['satuan'] }}</small>
            </div>

            <div class="ag-pcard-actions">
                @if (! empty($p['id']))
                    {{-- Tombol Chat Penjual Otomatis Bawa Detail Produk --}}
                    <a href="{{ $chatUrl }}"
                       class="ag-pcard-chat-btn"
                       aria-label="Chat penjual tentang {{ $p['nama'] }}"
                       title="Tanya penjual tentang {{ $p['nama'] }}">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                        </svg>
                    </a>

                    {{-- Tombol Tambah ke Keranjang --}}
                    <form method="POST" action="{{ route('buyer.keranjang.tambah', $p['id']) }}" style="margin:0;">
                        @csrf
                        <button type="submit" class="ag-pcard-cart-btn" aria-label="Tambah ke keranjang" @disabled($habis)>
                            <x-buyer.icon name="cart" :size="17" />
                        </button>
                    </form>
                @else
                    {{-- Mode Pratinjau Contoh --}}
                    <button type="button" class="ag-pcard-chat-btn" aria-label="Chat penjual"
                            data-soon="Mode pratinjau contoh. Buka katalog asli untuk menghubungi penjual.">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                        </svg>
                    </button>
                    <button type="button" class="ag-pcard-cart-btn" aria-label="Tambah ke keranjang"
                            data-soon="Mode pratinjau contoh. Buka katalog asli untuk membeli." @disabled($habis)>
                        <x-buyer.icon name="cart" :size="17" />
                    </button>
                @endif
            </div>
        </div>
    </div>
</article>