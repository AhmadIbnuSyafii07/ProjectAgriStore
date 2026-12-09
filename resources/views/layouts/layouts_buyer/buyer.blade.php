<!DOCTYPE html>
<html lang="id">
<head>
    @php
        $logoBuyer    = \App\Models\Pengaturan::ambil('logo_platform');
        $logoBuyerUrl = $logoBuyer ? asset('storage/' . $logoBuyer) : null;
    @endphp
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Beranda') - {{ $umum['platform'] }}</title>

    @if ($logoBuyerUrl)
        <link rel="icon" href="{{ $logoBuyerUrl }}">
    @endif

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/buyer.css') }}">
    <link rel="stylesheet" href="{{ asset('css/buyer-custom.css') }}?v={{ filemtime(public_path('css/buyer-custom.css')) }}">
</head>
<body>

    {{-- ============ TOPBAR ============ --}}
    <div class="bz-topbar">
        <div class="bz-wrap">
            <span><x-buyer.icon name="shield" :size="14" /> Vendor terverifikasi admin</span>
            <span><x-buyer.icon name="check" :size="14" /> Harga &amp; stok langsung dari penjual</span>
            <span><x-buyer.icon name="truck" :size="14" /> Dikirim ke kebun Anda</span>
        </div>
    </div>

    {{-- ============ HEADER & NAVIGASI ============ --}}
    <header class="bz-header">
        <div class="bz-wrap bz-head">
            <a class="bz-logo" href="{{ route('buyer.beranda') }}">
                @if ($logoBuyerUrl)
                    <img src="{{ $logoBuyerUrl }}" alt="{{ $umum['platform'] }}" style="width:34px; height:34px; border-radius:10px; object-fit:cover;">
                @else
                    <span class="bz-logo-mark"><x-buyer.icon name="leaf" :size="20" /></span>
                @endif
                <span>{{ $umum['platform'] }}</span>
            </a>

            <form class="bz-search" method="GET" action="{{ route('buyer.katalog') }}" role="search">
                <x-buyer.icon name="search" :size="17" />
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari pupuk, egrek, sprayer, dll.">
                @if (request('contoh'))
                    <input type="hidden" name="contoh" value="1">
                @endif
            </form>

            <div class="bz-actions" style="display: flex; align-items: center; gap: 14px;">
                {{-- Aksi Belanja --}}
                <a href="{{ route('buyer.keranjang') }}" class="bz-act">
                    <x-buyer.icon name="cart" :size="21" />
                    <i class="bz-count">{{ array_sum(session('keranjang', [])) }}</i>
                    <span>Keranjang</span>
                </a>

                <a href="{{ route('buyer.notifikasi') }}" class="bz-act">
                    <x-buyer.icon name="bell" :size="21" />
                    <i class="bz-count">{{ $notifBelumDibaca ?? 0 }}</i>
                    <span>Notifikasi</span>
                </a>

                {{-- Pemisah Vertikal --}}
                <span style="width: 1px; height: 28px; background: rgba(59, 36, 18, 0.14); margin: 0 2px;"></span>

                {{-- Aksi Akun --}}
                @auth
                    @php
                        $navUser = auth()->user();
                        $navRawFoto = $navUser->profile_photo_path
                            ?? $navUser->avatar
                            ?? $navUser->foto
                            ?? $navUser->photo
                            ?? session('user_avatar_' . $navUser->id);
                        $navFotoUrl = $navRawFoto ? asset('storage/' . ltrim($navRawFoto, '/')) : null;
                    @endphp

                    <a href="{{ route('buyer.profil') }}" class="bz-act ag-nav-prof-link" title="Lihat & Edit Profil ({{ $navUser->name }})">
                        @if ($navFotoUrl)
                            <img src="{{ $navFotoUrl }}" alt="{{ $navUser->name }}" class="ag-nav-avatar-img">
                        @else
                            <x-buyer.icon name="user" :size="21" />
                        @endif
                        <span>{{ \Illuminate\Support\Str::words($navUser->name, 1, '') }}</span>
                    </a>

                    <form method="POST" action="{{ route('logout') }}" style="display:inline;">
                        @csrf
                        <button type="submit" class="bz-act" title="Keluar dari akun" style="color: #8c2d19;">
                            <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                                <polyline points="16 17 21 12 16 7"/>
                                <line x1="21" y1="12" x2="9" y2="12"/>
                            </svg>
                            <span>Keluar</span>
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="bz-act">
                        <x-buyer.icon name="user" :size="21" />
                        <span>Masuk</span>
                    </a>
                @endauth
            </div>
        </div>

        {{-- Menu Utama --}}
        <nav class="bz-nav ag-nav">
            <div class="bz-wrap bz-nav-in">
                <a href="{{ route('buyer.beranda') }}" class="{{ request()->routeIs('buyer.beranda') ? 'on' : '' }}">
                    <x-buyer.icon name="leaf" :size="15" /><span>Beranda</span>
                </a>
                <a href="{{ route('buyer.katalog') }}" class="{{ request()->routeIs('buyer.katalog') ? 'on' : '' }}">
                    <x-buyer.icon name="box" :size="15" /><span>Katalog</span>
                </a>
                @if ($umum['kalkulator'])
                    <a href="{{ route('buyer.kalkulator') }}" class="{{ request()->routeIs('buyer.kalkulator') ? 'on' : '' }}">
                        <x-buyer.icon name="calc" :size="15" /><span>Kalkulator Pupuk</span>
                    </a>
                @endif
                @auth
                    <a href="{{ route('buyer.pesanan') }}" class="{{ request()->routeIs('buyer.pesanan') ? 'on' : '' }}">
                        <x-buyer.icon name="truck" :size="15" /><span>Pesanan Saya</span>
                    </a>
                @endauth
                <a href="{{ route('buyer.chat') }}" class="{{ request()->routeIs('buyer.chat') ? 'on' : '' }}">
                    <x-buyer.icon name="bell" :size="15" /><span>Chat Penjual</span>
                </a>
            </div>
        </nav>

        {{-- Sub-Bar Kategori --}}
        <div class="bz-sub ag-sub">
            <div class="bz-wrap bz-sub-in">
                <span class="ag-sub-label">Kategori:</span>
                <a href="{{ route('buyer.katalog') }}"
                   class="ag-pill {{ request()->routeIs('buyer.katalog') && ! request('kategori') ? 'on' : '' }}">
                    Semua Kategori
                </a>
                @foreach ($kategori as $nama => $ikon)
                    <a href="{{ route('buyer.katalog', ['kategori' => [$nama]]) }}"
                       class="ag-pill {{ in_array($nama, (array) request('kategori'), true) ? 'on' : '' }}">
                        <x-buyer.icon :name="$ikon" :size="14" />
                        <span>{{ $nama }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </header>

    @if ($umum['pemeliharaan'])
        <div class="bz-maint">Situs sedang dalam pemeliharaan. Sebagian fitur mungkin terbatas sementara waktu.</div>
    @endif

    {{-- ============ KONTEN HALAMAN ============ --}}
    <main>
        @yield('content')
    </main>

    {{-- ============ FOOTER ============ --}}
    <footer class="bz-footer">
        <div class="bz-wrap bz-foot-grid">
            <div>
                <a class="bz-logo light" href="{{ route('buyer.beranda') }}">
                    @if ($logoBuyerUrl)
                        <img src="{{ $logoBuyerUrl }}" alt="{{ $umum['platform'] }}" style="width:34px; height:34px; border-radius:10px; object-fit:cover;">
                    @else
                        <span class="bz-logo-mark"><x-buyer.icon name="leaf" :size="20" /></span>
                    @endif
                    <span>{{ $umum['platform'] }}</span>
                </a>
                <p class="bz-foot-text">Pupuk dan peralatan kebun sawit dari banyak penjual terverifikasi, stok dan harga jelas.</p>
            </div>
            <div>
                <h4>Belanja</h4>
                <a href="{{ route('buyer.katalog') }}">Katalog Produk</a>
                @foreach ($kategori as $nama => $ikon)
                    <a href="{{ route('buyer.katalog', ['kategori' => [$nama]]) }}">{{ $nama }}</a>
                @endforeach
                @if ($umum['kalkulator'])
                    <a href="{{ route('buyer.kalkulator') }}">Kalkulator Pupuk</a>
                @endif
            </div>
            <div>
                <h4>Penjual</h4>
                <a href="{{ route('penjual.register') }}">Daftar Jadi Penjual</a>
                <a href="{{ route('buyer.beranda') }}#langkah">Cara Belanja</a>
            </div>
            <div>
                <h4>Hubungi Kami</h4>
                @if ($umum['email'])   <span>{{ $umum['email'] }}</span> @endif
                @if ($umum['telepon']) <span>{{ $umum['telepon'] }}</span> @endif
                @if ($umum['alamat'])  <span>{{ $umum['alamat'] }}</span> @endif
                @if (! $umum['email'] && ! $umum['telepon'] && ! $umum['alamat'])
                    <span>Kontak diatur di Konfigurasi Sistem.</span>
                @endif
            </div>
        </div>
        <div class="bz-foot-bottom">
            <div class="bz-wrap">{{ $umum['platform'] }} · Bengkel Pemrograman Web · Politeknik Caltex Riau</div>
        </div>
    </footer>

    <div class="bz-toast" id="bz-toast"></div>

    <script src="{{ asset('js/buyer-home.js') }}?v={{ filemtime(public_path('js/buyer-home.js')) }}" defer></script>

</body>
</html>