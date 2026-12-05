@extends('layouts.layouts_admin.admin')

@section('title', 'Kelola Produk')
@section('page_title', 'Kelola Produk')
@section('subtitle', 'Kelola katalog produk perkebunan seluruh vendor.')

@section('content')
@php
    $kartu = [
        ['total',   'Total Produk',     'Semua produk',      'box',   'ps-total',   'M0,32 C25,30 45,22 70,18 C85,15 95,12 100,10'],
        ['aktif',   'Produk Aktif',     'Tampil di toko',    'check', 'ps-aktif',   'M0,34 C30,32 50,26 75,20 C88,16 95,14 100,12'],
        ['menipis', 'Stok Menipis',     'Perlu restock',     'clock', 'ps-menipis', 'M0,35 C35,34 55,28 75,22 C88,18 95,19 100,18'],
        ['draft',   'Draft / Nonaktif', 'Tidak ditampilkan', 'x',     'ps-draft',   'M0,35 C30,35 55,24 75,22 C88,21 95,24 100,25'],
    ];
@endphp

{{-- ============ 4 KARTU RINGKASAN GRADASI + SPARKLINE ============ --}}
<section class="p-stats v3-p-stats">
    @foreach ($kartu as [$key, $label, $subLabel, $icon, $class, $sparkPath])
        <div class="p-stat v3-p-stat {{ $class }}">
            <div class="p-stat-top">
                <span>{{ $label }}</span>
                <span class="p-icon"><x-admin.icon :name="$icon" :size="15" /></span>
            </div>
            <strong>{{ number_format($ringkasan[$key], 0, ',', '.') }}</strong>
            <div class="v3-ps-foot">
                <small>{{ $subLabel }}</small>
                <svg viewBox="0 0 100 40" preserveAspectRatio="none" class="v3-ps-spark">
                    <path d="{{ $sparkPath }} L100,40 L0,40 Z" fill="rgba(255,255,255,.18)"/>
                    <path d="{{ $sparkPath }}" fill="none" stroke="rgba(255,255,255,.88)" stroke-width="2.2" stroke-linecap="round" vector-effect="non-scaling-stroke"/>
                </svg>
            </div>
        </div>
    @endforeach
</section>

{{-- ============ DAFTAR PRODUK ============ --}}
<section class="card v3-card">
    <div class="p-toolbar">
        <h2 class="card-title p-title">Daftar Produk Perkebunan</h2>

        <div class="p-tools">
            <form method="GET" action="{{ route('admin.produk') }}" class="p-tools-form v3-p-form">
                <div class="p-search v3-p-search">
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Pencarian...">
                    <x-admin.icon name="search" :size="14" />
                </div>
                <select name="kategori" class="p-select v3-p-select" onchange="this.form.submit()">
                    <option value="">Semua Kategori</option>
                    @foreach ($kategori as $k)
                        <option value="{{ $k }}" @selected(request('kategori') === $k)>{{ $k }}</option>
                    @endforeach
                </select>
            </form>
            <button type="button" class="btn add lg v3-btn-add"><x-admin.icon name="plus" :size="14" /> Tambah Produk</button>
        </div>
    </div>

    <table class="table tbl-produk">
        <thead>
            <tr>
                <th>Gambar</th>
                <th>Detail Produk</th>
                <th>Kategori</th>
                <th>Penjual / Vendor</th>
                <th>Harga</th>
                <th>Stok</th>
                <th>Status</th>
                <th class="center">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($produk as $p)
                <tr>
                    <td>
                        @if (!empty($p->gambar_url) && !str_contains($p->gambar_url, 'placeholder'))
                            <img class="thumb" src="{{ $p->gambar_url }}" alt="{{ $p->nama_produk }}">
                        @else
                            <div class="v3-prod-thumb"><x-admin.icon name="box" :size="17" /></div>
                        @endif
                    </td>
                    <td>
                        <strong>{{ $p->nama_produk }}</strong>
                        <span class="sub">Kode: {{ $p->kode }}</span>
                    </td>
                    <td>{{ $p->kategori }}</td>
                    <td>{{ $p->vendor }}</td>
                    <td class="td-price">Rp {{ number_format($p->harga, 0, ',', '.') }}</td>
                    <td>
                        @if ($p->stok <= 0)
                            <span class="stok out"><i class="st-dot"></i>0 {{ $p->satuan }}</span>
                        @elseif ($p->stok <= 15)
                            <span class="stok low"><i class="st-dot"></i>{{ $p->stok }} {{ $p->satuan }}</span>
                        @else
                            <span class="stok ok"><i class="st-dot"></i>{{ $p->stok }} {{ $p->satuan }}</span>
                        @endif
                    </td>
                    <td>
                        <span class="pill s-{{ $p->status }}"><i class="st-dot"></i>{{ ucfirst($p->status) }}</span>
                    </td>
                    <td class="center">
                        <div class="v3-p-act">
                            <button type="button" class="btn v3-btn-edit">Edit</button>
                            <button type="button" class="btn v3-btn-del">Hapus</button>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="empty">
                        Belum ada produk. Daftar ini akan terisi otomatis dari produk yang ditambahkan penjual.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="p-foot v3-p-foot">
        <span>Menampilkan {{ $produk->count() }} dari {{ number_format($ringkasan['total'], 0, ',', '.') }} produk</span>
    </div>
</section>
@endsection