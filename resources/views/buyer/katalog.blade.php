@extends('layouts.layouts_buyer.buyer')

@section('title', 'Katalog')

@section('content')
<div class="bz-wrap ag-kat-wrap">

    {{-- ============ BANNER SLIDER VERTIKAL KATALOG (5 SLIDE) ============ --}}
    <div class="ag-kat-slider" id="kat-slider" data-active-theme="kat-theme-1">
        <div class="ag-kat-slides">

            {{-- SLIDE 1: UTAMA --}}
            <div class="ag-kat-slide is-active" data-theme="kat-theme-1">
                <div class="ag-kat-banner-left">
                    <nav class="ag-kat-crumb" aria-label="Breadcrumb">
                        <a href="{{ route('buyer.beranda') }}">Beranda</a>
                        <span>/</span>
                        <span>Katalog Produk</span>
                    </nav>
                    <h1 class="ag-v-stagger">Katalog Produk Kebun</h1>
                    <p class="ag-v-stagger">Temukan pupuk, alat panen, sprayer, dan perlengkapan keselamatan kerja dari penjual terverifikasi.</p>
                </div>
                <div class="ag-kat-count-box ag-v-stagger">
                    <strong>{{ $produk->count() }}</strong>
                    <span>Produk Tersedia</span>
                </div>
            </div>

            {{-- SLIDE 2: PUPUK & NUTRISI --}}
            <div class="ag-kat-slide" data-theme="kat-theme-2">
                <div class="ag-kat-banner-left">
                    <span class="ag-kat-pill-tag ag-v-stagger">Kategori Unggulan</span>
                    <h1 class="ag-v-stagger">Pupuk &amp; Nutrisi Kelapa Sawit</h1>
                    <p class="ag-v-stagger">Pilihan lengkap NPK, Urea, KCl, dan Dolomit kemasan sak dengan stok terpantau langsung.</p>
                </div>
                <div class="ag-kat-cta-side ag-v-stagger">
                    <a href="{{ route('buyer.katalog', ['kategori' => ['Pupuk']] + ($contoh ? ['contoh' => 1] : [])) }}" class="ag-kat-slide-btn">
                        <span>Filter Pupuk</span>
                        <x-buyer.icon name="arrow" :size="15" />
                    </a>
                </div>
            </div>

            {{-- SLIDE 3: ALAT PANEN & SEMPROT --}}
            <div class="ag-kat-slide" data-theme="kat-theme-3">
                <div class="ag-kat-banner-left">
                    <span class="ag-kat-pill-tag ag-v-stagger">Peralatan Lapangan</span>
                    <h1 class="ag-v-stagger">Alat Panen &amp; Sprayer Tangguh</h1>
                    <p class="ag-v-stagger">Egrek tajam, dodos baja karbon, serta tangki semprot manual maupun elektrik siap pakai.</p>
                </div>
                <div class="ag-kat-cta-side ag-v-stagger">
                    <a href="{{ route('buyer.katalog', ['kategori' => ['Alat Panen', 'Alat Semprot']] + ($contoh ? ['contoh' => 1] : [])) }}" class="ag-kat-slide-btn">
                        <span>Lihat Peralatan</span>
                        <x-buyer.icon name="arrow" :size="15" />
                    </a>
                </div>
            </div>

            {{-- SLIDE 4: KESELAMATAN KERJA --}}
            <div class="ag-kat-slide" data-theme="kat-theme-4">
                <div class="ag-kat-banner-left">
                    <span class="ag-kat-pill-tag ag-v-stagger">Standar Keamanan Kebun</span>
                    <h1 class="ag-v-stagger">Perlengkapan Keselamatan Kerja</h1>
                    <p class="ag-v-stagger">Lindungi pekerja kebun dengan sepatu boot anti-slip, helm pelindung, dan sarung tangan tebal.</p>
                </div>
                <div class="ag-kat-cta-side ag-v-stagger">
                    <a href="{{ route('buyer.katalog', ['kategori' => ['Keselamatan Kerja']] + ($contoh ? ['contoh' => 1] : [])) }}" class="ag-kat-slide-btn">
                        <span>Lihat APD Kebun</span>
                        <x-buyer.icon name="arrow" :size="15" />
                    </a>
                </div>
            </div>

            {{-- SLIDE 5: MULTI-VENDOR & PENGIRIMAN --}}
            <div class="ag-kat-slide" data-theme="kat-theme-5">
                <div class="ag-kat-banner-left">
                    <span class="ag-kat-pill-tag ag-v-stagger">Belanja Praktis</span>
                    <h1 class="ag-v-stagger">Bandingkan Harga &amp; Kirim ke Kebun</h1>
                    <p class="ag-v-stagger">Cek penawaran dari berbagai mitra toko pertanian terverifikasi dan pantau pengiriman dari satu akun.</p>
                </div>
                <div class="ag-kat-count-box ag-v-stagger">
                    <strong>100%</strong>
                    <span>Vendor Terverifikasi</span>
                </div>
            </div>

        </div>

        {{-- Navigasi Vertikal di Sisi Kanan --}}
        <div class="ag-kat-vnav">
            <button type="button" id="kat-prev" class="ag-kat-varrow" aria-label="Slide sebelumnya">&#9650;</button>
            <div id="kat-dots" class="ag-kat-vdots"></div>
            <button type="button" id="kat-next" class="ag-kat-varrow" aria-label="Slide berikutnya">&#9660;</button>
        </div>

        {{-- Progress Bar Bawah --}}
        <div class="ag-progress-track">
            <div class="ag-progress-fill" id="kat-progress"></div>
        </div>
    </div>

    @if ($contoh)
        <div class="bz-sample">Mode contoh: produk di bawah hanya contoh tampilan. <a href="{{ route('buyer.katalog') }}">Matikan</a></div>
    @endif

    {{-- ============ TOOLBAR FILTER HORIZONTAL DI ATAS ============ --}}
    <form method="GET" action="{{ route('buyer.katalog') }}" class="ag-filter-bar" id="bz-filter">
        @if ($contoh)
            <input type="hidden" name="contoh" value="1">
        @endif

        {{-- Baris 1: Pencarian, Rentang Harga, Urutan & Tombol Aksi --}}
        <div class="ag-filter-top">
            <div class="ag-f-search">
                <x-buyer.icon name="search" :size="16" />
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama produk atau merek di katalog...">
            </div>

            <div class="ag-f-range">
                <div class="ag-f-range-head">
                    <span>Rentang Harga</span>
                    <b><span id="rg-min-l">Rp 0</span> – <span id="rg-max-l">Rp 1.000.000</span></b>
                </div>
                <div class="bz-range">
                    <div class="bz-range-track"></div>
                    <div class="bz-range-fill" id="rg-fill"></div>
                    <input type="range" name="min" id="rg-min" min="0" max="1000000" step="5000" value="{{ $min }}">
                    <input type="range" name="max" id="rg-max" min="0" max="1000000" step="5000" value="{{ $max }}">
                </div>
            </div>

            <div class="ag-f-sort">
                <label for="ag-urut">Urutkan:</label>
                <select id="ag-urut" name="urut" onchange="this.form.submit()">
                    <option value="terlaris" @selected($urut === 'terlaris')>Terlaris</option>
                    <option value="terbaru" @selected($urut === 'terbaru')>Terbaru</option>
                    <option value="harga_asc" @selected($urut === 'harga_asc')>Harga Terendah</option>
                    <option value="harga_desc" @selected($urut === 'harga_desc')>Harga Tertinggi</option>
                </select>
            </div>

            <div class="ag-f-btns">
                <button type="submit" class="ag-f-apply">
                    <x-buyer.icon name="filter" :size="15" />
                    <span>Terapkan</span>
                </button>
                <a href="{{ route('buyer.katalog', $contoh ? ['contoh' => 1] : []) }}" class="ag-f-reset">Reset</a>
            </div>
        </div>

        {{-- Baris 2: Pilihan Kategori Kapsul Multi-Pilih --}}
        <div class="ag-filter-cats">
            <span class="ag-fc-label">Kategori:</span>
            @foreach ($kategori as $nama => $ikon)
                <label class="ag-fc-chip">
                    <input type="checkbox" name="kategori[]" value="{{ $nama }}" @checked(in_array($nama, (array) request('kategori'), true))>
                    <span class="ag-fc-pill">
                        <x-buyer.icon :name="$ikon" :size="14" />
                        <span>{{ $nama }}</span>
                    </span>
                </label>
            @endforeach
        </div>
    </form>

    {{-- ============ GRID PRODUK 4 KOLOM PENUH ============ --}}
    <section class="ag-kat-products">
        <div class="ag-prod-grid" id="ag-kat-grid">
            @forelse ($produk as $p)
                <div class="ag-prod-item">
                    @include('buyer.partials.kartu-produk', ['p' => $p])
                </div>
            @empty
                @for ($i = 0; $i < 4; $i++)
                    <div class="ag-prod-item">
                        <div class="bz-pcard ghost"><div class="bz-pimg"></div><div class="bz-pbody"><span class="gl w80"></span><span class="gl w55"></span><span class="gl w40"></span></div></div>
                    </div>
                @endfor
            @endforelse
        </div>

        @if ($produk->isEmpty())
            <p class="bz-empty-note">Belum ada produk yang cocok dengan filter tersebut.
                <a href="{{ route('buyer.katalog', ['contoh' => 1]) }}">Lihat tampilan dengan data contoh</a></p>
        @endif
    </section>

</div>
@endsection