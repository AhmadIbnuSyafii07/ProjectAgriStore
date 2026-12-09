@extends('layouts.layouts_buyer.buyer')

@section('title', 'Kalkulator Pupuk')

@section('content')
<div class="bz-wrap ag-kalk-page">

    {{-- ============ BANNER HEADER KALKULATOR ============ --}}
    <div class="ag-kalk-banner">
        <div>
            <nav class="ag-kat-crumb" aria-label="Breadcrumb">
                <a href="{{ route('buyer.beranda') }}">Beranda</a>
                <span>/</span>
                <span>Kalkulator Pupuk</span>
            </nav>
            <h1>Kalkulator Kebutuhan Pupuk</h1>
            <p>Hitung perkiraan dosis dan jumlah sak pupuk kelapa sawit secara akurat berdasarkan luas lahan dan populasi pohon.</p>
        </div>
        <div class="ag-kalk-badge-box">
            <x-buyer.icon name="calc" :size="26" />
            <div>
                <b>Gratis &amp; Instan</b>
                <span>Perhitungan otomatis</span>
            </div>
        </div>
    </div>

    @if (! $umum['kalkulator'])
        <div class="bz-panel bz-off">
            <h2>Kalkulator sedang dinonaktifkan</h2>
            <p>Fitur ini dimatikan oleh admin. Silakan kembali lagi nanti.</p>
            <a href="{{ route('buyer.katalog') }}" class="bz-btn dark">Ke Katalog</a>
        </div>
    @else
        <div class="ag-kalk-layout">
            {{-- Kolom Kiri: Form & Hasil Kalkulator --}}
            <div>
                @include('buyer.partials.kalkulator', ['kalk' => $kalk, 'mode' => 'page'])
            </div>

            {{-- Kolom Kanan: Panduan Membaca Hasil --}}
            <aside class="ag-kalk-guide">
                <div class="ag-guide-head">
                    <span class="ag-guide-tag">Panduan Pengguna</span>
                    <h3>Cara Membaca Hasil</h3>
                </div>

                <ol class="ag-guide-list">
                    <li>
                        <span class="ag-step-dot">1</span>
                        <div>
                            <b>Isi Luas Lahan &amp; Populasi</b>
                            <p>Masukkan luas kebun (Ha) atau klik tombol preset cepat, lalu sesuaikan jumlah pohon per hektare.</p>
                        </div>
                    </li>
                    <li>
                        <span class="ag-step-dot">2</span>
                        <div>
                            <b>Pilih Jenis Pupuk</b>
                            <p>Setiap jenis pupuk (NPK, Urea, KCl, Dolomit) memiliki standar dosis acuan per pohon yang berbeda.</p>
                        </div>
                    </li>
                    <li>
                        <span class="ag-step-dot">3</span>
                        <div>
                            <b>Estimasi Kebutuhan (Sak)</b>
                            <p>Jumlah sak dibulatkan ke atas otomatis agar takaran pemupukan di lapangan tidak kurang.</p>
                        </div>
                    </li>
                    <li>
                        <span class="ag-step-dot">4</span>
                        <div>
                            <b>Rekomendasi Total (kg)</b>
                            <p>Total berat keseluruhan sak yang perlu dibeli, sudah termasuk cadangan susut {{ str_replace('.', ',', (string) $kalk['cadangan']) }}%.</p>
                        </div>
                    </li>
                </ol>

                <div class="ag-guide-tip">
                    <strong>Catatan Agronomi:</strong> Hasil ini merupakan perkiraan awal. Dosis aktual dapat disesuaikan dengan umur tanaman (TBM/TM) dan kondisi tanah.
                </div>

                <a href="{{ route('buyer.katalog', ['kategori' => ['Pupuk']]) }}" class="ag-guide-cta">
                    <span>Cari Pupuk di Katalog</span>
                    <x-buyer.icon name="arrow" :size="16" />
                </a>
            </aside>
        </div>
    @endif
</div>
@endsection