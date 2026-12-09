<!DOCTYPE html>
<html lang="id">
<head>
    @php
        $namaPlatform = \App\Models\Pengaturan::ambil('nama_platform', 'SawitSupply');
        $logoPlatform = \App\Models\Pengaturan::ambil('logo_platform');
        $logoUrl      = $logoPlatform ? asset('storage/' . $logoPlatform) : null;
    @endphp
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') | {{ $namaPlatform }} Penjual</title>
    @if ($logoUrl)
        <link rel="icon" href="{{ $logoUrl }}">
    @endif
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Sora:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/seller.css') }}">
</head>
<body>
@php
    $me         = auth()->user();
    $tokoSaya   = \Illuminate\Support\Facades\Schema::hasTable('toko')
                    ? \App\Models\Toko::where('user_id', $me->id)->first()
                    : null;
    $shop       = $tokoSaya?->nama_toko ?: $me->name;
    $initial    = strtoupper(mb_substr($shop, 0, 1));
    $newCount   = \App\Models\Order::where('vendor_id', $me->id)->whereIn('order_status', ['pending_payment', 'processing'])->count();
    $unreadChat = \App\Models\Message::where('vendor_id', $me->id)->where('sender_role', 'buyer')->where('is_read', false)->count();
    $logout     = \Illuminate\Support\Facades\Route::has('logout') ? route('logout') : url('logout');
@endphp

<div class="shell" id="shell">
    <aside class="sidebar">
        <a href="{{ route('seller.dashboard') }}" class="brand">
            @if ($logoUrl)
                <img src="{{ $logoUrl }}" alt="{{ $namaPlatform }}" style="width:32px;height:32px;border-radius:8px;object-fit:cover;flex-shrink:0;">
            @else
                <span class="brand-mark">{{ strtoupper(mb_substr($namaPlatform, 0, 2)) }}</span>
            @endif
            <span>{{ $namaPlatform }}</span>
        </a>

        <nav class="nav">
            <span class="nav-label">UTAMA</span>
            <a href="{{ route('seller.dashboard') }}" class="nav-link {{ request()->routeIs('seller.dashboard') ? 'active' : '' }}">
                <x-seller.icon name="home" /> <span>Dashboard</span>
            </a>

            <details class="nav-group" {{ request()->routeIs('seller.products.*') ? 'open' : '' }}>
                <summary class="nav-link {{ request()->routeIs('seller.products.*') ? 'active' : '' }}">
                    <x-seller.icon name="box" /> <span>Produk Saya</span>
                    <x-seller.icon name="chevron" :size="14" class="icon caret" />
                </summary>
                <a href="{{ route('seller.products.index') }}" class="nav-sub {{ request()->routeIs('seller.products.index', 'seller.products.edit') ? 'on' : '' }}">Daftar produk</a>
                <a href="{{ route('seller.products.create') }}" class="nav-sub {{ request()->routeIs('seller.products.create') ? 'on' : '' }}">Tambah produk</a>
            </details>

            <a href="{{ route('seller.orders.index', ['status' => 'new']) }}" class="nav-link {{ request()->routeIs('seller.orders.*') ? 'active' : '' }}">
                <x-seller.icon name="cart" /> <span>Pesanan</span>
                @if ($newCount > 0)<span class="badge">{{ $newCount }}</span>@endif
            </a>
            <a href="{{ route('seller.chat.index') }}" class="nav-link {{ request()->routeIs('seller.chat.*') ? 'active' : '' }}">
                <x-seller.icon name="bell" /> <span>Chat Pembeli</span>
                @if ($unreadChat > 0)<span class="badge">{{ $unreadChat }}</span>@endif
            </a>

            <span class="nav-label">TOKO</span>
            <a href="{{ route('seller.stock.index') }}" class="nav-link {{ request()->routeIs('seller.stock.*') ? 'active' : '' }}">
                <x-seller.icon name="stock" /> <span>Kelola Stok</span>
            </a>
            <a href="{{ route('seller.reports.index') }}" class="nav-link {{ request()->routeIs('seller.reports.*') ? 'active' : '' }}">
                <x-seller.icon name="report" /> <span>Laporan Penjualan</span>
            </a>
            <a href="{{ route('seller.profile.edit') }}" class="nav-link {{ request()->routeIs('seller.profile.*') ? 'active' : '' }}">
                <x-seller.icon name="user" /> <span>Profil Toko</span>
            </a>
        </nav>

        <div class="side-actions">
            <p>Lengkapi katalog agar produk Anda lebih mudah ditemukan pembeli.</p>
            <a href="{{ route('seller.products.create') }}" class="btn btn-primary"><x-seller.icon name="plus" :size="16" /> Tambah Produk</a>
            <a href="{{ route('seller.orders.index') }}" class="btn btn-outline"><x-seller.icon name="list" :size="16" /> Lihat Pesanan</a>
        </div>

        <form method="POST" action="{{ $logout }}" class="logout">
            @csrf
            <button type="submit" class="nav-link"><x-seller.icon name="logout" /> <span>Keluar</span></button>
        </form>
    </aside>

    <div class="main">
        <header class="topbar">
            <button class="menu-btn" id="menuBtn" type="button" aria-label="Buka menu"><x-seller.icon name="menu" :size="22" /></button>
            <div class="topbar-right">
                <a href="{{ route('seller.orders.index', ['status' => 'new']) }}" class="icon-btn" aria-label="Pesanan baru" title="Pesanan baru">
                    <x-seller.icon name="bell" />@if ($newCount > 0)<span class="dot"></span>@endif
                </a>
                <a href="{{ route('buyer.beranda') }}" class="icon-btn" aria-label="Lihat Katalog Publik" title="Lihat Beranda Pembeli">
                    <x-seller.icon name="cart" />
                </a>
                <a href="{{ route('seller.profile.edit') }}" class="profile">
                    <span class="avatar">{{ $initial }}</span>
                    <span class="profile-name">{{ $shop }}</span>
                </a>
            </div>
        </header>

        <main class="content">
            @if (session('success'))<div class="alert alert-ok">{{ session('success') }}</div>@endif
            @if (session('error'))<div class="alert alert-err">{{ session('error') }}</div>@endif
            @if ($errors->any())
                <div class="alert alert-err">
                    <strong>Periksa kembali isian Anda:</strong>
                    <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>
<div class="scrim" id="scrim"></div>
<script>
    var shell = document.getElementById('shell');
    document.getElementById('menuBtn').addEventListener('click', function () { shell.classList.toggle('open'); });
    document.getElementById('scrim').addEventListener('click', function () { shell.classList.remove('open'); });
</script>
</body>
</html>