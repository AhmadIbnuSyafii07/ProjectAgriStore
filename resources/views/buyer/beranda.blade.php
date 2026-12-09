@extends('layouts.layouts_buyer.buyer')

@section('title', 'Beranda')

@section('content')
<div class="bz-wrap">

    {{-- ============ HERO SLIDER INTERAKTIF ============ --}}
    <section class="bz-hero ag-hero-slider" id="hero-slider" data-active-theme="theme-1">

        {{-- SLIDE 1: UTAMA --}}
        <div class="ag-slide is-active" data-theme="theme-1">
            <div class="bz-hero-in">
                <span class="bz-eyebrow ag-stagger">Pupuk &amp; peralatan kebun sawit</span>
                <h1 class="ag-stagger">Kebun sawit subur, belanja jadi mudah</h1>
                <p class="ag-stagger">Pupuk dan peralatan dari banyak penjual, stok dan harga jelas, langsung dipesan dari ponsel.</p>
                <div class="bz-hero-btns ag-stagger">
                    <a href="{{ route('buyer.katalog') }}" class="bz-btn gold">Mulai Belanja <x-buyer.icon name="arrow" :size="16" /></a>
                    <a href="#kategori" class="bz-btn ghost-light">Lihat Kategori</a>
                </div>
            </div>

            <svg class="bz-art ag-parallax-bg" viewBox="0 0 440 400" aria-hidden="true">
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

            <div class="bz-hero-chips ag-parallax-fg ag-stagger">
                <div class="bz-chip"><x-buyer.icon name="shield" :size="18" /><span><b>Vendor terverifikasi</b><br>Disetujui admin sebelum berjualan</span></div>
                <div class="bz-chip"><x-buyer.icon name="check" :size="18" /><span><b>Harga &amp; stok jelas</b><br>Langsung dari penjual</span></div>
                @if ($umum['kalkulator'])
                    <div class="bz-chip"><x-buyer.icon name="calc" :size="18" /><span><b>Kalkulator pupuk</b><br>Hitung sak untuk lahan Anda</span></div>
                @endif
            </div>
        </div>

        {{-- SLIDE 2: KALKULATOR PUPUK --}}
        @if ($umum['kalkulator'])
            <div class="ag-slide" data-theme="theme-2">
                <div class="bz-hero-in">
                    <span class="bz-eyebrow ag-stagger" style="color: #f3c566;">Fitur unggulan agristore</span>
                    <h1 class="ag-stagger">Hitung kebutuhan pupuk kebun dengan tepat</h1>
                    <p class="ag-stagger">Masukkan luas lahan atau jumlah pokok sawit untuk mendapatkan perkiraan dosis NPK, Urea, SP-36, dan KCl.</p>
                    <div class="bz-hero-btns ag-stagger">
                        <a href="{{ route('buyer.kalkulator') }}" class="bz-btn gold">Coba Kalkulator Pupuk <x-buyer.icon name="arrow" :size="16" /></a>
                        <a href="{{ route('buyer.katalog', ['kategori' => ['Pupuk']]) }}" class="bz-btn ghost-light">Lihat Produk Pupuk</a>
                    </div>
                </div>

                <svg class="bz-art ag-parallax-bg" viewBox="0 0 440 400" aria-hidden="true">
                    <circle cx="305" cy="200" r="185" fill="none" stroke="rgba(243,197,102,.18)" stroke-width="1.8" stroke-dasharray="8 8"/>
                    <circle cx="305" cy="200" r="130" fill="rgba(243,197,102,.06)" stroke="rgba(255,255,255,.16)" stroke-width="1.5"/>
                    <circle cx="305" cy="200" r="75" fill="rgba(243,197,102,.08)"/>
                </svg>

                <div class="bz-hero-chips ag-parallax-fg ag-stagger">
                    <div class="ag-glass-card">
                        <div class="ag-card-head">
                            <span>Simulasi Lahan</span>
                            <span class="ag-badge-gold">2 Ha · 272 Pokok</span>
                        </div>
                        <div class="ag-calc-grid">
                            <div class="ag-calc-box">
                                <small>NPK 13-6-27</small>
                                <strong>14 Sak</strong>
                            </div>
                            <div class="ag-calc-box">
                                <small>Urea (46% N)</small>
                                <strong>9 Sak</strong>
                            </div>
                        </div>
                        <div class="ag-card-foot">
                            <x-buyer.icon name="check" :size="14" /> Sudah termasuk cadangan 2,5%
                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- SLIDE 3: KEMITRAAN PENJUAL --}}
        <div class="ag-slide" data-theme="theme-3">
            <div class="bz-hero-in">
                <span class="bz-eyebrow ag-stagger" style="color: #f3c566;">Kemitraan toko pertanian</span>
                <h1 class="ag-stagger">Jangkau ribuan pemilik kebun sawit</h1>
                <p class="ag-stagger">Daftarkan toko pertanian Anda, kelola stok secara langsung, dan pantau semua pesanan dari satu dasbor.</p>
                <div class="bz-hero-btns ag-stagger">
                    <a href="{{ route('penjual.register') }}" class="bz-btn gold">Daftar Jadi Penjual <x-buyer.icon name="arrow" :size="16" /></a>
                    <a href="#langkah" class="bz-btn ghost-light">Cara Kerja</a>
                </div>
            </div>

            <svg class="bz-art ag-parallax-bg" viewBox="0 0 440 400" aria-hidden="true">
                <rect x="215" y="45" width="175" height="175" rx="28" fill="rgba(243,197,102,.09)" transform="rotate(14 300 130)"/>
                <rect x="165" y="145" width="155" height="155" rx="24" fill="none" stroke="rgba(255,255,255,.18)" stroke-width="1.8" transform="rotate(-10 240 220)"/>
            </svg>

            <div class="bz-hero-chips ag-parallax-fg ag-stagger">
                <div class="ag-glass-card">
                    <div class="ag-card-head">
                        <span>Keuntungan Mitra</span>
                        <span class="ag-badge-gold">Terverifikasi</span>
                    </div>
                    <div class="ag-partner-list">
                        <div class="ag-partner-item">
                            <span class="ag-icon-box">0%</span>
                            <div><b>Gratis Pendaftaran</b><small>Verifikasi cepat oleh admin</small></div>
                        </div>
                        <div class="ag-partner-item">
                            <span class="ag-icon-box"><x-buyer.icon name="box" :size="15" /></span>
                            <div><b>Kelola Stok &amp; Chat</b><small>Terhubung langsung ke pembeli</small></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- KONTROL NAVIGASI --}}
        <div class="ag-slider-nav">
            <button type="button" id="hero-prev" class="ag-nav-arrow" aria-label="Slide sebelumnya">&#10094;</button>
            <div id="hero-dots" class="ag-nav-dots"></div>
            <button type="button" id="hero-next" class="ag-nav-arrow" aria-label="Slide berikutnya">&#10095;</button>
        </div>

        <div class="ag-progress-track">
            <div class="ag-progress-fill" id="hero-progress"></div>
        </div>
    </section>

    @if ($contoh)
        <div class="bz-sample">Mode contoh: produk di bawah hanya contoh tampilan. <a href="{{ route('buyer.beranda') }}">Matikan</a></div>
    @endif

    {{-- ============ KATEGORI PILIHAN ============ --}}
    <section id="kategori" class="bz-sec ag-cat-section">
        <div class="ag-cat-header">
            <span class="ag-cat-kicker">Eksplorasi Kebutuhan Kebun</span>
            <h2 class="bz-title"><span>Kategori Pilihan</span></h2>
        </div>

        @php
            $catThemes = [
                'Pupuk'             => ['accent' => '#1e6b3b', 'bg' => 'linear-gradient(135deg, #164e2c 0%, #278048 100%)', 'soft' => 'rgba(30, 107, 59, 0.12)', 'desc' => 'NPK, Urea, KCl & Organik'],
                'Alat Panen'        => ['accent' => '#b87414', 'bg' => 'linear-gradient(135deg, #9a5d0c 0%, #d99426 100%)', 'soft' => 'rgba(217, 148, 38, 0.15)', 'desc' => 'Egrek, Dodos & Galah'],
                'Alat Semprot'      => ['accent' => '#1b5e7a', 'bg' => 'linear-gradient(135deg, #134459 0%, #237699 100%)', 'soft' => 'rgba(27, 94, 122, 0.14)', 'desc' => 'Sprayer, Tangki & Nozzle'],
                'Keselamatan Kerja' => ['accent' => '#a83c1e', 'bg' => 'linear-gradient(135deg, #852b12 0%, #c94e2a 100%)', 'soft' => 'rgba(168, 60, 30, 0.13)', 'desc' => 'Helm, Sepatu Boot & Sarung'],
                'Lainnya'           => ['accent' => '#4e2f18', 'bg' => 'linear-gradient(135deg, #361f0e 0%, #694122 100%)', 'soft' => 'rgba(78, 47, 24, 0.13)', 'desc' => 'Perlengkapan Kebun Lain'],
            ];
        @endphp

        <div class="ag-cat-grid" id="ag-cat-grid">
            @foreach ($kategori as $nama => $ikon)
                @php $t = $catThemes[$nama] ?? $catThemes['Lainnya']; @endphp
                <a class="ag-cat-card"
                   href="{{ route('buyer.katalog', ['kategori' => [$nama]] + ($contoh ? ['contoh' => 1] : [])) }}"
                   style="--cat-accent: {{ $t['accent'] }}; --cat-grad: {{ $t['bg'] }}; --cat-soft: {{ $t['soft'] }};">
                    <span class="ag-cat-glow" aria-hidden="true"></span>
                    <div class="ag-cat-icon-wrap">
                        <x-buyer.icon :name="$ikon" :size="30" />
                    </div>
                    <b class="ag-cat-name">{{ $nama }}</b>
                    <span class="ag-cat-sub">{{ $t['desc'] }}</span>
                    <small class="ag-cat-cta">
                        <span>Lihat produk</span>
                        <x-buyer.icon name="arrow" :size="13" />
                    </small>
                </a>
            @endforeach
        </div>
    </section>

    {{-- ============ TERLARIS ============ --}}
    <section class="bz-sec ag-prod-sec">
        <div class="ag-sec-top">
            <div>
                <span class="ag-sec-tag">Pilihan Favorit Petani</span>
                <h2 class="ag-sec-heading">Produk Terlaris</h2>
            </div>
            <div class="ag-sec-controls">
                <div class="ag-carousel-btns" id="terlaris-nav">
                    <button type="button" class="ag-cbtn" data-dir="-1" aria-label="Geser kiri">&#10094;</button>
                    <button type="button" class="ag-cbtn" data-dir="1" aria-label="Geser kanan">&#10095;</button>
                </div>
                <a class="ag-view-all" href="{{ route('buyer.katalog', $contoh ? ['contoh' => 1] : []) }}">
                    <span>Lihat semua</span>
                    <x-buyer.icon name="arrow" :size="14" />
                </a>
            </div>
        </div>

        <div class="ag-prod-track" id="track-terlaris">
            @forelse ($terlaris as $p)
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

        @if ($terlaris->isEmpty())
            <p class="bz-empty-note">Produk akan muncul otomatis saat penjual menambahkannya.
                <a href="{{ route('buyer.beranda', ['contoh' => 1]) }}">Lihat tampilan dengan data contoh</a></p>
        @endif
    </section>

    {{-- ============ PRODUK BARU ============ --}}
    <section class="bz-sec ag-prod-sec">
        <div class="ag-sec-top">
            <div>
                <span class="ag-sec-tag green">Baru Masuk</span>
                <h2 class="ag-sec-heading">Produk Baru</h2>
            </div>
            <a class="ag-view-all" href="{{ route('buyer.katalog', ['urut' => 'terbaru'] + ($contoh ? ['contoh' => 1] : [])) }}">
                <span>Lihat semua</span>
                <x-buyer.icon name="arrow" :size="14" />
            </a>
        </div>

        <div class="ag-prod-grid" id="grid-baru">
            @forelse ($baru as $p)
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
    </section>

    {{-- ============ 3 LANGKAH ============ --}}
    <section id="langkah" class="bz-sec ag-steps-sec">
        <div class="ag-steps-head">
            <span class="ag-cat-kicker">Panduan Singkat</span>
            <h2 class="bz-title"><span>Belanja dalam 3 Langkah</span></h2>
        </div>

        <div class="ag-steps-grid" id="ag-steps-grid">
            <div class="ag-step-card step-1">
                <span class="ag-step-watermark" aria-hidden="true">01</span>
                <div class="ag-step-top">
                    <span class="ag-step-num">Langkah 1</span>
                    <span class="ag-step-icon"><x-buyer.icon name="box" :size="26" /></span>
                </div>
                <h3>Pilih produk</h3>
                <p>Cari pupuk atau peralatan kebun, lalu bandingkan harga dan stok dari berbagai penjual terverifikasi.</p>
            </div>

            <div class="ag-step-card step-2">
                <span class="ag-step-watermark" aria-hidden="true">02</span>
                <div class="ag-step-top">
                    <span class="ag-step-num">Langkah 2</span>
                    <span class="ag-step-icon"><x-buyer.icon name="cart" :size="26" /></span>
                </div>
                <h3>Masukkan keranjang</h3>
                <p>Tentukan jumlah pesanan sesuai kebutuhan lahan, lalu lanjutkan ke halaman pembayaran kapan saja.</p>
            </div>

            <div class="ag-step-card step-3">
                <span class="ag-step-watermark" aria-hidden="true">03</span>
                <div class="ag-step-top">
                    <span class="ag-step-num">Langkah 3</span>
                    <span class="ag-step-icon"><x-buyer.icon name="truck" :size="26" /></span>
                </div>
                <h3>Bayar &amp; dikirim</h3>
                <p>Pilih metode pembayaran yang tersedia dan pantau status pengiriman pesanan hingga tiba di kebun Anda.</p>
            </div>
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
    <section class="bz-seller">
        <div>
            <h3>Punya toko pertanian?</h3>
            <p>Jual pupuk dan peralatan Anda ke ribuan pemilik kebun. Pendaftaran diverifikasi admin.</p>
        </div>

        <a href="{{ route('penjual.register') }}" class="bz-btn dark">
            Daftar Jadi Penjual <x-buyer.icon name="arrow" :size="16" />
        </a>
    </section>
</div>
@endsection