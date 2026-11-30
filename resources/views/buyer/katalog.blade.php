@extends('layouts.layouts_buyer.buyer')

@section('title', 'Katalog')

@section('content')
<div class="bz-wrap">
    <div class="bz-crumb"><a href="{{ route('buyer.beranda') }}">Beranda</a> / <span>Katalog</span></div>
    <div class="bz-page-head">
        <h1>Katalog Produk</h1>
        <span>{{ $produk->count() }} produk</span>
    </div>

    @if ($contoh)
        <div class="bz-sample">Mode contoh: produk di bawah hanya contoh tampilan. <a href="{{ route('buyer.katalog') }}">Matikan</a></div>
    @endif

    <div class="bz-layout">

        {{-- ---------- FILTER ---------- --}}
        <aside>
            <form method="GET" action="{{ route('buyer.katalog') }}" class="bz-panel bz-filter" id="bz-filter">
                @if ($contoh) <input type="hidden" name="contoh" value="1"> @endif
                @if (request('q')) <input type="hidden" name="q" value="{{ request('q') }}"> @endif

                <h3><x-buyer.icon name="filter" :size="16" /> Filter</h3>

                <div class="grp">
                    <b>Range Harga</b>
                    <div class="bz-range">
                        <div class="bz-range-track"></div>
                        <div class="bz-range-fill" id="rg-fill"></div>
                        <input type="range" name="min" id="rg-min" min="0" max="1000000" step="5000" value="{{ $min }}">
                        <input type="range" name="max" id="rg-max" min="0" max="1000000" step="5000" value="{{ $max }}">
                    </div>
                    <div class="bz-range-lbl"><span id="rg-min-l"></span><span id="rg-max-l"></span></div>
                </div>

                <div class="grp">
                    <b>Kategori</b>
                    @foreach ($kategori as $nama => $ikon)
                        <label class="bz-check">
                            <input type="checkbox" name="kategori[]" value="{{ $nama }}" @checked(in_array($nama, (array) request('kategori'), true))>
                            <span>{{ $nama }}</span>
                        </label>
                    @endforeach
                </div>

                <button type="submit" class="bz-btn dark block">Terapkan Filter</button>
                <a href="{{ route('buyer.katalog', $contoh ? ['contoh' => 1] : []) }}" class="bz-reset">Reset</a>
            </form>
        </aside>

        {{-- ---------- PRODUK ---------- --}}
        <section>
            <form method="GET" action="{{ route('buyer.katalog') }}" class="bz-sortbar">
                @if ($contoh) <input type="hidden" name="contoh" value="1"> @endif
                @foreach ((array) request('kategori') as $k) <input type="hidden" name="kategori[]" value="{{ $k }}"> @endforeach
                <input type="hidden" name="min" value="{{ $min }}"><input type="hidden" name="max" value="{{ $max }}">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari di katalog...">
                <select name="urut" onchange="this.form.submit()">
                    <option value="terlaris" @selected($urut === 'terlaris')>Terlaris</option>
                    <option value="terbaru" @selected($urut === 'terbaru')>Terbaru</option>
                    <option value="harga_asc" @selected($urut === 'harga_asc')>Harga terendah</option>
                    <option value="harga_desc" @selected($urut === 'harga_desc')>Harga tertinggi</option>
                </select>
            </form>

            <div class="bz-grid cols-3">
                @forelse ($produk as $p)
                    @include('buyer.partials.kartu-produk', ['p' => $p])
                @empty
                    @for ($i = 0; $i < 3; $i++)
                        <div class="bz-pcard ghost"><div class="bz-pimg"></div><div class="bz-pbody"><span class="gl w80"></span><span class="gl w55"></span><span class="gl w40"></span></div></div>
                    @endfor
                @endforelse
            </div>
            @if ($produk->isEmpty())
                <p class="bz-empty-note">Belum ada produk yang cocok. Produk muncul otomatis saat penjual menambahkannya.
                    <a href="{{ route('buyer.katalog', ['contoh' => 1]) }}">Lihat tampilan dengan data contoh</a></p>
            @endif
        </section>

        {{-- ---------- KANAN: KALKULATOR, KERANJANG, PESANAN ---------- --}}
        <aside class="bz-rail">
            @if ($umum['kalkulator'])
                @include('buyer.partials.kalkulator', ['kalk' => $kalk, 'mode' => 'rail'])
            @endif

            <div class="bz-panel">
                <h3><x-buyer.icon name="cart" :size="16" /> Keranjang (0)</h3>
                <p class="bz-mini-empty">Keranjang masih kosong. Produk yang kamu tambahkan tampil di sini.</p>
            </div>

            <div class="bz-panel">
                <h3><x-buyer.icon name="truck" :size="16" /> Pesanan</h3>
                <p class="bz-mini-empty">Belum ada pesanan. Pesanan terbaru dan statusnya tampil di sini.</p>
            </div>
        </aside>
    </div>
</div>

<script>
(function () {
    var mn = document.getElementById('rg-min'), mx = document.getElementById('rg-max');
    var lmn = document.getElementById('rg-min-l'), lmx = document.getElementById('rg-max-l'), fill = document.getElementById('rg-fill');
    var rp = function (v) { return 'Rp ' + Number(v).toLocaleString('id-ID'); };
    function sync(src) {
        var a = +mn.value, b = +mx.value;
        if (a > b) { if (src === mn) { mn.value = b; a = b; } else { mx.value = a; b = a; } }
        var top = +mn.max;
        fill.style.left = (a / top * 100) + '%';
        fill.style.width = ((b - a) / top * 100) + '%';
        lmn.textContent = rp(a); lmx.textContent = rp(b);
    }
    mn.addEventListener('input', function () { sync(mn); });
    mx.addEventListener('input', function () { sync(mx); });
    sync();
})();
</script>
@endsection
