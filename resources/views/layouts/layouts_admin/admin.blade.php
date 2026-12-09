<!DOCTYPE html>
<html lang="id">
<head>
    @php
        $namaPlatformAdmin = \App\Models\Pengaturan::ambil('nama_platform', 'SawitSupply');
        $logoPlatformAdmin = \App\Models\Pengaturan::ambil('logo_platform');
        $logoPlatformAdminUrl = $logoPlatformAdmin ? asset('storage/' . $logoPlatformAdmin) : null;
    @endphp
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') - {{ $namaPlatformAdmin }}</title>
    @if ($logoPlatformAdminUrl)
        <link rel="icon" href="{{ $logoPlatformAdminUrl }}">
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin-v3.css') }}">
</head>
<body>
<div class="app">

    {{-- OVERLAY GELAP SAAT SIDEBAR DIBUKA DI LAYAR KECIL --}}
    <div class="v3-sidebar-backdrop" id="adminSidebarBackdrop"></div>

    {{-- SIDEBAR --}}
    <aside class="sidebar" id="adminSidebar">
        <div class="brand" style="justify-content: space-between;">
            <div style="display:flex; align-items:center; gap:12px; min-width:0;">
                @if ($logoPlatformAdminUrl)
                    <img src="{{ $logoPlatformAdminUrl }}" alt="{{ $namaPlatformAdmin }}" style="width:36px; height:36px; border-radius:10px; object-fit:cover; flex-shrink:0;">
                @else
                    <span class="brand-mark">SS</span>
                @endif
                <span class="brand-name">{{ $namaPlatformAdmin }}</span>
            </div>

            <button type="button" class="v3-sidebar-close" id="adminSidebarClose" aria-label="Tutup Menu">
                <x-admin.icon name="x" :size="18" />
            </button>
        </div>

        @php
            $menu = [
                ['admin.dashboard', 'Dashboard', 'grid'],
                ['admin.toko', 'Kelola Toko', 'store'],
                ['admin.produk', 'Kelola Produk', 'box'],
                ['admin.pengguna', 'Kelola Pengguna', 'users'],
                ['admin.transaksi', 'Kelola Transaksi', 'repeat'],
                ['admin.konfigurasi', 'Konfigurasi Sistem', 'sliders'],
                ['admin.laporan', 'Laporan Global', 'file'],
            ];

            $tokoMenungguList = \Illuminate\Support\Facades\Schema::hasTable('toko')
                ? \App\Models\Toko::where('status', 'menunggu')->latest()->take(5)->get()
                : collect();
            $menungguToko = \Illuminate\Support\Facades\Schema::hasTable('toko')
                ? \App\Models\Toko::where('status', 'menunggu')->count()
                : 0;

            $trxMenungguCount = 0;
            if (\Illuminate\Support\Facades\Schema::hasTable('orders')) {
                $kolomStatusOrder = collect(['status_pesanan', 'status_pembayaran', 'status'])
                    ->first(fn ($col) => \Illuminate\Support\Facades\Schema::hasColumn('orders', $col));

                if ($kolomStatusOrder) {
                    $trxMenungguCount = \App\Models\Order::whereIn($kolomStatusOrder, [
                        'pending',
                        'menunggu',
                        'menunggu_verifikasi',
                        'menunggu_pembayaran',
                    ])->count();
                }
            }

            $totalNotifAdmin = $menungguToko + $trxMenungguCount;

            $adminUser = auth()->user();
            $rawAdminAvatar = $adminUser?->profile_photo_path
                ?? $adminUser?->avatar
                ?? $adminUser?->foto
                ?? $adminUser?->photo
                ?? ($adminUser ? session('user_avatar_' . $adminUser->id) : null);
            $adminAvatarUrl = $rawAdminAvatar ? asset('storage/' . ltrim((string) $rawAdminAvatar, '/')) : null;
            $adminInitial   = strtoupper(mb_substr($adminUser->name ?? 'A', 0, 1));
            $hasAdminProfilRoute = \Illuminate\Support\Facades\Route::has('admin.profil');
        @endphp

        <nav class="menu">
            @foreach ($menu as [$route, $label, $icon])
                <a href="{{ route($route) }}" class="{{ request()->routeIs($route) ? 'active' : '' }}">
                    <x-admin.icon :name="$icon" :size="19" /> {{ $label }}
                    @if ($route === 'admin.toko' && $menungguToko > 0)
                        <span class="menu-badge">{{ $menungguToko }}</span>
                    @endif
                </a>
            @endforeach
        </nav>

        {{-- PROFIL & LOGOUT DI BAWAH SIDEBAR --}}
        <div class="sidebar-bottom">
            <a href="{{ $hasAdminProfilRoute ? route('admin.profil') : route('admin.konfigurasi') }}"
               class="user-card ap-side-user-link"
               title="Buka Profil Super Admin">
                @if ($adminAvatarUrl)
                    <img src="{{ $adminAvatarUrl }}" alt="{{ $adminUser->name ?? 'Admin' }}" class="ap-side-avatar-img">
                @else
                    <span class="avatar">{{ $adminInitial }}</span>
                @endif
                <div>
                    <strong>{{ $adminUser->name ?? 'Ahmad Ibnu Syafii' }}</strong>
                    <small>{{ $adminUser->email ?? 'admin@sawitsupply.com' }}</small>
                </div>
            </a>

            <form method="POST" action="{{ route('logout') }}" class="logout">
                @csrf
                <button type="submit"><x-admin.icon name="logout" :size="18" /> Log Out</button>
            </form>
        </div>
    </aside>

    {{-- KONTEN --}}
    <div class="main">
        <header class="topbar v3-topbar">
            <div class="v3-head-left" style="display:flex; align-items:center; gap:14px;">
                <button type="button" class="v3-hamburger" id="adminSidebarToggle" aria-label="Buka Menu Navigasi">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>

                <div class="v3-head-title">
                    <h1 class="v3-page-title">@yield('page_title', View::getSection('title', 'Dashboard Super Admin'))</h1>
                    <p class="v3-page-sub">@yield('subtitle', 'Ringkasan aktivitas platform ' . $namaPlatformAdmin . ' hari ini.')</p>
                </div>
            </div>

            <div class="topbar-right">
                {{-- Tanggal Hari Ini --}}
                <span class="v3-date">
                    <x-admin.icon name="calendar" :size="15" />
                    {{ now()->locale('id')->translatedFormat('l, j M Y') }}
                </span>

                {{-- Pencarian Global Lintas Modul --}}
                <div class="v3-top-wrap" id="adminSearchWrap">
                    <form action="{{ route('admin.produk') }}" method="GET" class="search" id="adminGlobalSearchForm">
                        <button type="submit" aria-label="Cari"><x-admin.icon name="search" :size="16" /></button>
                        <input type="text" name="q" id="adminGlobalSearchInput" value="{{ request('q') }}" placeholder="Cari produk, toko, invoice..." autocomplete="off">
                    </form>
                    <div class="v3-pop v3-search-pop" id="adminSearchPop">
                        <div class="v3-pop-head">Cari "<span id="adminSearchTerm"></span>" di:</div>
                        <a href="#" data-base="{{ route('admin.produk') }}" class="v3-pop-item">
                            <x-admin.icon name="box" :size="15" /> <span>Kelola Produk</span>
                        </a>
                        <a href="#" data-base="{{ route('admin.toko') }}" class="v3-pop-item">
                            <x-admin.icon name="store" :size="15" /> <span>Kelola Toko / Vendor</span>
                        </a>
                        <a href="#" data-base="{{ route('admin.pengguna') }}" class="v3-pop-item">
                            <x-admin.icon name="users" :size="15" /> <span>Kelola Pengguna</span>
                        </a>
                        <a href="#" data-base="{{ route('admin.transaksi') }}" class="v3-pop-item">
                            <x-admin.icon name="repeat" :size="15" /> <span>Kelola Transaksi</span>
                        </a>
                    </div>
                </div>

                {{-- Lonceng Notifikasi Admin --}}
                <div class="v3-top-wrap">
                    <button type="button" class="bell v3-top-btn" data-pop="adminNotifPop" aria-label="Notifikasi">
                        <x-admin.icon name="bell" :size="18" />
                        @if ($totalNotifAdmin > 0)
                            <i>{{ $totalNotifAdmin }}</i>
                        @endif
                    </button>
                    <div class="v3-pop v3-notif-pop" id="adminNotifPop">
                        <div class="v3-pop-head">
                            <span>Notifikasi Sistem</span>
                            <small>{{ $totalNotifAdmin }} perlu perhatian</small>
                        </div>

                        @if ($menungguToko > 0)
                            <a href="{{ route('admin.toko', ['status' => 'menunggu']) }}" class="v3-notif-item">
                                <span class="v3-notif-dot warn"></span>
                                <div>
                                    <strong>{{ $menungguToko }} Toko Menunggu Verifikasi</strong>
                                    <small>
                                        @if ($tokoMenungguList->isNotEmpty())
                                            Terbaru: {{ $tokoMenungguList->first()->nama_toko }}
                                        @else
                                            Klik untuk meninjau pendaftaran vendor
                                        @endif
                                    </small>
                                </div>
                            </a>
                        @endif

                        @if ($trxMenungguCount > 0)
                            <a href="{{ route('admin.transaksi') }}" class="v3-notif-item">
                                <span class="v3-notif-dot info"></span>
                                <div>
                                    <strong>{{ $trxMenungguCount }} Transaksi Menunggu Proses</strong>
                                    <small>Pantau status pembayaran &amp; pengiriman</small>
                                </div>
                            </a>
                        @endif

                        @if ($totalNotifAdmin === 0)
                            <div class="v3-pop-empty">Semua aman! Tidak ada antrean baru.</div>
                        @endif
                    </div>
                </div>

                {{-- Avatar Profil Admin --}}
                <div class="v3-top-wrap">
                    <button type="button" class="profile v3-top-btn" data-pop="adminProfilePop" aria-label="Profil Admin">
                        @if ($adminAvatarUrl)
                            <img src="{{ $adminAvatarUrl }}" alt="{{ $adminUser->name ?? 'Admin' }}" class="ap-top-avatar-img">
                        @else
                            <i>{{ $adminInitial }}</i>
                        @endif
                    </button>
                    <div class="v3-pop v3-profile-pop" id="adminProfilePop">
                        <div class="v3-prof-info">
                            <strong>{{ $adminUser->name ?? 'Admin SawitSupply' }}</strong>
                            <small>{{ $adminUser->email ?? 'admin@sawitsupply.com' }}</small>
                            <span class="v3-role-badge">Super Admin</span>
                        </div>
                        @if ($hasAdminProfilRoute)
                            <a href="{{ route('admin.profil') }}" class="v3-pop-item {{ request()->routeIs('admin.profil') ? 'active' : '' }}">
                                <x-admin.icon name="users" :size="15" /> <span>Profil Saya</span>
                            </a>
                        @endif
                        <a href="{{ route('admin.konfigurasi') }}" class="v3-pop-item">
                            <x-admin.icon name="sliders" :size="15" /> <span>Konfigurasi Sistem</span>
                        </a>
                        <a href="{{ route('buyer.beranda') }}" class="v3-pop-item">
                            <x-admin.icon name="store" :size="15" /> <span>Lihat Halaman Pembeli</span>
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="v3-pop-item danger">
                                <x-admin.icon name="logout" :size="15" /> <span>Log Out</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main class="content">
            @yield('content')
        </main>

        <footer class="footer">{{ $namaPlatformAdmin }} - Bengkel Pemrograman Web - Politeknik Caltex Riau</footer>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    /* ---- Sidebar Drawer Mobile / Tablet ---- */
    const sidebar   = document.getElementById('adminSidebar');
    const backdrop  = document.getElementById('adminSidebarBackdrop');
    const btnToggle = document.getElementById('adminSidebarToggle');
    const btnClose  = document.getElementById('adminSidebarClose');

    function bukaSidebar() {
        if (!sidebar) return;
        sidebar.classList.add('is-open');
        if (backdrop) backdrop.classList.add('is-open');
        document.body.style.overflow = 'hidden';
    }

    function tutupSidebar() {
        if (!sidebar) return;
        sidebar.classList.remove('is-open');
        if (backdrop) backdrop.classList.remove('is-open');
        document.body.style.overflow = '';
    }

    if (btnToggle) btnToggle.addEventListener('click', bukaSidebar);
    if (btnClose)  btnClose.addEventListener('click', tutupSidebar);
    if (backdrop)  backdrop.addEventListener('click', tutupSidebar);

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') tutupSidebar();
    });

    /* ---- Dropdown Topbar (Search, Notif, Profil) ---- */
    const pops = document.querySelectorAll('.v3-pop');

    function closeAllPops() {
        pops.forEach(p => p.classList.remove('open'));
    }

    document.querySelectorAll('[data-pop]').forEach(btn => {
        btn.addEventListener('click', function (e) {
            e.stopPropagation();
            const target = document.getElementById(this.dataset.pop);
            const isOpen = target.classList.contains('open');
            closeAllPops();
            if (!isOpen) target.classList.add('open');
        });
    });

    const searchInput = document.getElementById('adminGlobalSearchInput');
    const searchForm  = document.getElementById('adminGlobalSearchForm');
    const searchPop   = document.getElementById('adminSearchPop');
    const searchTerm  = document.getElementById('adminSearchTerm');

    if (searchInput && searchPop) {
        searchInput.addEventListener('input', function () {
            const val = this.value.trim();
            if (!val) {
                searchPop.classList.remove('open');
                return;
            }
            closeAllPops();
            searchTerm.textContent = val;
            searchPop.querySelectorAll('a[data-base]').forEach(link => {
                link.href = link.dataset.base + '?q=' + encodeURIComponent(val);
            });
            searchPop.classList.add('open');
        });

        searchInput.addEventListener('focus', function () {
            if (this.value.trim()) {
                this.dispatchEvent(new Event('input'));
            }
        });

        searchForm.addEventListener('submit', function (e) {
            const val = searchInput.value.trim();
            if (!val) {
                e.preventDefault();
                searchInput.focus();
                return;
            }
            if (/^(inv|ss)-/i.test(val)) {
                this.action = "{{ route('admin.transaksi') }}";
            } else {
                this.action = "{{ route('admin.produk') }}";
            }
        });
    }

    document.addEventListener('click', function (e) {
        if (!e.target.closest('.v3-top-wrap')) {
            closeAllPops();
        }
    });
});
</script>
</body>
</html>