{{-- Kartu produk. Butuh $p (array): nama, toko, rating, ulasan, harga, satuan, ikon, label, stok.
     Saat data asli dari penjual sudah ada, cukup petakan field-nya ke array ini. --}}
@php
    $habis = ($p['stok'] ?? 1) <= 0;
    $menipis = ! $habis && ($p['stok'] ?? 99) <= 15;
@endphp
<article class="bz-pcard">
    <div class="bz-pimg">
        @if (! empty($p['label']))
            <span class="bz-badge {{ strtolower($p['label']) }}">{{ $p['label'] }}</span>
        @endif

        @if (! empty($p['gambar']))
            <img src="{{ $p['gambar'] }}" alt="{{ $p['nama'] }}" style="width:100%; height:100%; object-fit:cover;">
        @else
            <x-buyer.icon :name="$p['ikon']" :size="62" />
        @endif

        @if ($habis)
            <span class="bz-stock out">Habis</span>
        @elseif ($menipis)
            <span class="bz-stock low">Stok menipis</span>
        @endif
    </div>
    <div class="bz-pbody">
        <h3>{{ $p['nama'] }}</h3>
        <div class="bz-toko">
            <span><x-buyer.icon name="store" :size="13" /> {{ $p['toko'] }}</span>
            <span class="bz-rate"><x-buyer.icon name="star" :size="12" /> {{ number_format($p['rating'], 1, ',', '.') }} <em>({{ $p['ulasan'] }})</em></span>
        </div>
        <div class="bz-pfoot">
            <div class="bz-price"><b>Rp {{ number_format($p['harga'], 0, ',', '.') }}</b><small>/ {{ $p['satuan'] }}</small></div>
            @if (! empty($p['id']))
                <form method="POST" action="{{ route('buyer.keranjang.tambah', $p['id']) }}" style="margin:0;">
                    @csrf
                    <button type="submit" class="bz-cartbtn" aria-label="Tambah ke keranjang" @disabled($habis)>
                        <x-buyer.icon name="cart" :size="18" />
                    </button>
                </form>
            @else
                <button type="button" class="bz-cartbtn" aria-label="Tambah ke keranjang"
                        data-soon="Mode pratinjau contoh. Buka katalog asli untuk membeli." @disabled($habis)>
                    <x-buyer.icon name="cart" :size="18" />
                </button>
            @endif
        </div>
    </div>
</article>
