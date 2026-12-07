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

    {{-- SIDEBAR --}}
    <aside class="sidebar">
        <div class="brand">
            @if ($logoPlatformAdminUrl)
                <img src="{{ $logoPlatformAdminUrl }}" alt="{{ $namaPlatformAdmin }}" style="width:34px; height:34px; border-radius:10px; object-fit:cover;">
            @else
                <span class="brand-mark">SS</span>
            @endif
            <span class="brand-name">{{ $namaPlatformAdmin }}</span>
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
            $menungguToko = \Illuminate\Support\Facades\Schema::hasTable('toko')
                ? \App\Models\Toko::where('status', 'menunggu')->count()
                : 0;
        @endphp

        <nav class="menu">
            @foreach ($menu as [$route, $label, $icon])
                <a href="{{ route($route) }}" class="{{ request()->routeIs($route) ? 'active' : '' }}">
                    <x-admin.icon :name="$icon" :size="17" /> {{ $label }}
                    @if ($route === 'admin.toko' && $menungguToko > 0)
                        <span class="menu-badge">{{ $menungguToko }}</span>
                    @endif
                </a>
            @endforeach
        </nav>

        {{-- PROFIL & LOGOUT DI BAWAH SIDEBAR (Sesuai Desain V3) --}}
        <div class="sidebar-bottom">
            <div class="user-card">
                <span class="avatar">{{ strtoupper(mb_substr(auth()->user()->name ?? 'A', 0, 1)) }}</span>
                <div>
                    <strong>{{ auth()->user()->name ?? 'Ahmad Ibnu Syafii' }}</strong>
                    <small>{{ auth()->user()->email ?? 'admin@sawitsupply.com' }}</small>
                </div>
            </div>

            <form method="POST" action="{{ route('logout') }}" class="logout">
                @csrf
                <button type="submit"><x-admin.icon name="logout" :size="17" /> Log Out</button>
            </form>
        </div>
    </aside>

    {{-- KONTEN --}}
    <div class="main">
        <header class="topbar v3-topbar">
            <div class="v3-head-title">
                <h1 class="v3-page-title">@yield('page_title', View::getSection('title', 'Dashboard Super Admin'))</h1>
                <p class="v3-page-sub">@yield('subtitle', 'Ringkasan aktivitas platform ' . $namaPlatformAdmin . ' hari ini.')</p>
            </div>

            <div class="topbar-right">
                <span class="v3-date">
                    <x-admin.icon name="calendar" :size="14" />
                    {{ now()->locale('id')->translatedFormat('l, j M Y') }}
                </span>
                <div class="search">
                    <button type="button" aria-label="Cari"><x-admin.icon name="search" :size="15" /></button>
                    <input type="text" placeholder="Cari apa saja...">
                </div>
                <span class="bell"><x-admin.icon name="bell" :size="18" /><i>{{ $menungguToko > 0 ? $menungguToko : 1 }}</i></span>
                <span class="profile"><i>{{ strtoupper(mb_substr(auth()->user()->name ?? 'A', 0, 1)) }}</i></span>
            </div>
        </header>

        <main class="content">
            @yield('content')
        </main>

        <footer class="footer">{{ $namaPlatformAdmin }} - Bengkel Pemrograman Web - Politeknik Caltex Riau</footer>
    </div>
</div>
</body>
</html>