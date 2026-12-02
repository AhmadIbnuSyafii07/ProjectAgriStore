@extends('layouts.layouts_buyer.buyer')

@section('title', 'Beranda')

@section('content')
<div class="bz-wrap">

    {{-- ============ HERO ============ --}}
    <section class="bz-hero">
        <div class="bz-hero-in">
            <span class="bz-eyebrow">Pupuk &amp; peralatan kebun sawit</span>
            <h1>Kebun sawit subur, belanja jadi mudah</h1>
            <p>Pupuk dan peralatan dari banyak penjual, stok dan harga jelas, langsung dipesan dari ponsel.</p>
            <div class="bz-hero-btns">
                <a href="{{ route('buyer.katalog') }}" class="bz-btn gold">Mulai Belanja <x-buyer.icon name="arrow" :size="16" /></a>
                <a href="#kategori" class="bz-btn ghost-light">Lihat Kategori</a>
            </div>
        </div>

        <svg class="bz-art" viewBox="0 0 440 400" aria-hidden="true">
            @foreach ([[0, 0, 1, .22], [-70, 60, .72, .14]] as [$dx, $dy, $s, $o])
                <g transform="translate({{ $dx }} {{ $dy }}) scale({{ $s }})">
                    <path d="M40 380 L400 40" stroke="rgba(255,255,255,.3)" stroke-width="3" stroke-linecap="round" fill="none"/>
                    @for ($i = 1; $i <= 10; $i++)
                        @php $cx = 40 + 36 * $i; $cy = 380 - 34 * $i; @endphp
                        <ellipse cx="{{ $cx }}" cy="{{ $cy }}" rx="40" ry="7" fill="rgba(243,197,102,{{ $o }})" transform="rotate(-8 {{ $cx }} {{ $cy }})"/>
                        <ellipse cx="{{ $cx }}" cy="{{ $cy }}" rx="40" ry="7" fill="rgba(243,197,102,{{ $o }})" transform="rotate(-82 {{ $cx }} {{ $cy }})"/>
                    @endfor
                </g>
            @endforeach
        </svg>

        <div class="bz-hero-chips">
            <div class="bz-chip"><x-buyer.icon name="shield" :size="18" /><span><b>Vendor terverifikasi</b><br>Disetujui admin sebelum berjualan</span></div>
            <div class="bz-chip"><x-buyer.icon name="check" :size="18" /><span><b>Harga &amp; stok jelas</b><br>Langsung dari penjual</span></div>
            @if ($umum['kalkulator'])
                <div class="bz-chip"><x-buyer.icon name="calc" :size="18" /><span><b>Kalkulator pupuk</b><br>Hitung sak untuk lahan Anda</span></div>
            @endif
        </div>
    </section>

    @if ($contoh)
        <div class="bz-sample">Mode contoh: produk di bawah hanya contoh tampilan. <a href="{{ route('buyer.beranda') }}">Matikan</a></div>
    @endif

    {{-- ============ KATEGORI ============ --}}
    <section id="kategori" class="bz-sec">
        <h2 class="bz-title"><span>Kategori Pilihan</span></h2>
        <div class="bz-cats">
            @foreach ($kategori as $nama => $ikon)
                <a class="bz-cat" href="{{ route('buyer.katalog', ['kategori' => [$nama]] + ($contoh ? ['contoh' => 1] : [])) }}">
                    <span class="bz-cat-ic"><x-buyer.icon :name="$ikon" :size="34" /></span>
                    <b>{{ $nama }}</b>
                    <small>Lihat produk <x-buyer.icon name="arrow" :size="13" /></small>
                </a>
            @endforeach
        </div>
    </section>

    {{-- ============ TERLARIS ============ --}}
    <section class="bz-sec">
        <div class="bz-sec-head">
            <h2>Produk Terlaris</h2>
            <a href="{{ route('buyer.katalog', $contoh ? ['contoh' => 1] : []) }}">Lihat semua <x-buyer.icon name="arrow" :size="14" /></a>
        </div>
        <div class="bz-grid">
            @forelse ($terlaris as $p)
                @include('buyer.partials.kartu-produk', ['p' => $p])
            @empty
                @for ($i = 0; $i < 4; $i++)
                    <div class="bz-pcard ghost"><div class="bz-pimg"></div><div class="bz-pbody"><span class="gl w80"></span><span class="gl w55"></span><span class="gl w40"></span></div></div>
                @endfor
            @endforelse
        </div>
        @if ($terlaris->isEmpty())
            <p class="bz-empty-note">Produk akan muncul otomatis saat penjual menambahkannya.
                <a href="{{ route('buyer.beranda', ['contoh' => 1]) }}">Lihat tampilan dengan data contoh</a></p>
        @endif
    </section>

    {{-- ============ BARU ============ --}}
    <section class="bz-sec">
        <div class="bz-sec-head">
            <h2>Produk Baru</h2>
        </div>
        <div class="bz-grid">
            @forelse ($baru as $p)
                @include('buyer.partials.kartu-produk', ['p' => $p])
            @empty
                @for ($i = 0; $i < 4; $i++)
                    <div class="bz-pcard ghost"><div class="bz-pimg"></div><div class="bz-pbody"><span class="gl w80"></span><span class="gl w55"></span><span class="gl w40"></span></div></div>
                @endfor
            @endforelse
        </div>
    </section>

    {{-- ============ 3 LANGKAH ============ --}}
    <section id="langkah" class="bz-sec">
        <h2 class="bz-title"><span>Belanja dalam 3 Langkah</span></h2>
        <div class="bz-steps">
            <div class="bz-step"><i>1</i><span class="ic"><x-buyer.icon name="box" :size="28" /></span><b>Pilih produk</b><p>Cari pupuk atau peralatan, bandingkan harga dari beberapa toko.</p></div>
            <div class="bz-step"><i>2</i><span class="ic"><x-buyer.icon name="cart" :size="28" /></span><b>Masukkan keranjang</b><p>Atur jumlah, lalu lanjut ke pembayaran kapan saja.</p></div>
            <div class="bz-step"><i>3</i><span class="ic"><x-buyer.icon name="truck" :size="28" /></span><b>Bayar &amp; dikirim</b><p>Pilih metode bayar, lalu pantau status pesanan sampai tiba.</p></div>
        </div>
    </section>

    {{-- ============ BANNER KALKULATOR ============ --}}
    @if ($umum['kalkulator'])
        <section class="bz-promo">
            <div>
                <span class="bz-eyebrow dark">Fitur unggulan</span>
                <h2>Berapa sak pupuk yang kebun Anda butuhkan?</h2>
                <p>Masukkan luas lahan dan jumlah pohon, kami hitung perkiraannya.</p>
                <a href="{{ route('buyer.kalkulator') }}" class="bz-btn dark">Coba Kalkulator <x-buyer.icon name="arrow" :size="16" /></a>
            </div>
            <div class="bz-seal"><b>Gratis</b><span>tanpa daftar</span></div>
        </section>
    @endif

    {{-- ============ AJAKAN PENJUAL ============ --}}
       {{-- ============ AJAKAN PENJUAL ============ --}}
    <section class="bz-seller">
        <div>
            <h3>Punya toko pertanian?</h3>
            <p>Jual pupuk dan peralatan Anda ke ribuan pemilik kebun. Pendaftaran diverifikasi admin.</p>
        </div>

        <div class="bz-seller-actions">
            @guest
                <a href="{{ Route::has('penjual.register') ? route('penjual.register') : route('seller.register') }}"
                   class="bz-btn dark">Daftar Jadi Penjual</a>
            @endguest

           @auth
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit">Keluar</button>
    </form>
@else
    <a href="{{ route('login') }}">Masuk</a>
@endauth
        </div>
    </section>

    <style>
        .bz-seller-actions { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
        .bz-seller .btn-logout {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 12px 22px;
            font-family: inherit; font-size: 14px; font-weight: 600; line-height: 1;
            color: #5a3319; background: transparent;
            border: 1.5px solid #5a3319; border-radius: 999px;
            cursor: pointer;
            transition: background .15s, color .15s, border-color .15s;
        }
        .bz-seller .btn-logout:hover { background: #b3261e; border-color: #b3261e; color: #fff; }
        .bz-seller .btn-logout:focus-visible { outline: 3px solid rgba(212,160,60,.5); outline-offset: 2px; }
    </style>
@endsection
