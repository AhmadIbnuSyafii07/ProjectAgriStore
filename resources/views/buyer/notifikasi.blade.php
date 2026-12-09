@extends('layouts.layouts_buyer.buyer')
@section('title', 'Notifikasi Pesanan')

@section('content')
<div class="bz-wrap ag-notif-page">

    {{-- Banner Header Notifikasi --}}
    <div class="ag-cart-banner">
        <div>
            <nav class="ag-kat-crumb" aria-label="Breadcrumb">
                <a href="{{ route('buyer.beranda') }}">Beranda</a>
                <span>/</span>
                <span>Notifikasi</span>
            </nav>
            <h1>Notifikasi Pesanan</h1>
            <p>Pembaruan status pembayaran, verifikasi admin, dan proses pengiriman pesanan Anda.</p>
        </div>

        <div class="ag-notif-head-actions">
            <div class="ag-kat-count-box">
                <strong>{{ count($notifikasi) }}</strong>
                <span>Pemberitahuan</span>
            </div>
            <a href="{{ route('buyer.pesanan') }}" class="ag-notif-all-btn">
                Lihat Semua Pesanan →
            </a>
        </div>
    </div>

    @forelse ($notifikasi as $item)
        <article class="ag-notif-card" style="--accent: {{ $item['warna'] }}; --accent-bg: {{ $item['bg'] }};">
            <div class="ag-nc-icon">
                <x-buyer.icon name="bell" :size="22" />
            </div>

            <div class="ag-nc-body">
                <div class="ag-nc-top">
                    <span class="ag-nc-badge">{{ $item['badge'] }}</span>
                    <h3>{{ $item['judul'] }}</h3>
                </div>

                <p class="ag-nc-msg">{{ $item['pesan'] }}</p>

                <div class="ag-nc-meta">
                    <span>Invoice: <b>{{ $item['invoice'] }}</b></span>
                    <span class="ag-ci-shop">{{ $item['toko'] }}</span>
                    <span class="ag-nc-time">Diperbarui {{ $item['waktu'] }}</span>
                </div>
            </div>

            <a href="{{ route('buyer.pesanan') }}" class="ag-nc-btn">
                Detail →
            </a>
        </article>
    @empty
        <div class="ag-cart-empty">
            <div class="ag-empty-icon">
                <x-buyer.icon name="bell" :size="34" />
            </div>
            <h3>Belum ada notifikasi pesanan</h3>
            <p>Semua pembaruan transaksi dan pengiriman pesanan Anda akan muncul secara otomatis di sini.</p>
            <a href="{{ route('buyer.katalog') }}" class="ag-kc-submit" style="display:inline-flex; align-items:center; justify-content:center; width:auto; padding:0 28px; text-decoration:none;">
                Mulai Belanja di Katalog
            </a>
        </div>
    @endforelse
</div>
@endsection