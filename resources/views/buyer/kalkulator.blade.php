@extends('layouts.layouts_buyer.buyer')

@section('title', 'Kalkulator Pupuk')

@section('content')
<div class="bz-wrap">
    <div class="bz-crumb"><a href="{{ route('buyer.beranda') }}">Beranda</a> / <span>Kalkulator Pupuk</span></div>

    @if (! $umum['kalkulator'])
        <div class="bz-panel bz-off">
            <h2>Kalkulator sedang dinonaktifkan</h2>
            <p>Fitur ini dimatikan oleh admin. Silakan kembali lagi nanti.</p>
            <a href="{{ route('buyer.katalog') }}" class="bz-btn dark">Ke Katalog</a>
        </div>
    @else
        <div class="bz-page-head">
            <h1>Kalkulator Pupuk</h1>
            <span>Hitung perkiraan kebutuhan pupuk kebun Anda</span>
        </div>

        <div class="bz-kalk-wrap">
            @include('buyer.partials.kalkulator', ['kalk' => $kalk, 'mode' => 'page'])

            <div class="bz-panel bz-howto">
                <h3>Cara membaca hasil</h3>
                <ol>
                    <li>Isi luas lahan dan jumlah pohon per hektare.</li>
                    <li>Pilih jenis pupuk. Dosis per pohon berbeda untuk tiap jenis.</li>
                    <li><b>Estimasi Kebutuhan</b> adalah jumlah sak, dibulatkan ke atas agar tidak kurang.</li>
                    <li><b>Rekomendasi Total</b> adalah berat seluruh sak yang perlu dibeli, termasuk cadangan.</li>
                </ol>
                <p class="bz-kalk-note">Hasil ini perkiraan awal. Dosis sebenarnya dipengaruhi umur tanaman, jenis tanah, dan anjuran agronom.</p>
                <a href="{{ route('buyer.katalog', ['kategori' => ['Pupuk']]) }}" class="bz-btn gold">Cari Pupuk di Katalog <x-buyer.icon name="arrow" :size="16" /></a>
            </div>
        </div>
    @endif
</div>
@endsection
