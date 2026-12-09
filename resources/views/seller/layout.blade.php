<!DOCTYPE html>
<html lang="id">
<head>
    @php
        $namaPlatform = \App\Models\Pengaturan::ambil('nama_platform', 'AgriStore');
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
    <link rel="stylesheet" href="{{ asset('css/seller-custom.css') }}">
</head>
<body>
@php
    $me         = auth()->user();
    $tokoSaya   = \Illuminate\Support\Facades\Schema::hasTable('toko')
                    ? \App\Models\Toko::where('user_id', $me->id)->first()
                    : null;
    $shop       = $tokoSaya?->nama_toko ?: $me->name;
    $initial    = strtoupper(mb_substr($shop, 0, 1));
    $rawAvatar  = $me->profile_photo_path
                    ?? $me->avatar
                    ?? $me->foto
                    ?? $me->photo
                    ?? $tokoSaya?->logo
                    ?? $tokoSaya?->foto
                    ?? session('user_avatar_' . $me->id);
    $shopAvatar = $rawAvatar ? asset('storage/' . ltrim((string) $rawAvatar, '/')) : null;

    $newCount   = \App\Models\Order::where('vendor_id', $me->id)->whereIn('order_status', ['pending_payment', 'processing'])->count();
    $unreadChat = \App\Models\Message::where('vendor_id', $me->id)->where('sender_role', 'buyer')->where('is_read', false)->count();
    $logout     = \Illuminate\Support\Facades\Route::has('logout') ? route('logout') : url('logout');

    $notifOrders = \App\Models\Order::where('vendor_id', $me->id)
        ->where(function ($q) {
            $q->whereIn('order_status', ['pending_payment', 'processing'])
              ->orWhere('payment_status', 'waiting');
        })
        ->latest()
        ->take(5)
        ->get();

    $notifLowStock = \App\Models\Product::where('vendor_id', $me->id)
        ->where('stock', '<=', \App\Models\Product::LOW_STOCK)
        ->orderBy('stock')
        ->take(5)
        ->get();

    $notifChats = \App\Models\Message::where('vendor_id', $me->id)
        ->where('sender_role', 'buyer')
        ->where('is_read', false)
        ->latest()
        ->take(4)
        ->get();

    $tokoStatusNotif = ($tokoSaya && $tokoSaya->status !== 'aktif') ? 1 : 0;

    $notifItems = collect();

    foreach ($notifOrders as $ord) {
        $isWaitingPay = $ord->payment_status === 'waiting';
        $notifItems->push([
            'type'  => 'order',
            'badge' => $isWaitingPay ? 'Cek Bayar' : 'Pesanan',
            'title' => ($isWaitingPay ? 'Bukti bayar #' : 'Pesanan #') . $ord->order_number,
            'desc'  => $isWaitingPay
                ? 'Menunggu verifikasi pembayaran • Rp ' . number_format((float) $ord->grand_total, 0, ',', '.')
                : 'Status: ' . str_replace('_', ' ', $ord->order_status) . ' • Rp ' . number_format((float) $ord->grand_total, 0, ',', '.'),
            'time'  => optional($ord->created_at)->diffForHumans() ?? '',
            'url'   => route('seller.orders.show', $ord->id),
        ]);
    }

    foreach ($notifLowStock as $prod) {
        $isOut = (int) $prod->stock <= 0;
        $notifItems->push([
            'type'  => $isOut ? 'out' : 'stock',
            'badge' => $isOut ? 'Habis' : 'Krisis Stok',
            'title' => $prod->product_name,
            'desc'  => $isOut
                ? 'Stok produk 0 pcs, perlu segera restock.'
                : 'Sisa stok ' . $prod->stock . ' pcs (batas krisis ≤ ' . \App\Models\Product::LOW_STOCK . ').',
            'time'  => 'Stok',
            'url'   => route('seller.stock.index', ['low' => 1]),
        ]);
    }

    foreach ($notifChats as $msg) {
        $notifItems->push([
            'type'  => 'chat',
            'badge' => 'Chat Baru',
            'title' => 'Pesan pembeli belum dibaca',
            'desc'  => \Illuminate\Support\Str::limit((string) ($msg->message ?? $msg->body ?? 'Ada pesan baru dari pembeli.'), 72),
            'time'  => optional($msg->created_at)->diffForHumans() ?? '',
            'url'   => route('seller.chat.index'),
        ]);
    }

    if ($tokoStatusNotif > 0) {
        $notifItems->push([
            'type'  => 'shop',
            'badge' => ucfirst((string) $tokoSaya->status),
            'title' => 'Status Toko: ' . $tokoSaya->nama_toko,
            'desc'  => $tokoSaya->status === 'ditolak'
                ? 'Pendaftaran toko ditolak, periksa informasi profil/berkas.'
                : 'Toko masih dalam antrean verifikasi admin.',
            'time'  => 'Toko',
            'url'   => route('seller.profile.edit'),
        ]);
    }

    $notifTotalCount = $notifOrders->count() + $notifLowStock->count() + $unreadChat + $tokoStatusNotif;
@endphp

<div class="shell" id="shell">
    <aside class="sidebar">
        <a href="{{ route('seller.dashboard') }}" class="brand">
            @if ($logoUrl)
                <img src="{{ $logoUrl }}" alt="{{ $namaPlatform }}" class="brand-logo-img">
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

            <a href="{{ route('seller.products.index') }}" class="nav-link {{ request()->routeIs('seller.products.*') ? 'active' : '' }}">
                <x-seller.icon name="box" /> <span>Produk Saya</span>
            </a>

            <a href="{{ route('seller.orders.index') }}" class="nav-link {{ request()->routeIs('seller.orders.*') ? 'active' : '' }}">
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
        </nav>

        <div class="side-actions">
            <p>Lengkapi katalog agar produk Anda lebih mudah ditemukan pembeli.</p>
            <a href="{{ route('seller.products.create') }}" class="btn btn-primary">
                <x-seller.icon name="plus" :size="16" /> Tambah Produk
            </a>
            <a href="{{ route('seller.orders.index') }}" class="btn btn-outline">
                <x-seller.icon name="list" :size="16" /> Lihat Pesanan
            </a>
        </div>

        <form method="POST" action="{{ $logout }}" class="logout">
            @csrf
            <button type="submit" class="nav-link">
                <x-seller.icon name="logout" /> <span>Keluar</span>
            </button>
        </form>
    </aside>

    <div class="main">
        <header class="topbar">
            <button class="menu-btn" id="menuBtn" type="button" aria-label="Buka menu">
                <x-seller.icon name="menu" :size="22" />
            </button>
            <div class="topbar-right">
                <div class="notif-wrap" id="sellerNotifWrap">
                    <button type="button" class="icon-btn notif-trigger" id="sellerNotifBtn"
                            aria-expanded="false" aria-controls="sellerNotifMenu"
                            aria-label="Notifikasi penjual" title="Notifikasi penjual">
                        <x-seller.icon name="bell" />
                        @if ($notifTotalCount > 0)
                            <span class="dot"></span>
                        @endif
                    </button>

                    <div class="notif-menu" id="sellerNotifMenu" role="region" aria-label="Daftar notifikasi penjual">
                        <div class="notif-head">
                            <div>
                                <strong>Notifikasi Toko</strong>
                                <span>{{ $notifTotalCount }} perlu perhatian</span>
                            </div>
                            <span class="notif-pill-summary">{{ $newCount }} pesanan • {{ $notifLowStock->count() }} krisis</span>
                        </div>

                        <div class="notif-list">
                            @forelse ($notifItems as $item)
                                <a href="{{ $item['url'] }}" class="notif-item is-{{ $item['type'] }}">
                                    <div class="notif-item-top">
                                        <span class="notif-tag">{{ $item['badge'] }}</span>
                                        @if ($item['time'] !== '')
                                            <small>{{ $item['time'] }}</small>
                                        @endif
                                    </div>
                                    <strong>{{ $item['title'] }}</strong>
                                    <p>{{ $item['desc'] }}</p>
                                </a>
                            @empty
                                <div class="notif-empty">
                                    Belum ada notifikasi baru. Pesanan masuk, stok krisis, dan chat pembeli akan muncul di sini.
                                </div>
                            @endforelse
                        </div>

                        <div class="notif-foot">
                            <a href="{{ route('seller.orders.index') }}">Semua Pesanan</a>
                            <a href="{{ route('seller.stock.index', ['low' => 1]) }}">Cek Stok Krisis</a>
                        </div>
                    </div>
                </div>

                <a href="{{ route('buyer.beranda') }}" class="icon-btn" aria-label="Lihat Katalog Publik" title="Lihat Beranda Pembeli">
                    <x-seller.icon name="cart" />
                </a>
                <a href="{{ route('seller.profile.edit') }}" class="profile {{ request()->routeIs('seller.profile.*') ? 'is-active' : '' }}" title="Pengaturan Profil Toko">
                    @if ($shopAvatar)
                        <img src="{{ $shopAvatar }}" alt="{{ $shop }}" class="avatar-img">
                    @else
                        <span class="avatar">{{ $initial }}</span>
                    @endif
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

<script src="{{ asset('js/seller.js') }}"></script>
<script>
    (function () {
        const wrap = document.getElementById('sellerNotifWrap');
        const btn = document.getElementById('sellerNotifBtn');
        if (!wrap || !btn) return;

        btn.addEventListener('click', function (e) {
            e.stopPropagation();
            const open = wrap.classList.toggle('is-open');
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });

        document.addEventListener('click', function (e) {
            if (!wrap.contains(e.target)) {
                wrap.classList.remove('is-open');
                btn.setAttribute('aria-expanded', 'false');
            }
        });
    })();
</script>
</body>
</html>