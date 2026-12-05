@extends('layouts.layouts_admin.admin')

@section('title', 'Kelola Transaksi')
@section('page_title', 'Kelola Transaksi')
@section('subtitle', 'Pantau seluruh pesanan dan pembayaran di platform.')

@section('content')
@php
    $tren = $ringkasan['tren'];
    $catatanVolume = $tren === null ? 'Belum ada pembanding' : (($tren >= 0 ? '+' : '') . $tren . '% dari bulan lalu');
    $langkah = ['Dipesan', 'Dibayar', 'Diproses', 'Dikirim', 'Selesai'];

    $kartu = [
        ['Volume Transaksi',    $volumeFmt,                                              $catatanVolume,          'trend',  'ts-vol',  'M0,32 C25,30 45,22 70,18 C85,15 95,12 100,10'],
        ['Menunggu Verifikasi', number_format($ringkasan['verifikasi'], 0, ',', '.'),    'Pembayaran perlu dicek', 'clock',  'ts-wait', 'M0,34 C30,32 50,26 75,20 C88,16 95,14 100,12'],
        ['Dalam Pengiriman',    number_format($ringkasan['dikirim'], 0, ',', '.'),       'Pesanan',                'repeat', 'ts-ship', 'M0,35 C35,34 55,28 75,22 C88,18 95,19 100,18'],
        ['Transaksi Selesai',   number_format($ringkasan['selesai'], 0, ',', '.'),       'Pesanan',                'check',  'ts-done', 'M0,35 C30,35 55,24 75,22 C88,21 95,24 100,25'],
    ];
    $avColors = ['av-3', 'av-2', 'av-4', 'av-1', 'av-5'];
@endphp

@if (session('success')) <div class="alert success">{{ session('success') }}</div> @endif
@if (session('error'))   <div class="alert danger">{{ session('error') }}</div> @endif

{{-- ============ 4 KARTU RINGKASAN GRADASI + SPARKLINE ============ --}}
<section class="p-stats v3-p-stats">
    @foreach ($kartu as [$label, $val, $catatan, $icon, $class, $sparkPath])
        <div class="p-stat v3-p-stat {{ $class }}">
            <div class="p-stat-top">
                <span>{{ $label }}</span>
                <span class="p-icon"><x-admin.icon :name="$icon" :size="15" /></span>
            </div>
            <strong>{{ $val }}</strong>
            <div class="v3-ps-foot">
                <small>{{ $catatan }}</small>
                <svg viewBox="0 0 100 40" preserveAspectRatio="none" class="v3-ps-spark">
                    <path d="{{ $sparkPath }} L100,40 L0,40 Z" fill="rgba(255,255,255,.18)"/>
                    <path d="{{ $sparkPath }}" fill="none" stroke="rgba(255,255,255,.88)" stroke-width="2.2" stroke-linecap="round" vector-effect="non-scaling-stroke"/>
                </svg>
            </div>
        </div>
    @endforeach
</section>

{{-- ============ DAFTAR TRANSAKSI ============ --}}
<section class="card v3-card">
    <div class="p-toolbar">
        <h2 class="card-title p-title">Daftar Transaksi Platform</h2>

        <div class="p-tools">
            <form method="GET" action="{{ route('admin.transaksi') }}" class="p-tools-form v3-p-form">
                @if ($aktif) <input type="hidden" name="status" value="{{ $aktif }}"> @endif
                <div class="p-search v3-p-search">
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari invoice, pembeli...">
                    <x-admin.icon name="search" :size="14" />
                </div>
            </form>
            <a href="{{ route('admin.transaksi.export', request()->query()) }}" class="btn add lg v3-btn-add">
                <x-admin.icon name="download" :size="14" /> Unduh Laporan
            </a>
        </div>
    </div>

    {{-- Tab status --}}
    <nav class="tx-tabs v3-tx-tabs">
        <a href="{{ route('admin.transaksi', array_filter(['q' => request('q')])) }}" class="{{ $aktif === '' ? 'on' : '' }}">
            Semua <b>{{ $hitung['semua'] }}</b>
        </a>
        @foreach ($tabs as $kunci => $label)
            <a href="{{ route('admin.transaksi', array_filter(['status' => $kunci, 'q' => request('q')])) }}"
               class="{{ $aktif === $kunci ? 'on' : '' }} {{ $kunci === 'verifikasi' && $hitung[$kunci] > 0 ? 'urgent' : '' }}">
                {{ $label }} <b>{{ $hitung[$kunci] }}</b>
            </a>
        @endforeach
    </nav>

    <table class="table tbl-produk tbl-transaksi">
        <thead>
            <tr>
                <th>No. Invoice &amp; Tanggal</th>
                <th>Pembeli</th>
                <th>Penjual / Vendor</th>
                <th>Total Tagihan</th>
                <th>Status</th>
                <th class="center">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($transaksi as $t)
                <tr class="{{ $t->bisa_verifikasi ? 'tx-row-alert' : '' }}">
                    <td>
                        <strong>{{ $t->invoice }}</strong>
                        <span class="sub">{{ $t->tanggal }}{{ $t->jam ? ', ' . $t->jam : '' }}</span>
                    </td>
                    <td>
                        <div class="u-user">
                            <span class="avatar-sm initial {{ $avColors[$loop->index % count($avColors)] }}">
                                {{ strtoupper(mb_substr($t->pembeli, 0, 1)) }}
                            </span>
                            <div>
                                <strong>{{ $t->pembeli }}</strong>
                                <span class="sub">{{ $t->pembeli_email }}</span>
                            </div>
                        </div>
                    </td>
                    <td><span class="chip v3-chip"><i class="st-dot"></i>{{ $t->vendor }}</span></td>
                    <td>
                        <strong>Rp {{ number_format($t->total, 0, ',', '.') }}</strong>
                        <span class="sub">({{ $t->metode }})</span>
                    </td>
                    <td><span class="st {{ $t->css }}"><i class="st-dot"></i>{{ $t->label }}</span></td>
                    <td class="center">
                        <div class="ab-group">
                            <button type="button" class="btn-o v3-btn-o" data-dlg="trx-{{ $t->id }}">Detail</button>

                            @if ($t->bisa_verifikasi || $t->bisa_batal)
                                <details class="tx-more">
                                    <summary class="btn-o sq v3-btn-o" aria-label="Tindakan lain"><x-admin.icon name="dots" :size="14" /></summary>
                                    <div class="tx-menu v3-tx-menu">
                                        @include('admin.transaksi.partials.aksi', ['t' => $t])
                                    </div>
                                </details>
                            @endif
                        </div>

                        {{-- ===== Modal detail ===== --}}
                        <dialog id="trx-{{ $t->id }}" class="detail-dialog v3-dialog tx-dialog">
                            <div class="tx-dhead">
                                <div><small>No. Invoice</small><h3>{{ $t->invoice }}</h3></div>
                                <span class="st {{ $t->css }}"><i class="st-dot"></i>{{ $t->label }}</span>
                            </div>

                            @if ($t->status === 'batal')
                                <div class="tx-cancel v3-tx-cancel">Pesanan ini dibatalkan.</div>
                            @else
                                <ol class="tx-steps v3-tx-steps">
                                    @foreach ($langkah as $i => $nama)
                                        <li class="{{ $i <= $t->langkah ? 'done' : '' }}">
                                            <i>@if ($i <= $t->langkah)<x-admin.icon name="check" :size="12" />@else{{ $i + 1 }}@endif</i>
                                            <span>{{ $nama }}</span>
                                        </li>
                                    @endforeach
                                </ol>
                            @endif

                            <dl class="tx-info v3-tx-info">
                                <dt>Pembeli</dt><dd>{{ $t->pembeli }}<small>{{ $t->pembeli_email }}</small></dd>
                                <dt>Vendor</dt><dd>{{ $t->vendor }}</dd>
                                <dt>Tanggal Pesan</dt><dd>{{ $t->tanggal }}{{ $t->jam ? ', ' . $t->jam : '' }}</dd>
                                <dt>Metode Bayar</dt><dd>{{ $t->metode }}@if ($t->tgl_bayar)<small>Dibayar {{ $t->tgl_bayar }}</small>@endif</dd>
                                <dt>Bukti Bayar</dt>
                                <dd>@if ($t->bukti)<a href="{{ $t->bukti }}" target="_blank" rel="noopener" class="dash-link">Lihat bukti pembayaran</a>@else - @endif</dd>
                                <dt>No. Resi</dt><dd>{{ $t->resi }}</dd>
                                @if ($t->alamat)
                                    <dt>Alamat Kirim</dt><dd>{{ $t->alamat }}</dd>
                                @endif
                            </dl>

                            <table class="table compact tx-items">
                                <thead><tr><th>Produk</th><th class="center">Jml</th><th>Harga</th><th>Subtotal</th></tr></thead>
                                <tbody>
                                    @forelse ($t->items as $it)
                                        <tr>
                                            <td>{{ $it['nama'] }}</td>
                                            <td class="center">{{ $it['qty'] }}{{ $it['unit'] ? ' ' . $it['unit'] : '' }}</td>
                                            <td>Rp {{ number_format($it['harga'], 0, ',', '.') }}</td>
                                            <td>Rp {{ number_format($it['sub'], 0, ',', '.') }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4" class="empty">Rincian produk tidak ditemukan.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>

                            <div class="tx-sum v3-tx-sum">
                                <div><span>Subtotal produk</span><b>Rp {{ number_format($t->subtotal, 0, ',', '.') }}</b></div>
                                @if ($t->ongkir > 0)
                                    <div><span>Ongkos kirim</span><b>Rp {{ number_format($t->ongkir, 0, ',', '.') }}</b></div>
                                @endif
                                <div class="total"><span>Total tagihan</span><b>Rp {{ number_format($t->total, 0, ',', '.') }}</b></div>
                            </div>

                            <div class="tx-foot v3-tx-foot">
                                @include('admin.transaksi.partials.aksi', ['t' => $t])
                                <button type="button" class="btn-o v3-btn-o" data-close>Tutup</button>
                            </div>
                        </dialog>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="empty">
                        @if (request()->hasAny(['q', 'status']))
                            Tidak ada transaksi yang cocok dengan filter ini.
                        @else
                            Belum ada transaksi. Daftar ini terisi otomatis saat pembeli membuat pesanan.
                        @endif
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="p-foot v3-p-foot">
        <span>Menampilkan {{ $transaksi->firstItem() ?? 0 }}-{{ $transaksi->lastItem() ?? 0 }} dari {{ number_format($transaksi->total(), 0, ',', '.') }} transaksi</span>
        {{ $transaksi->links('pagination::bootstrap-4') }}
    </div>
</section>

<script>
(function () {
    document.querySelectorAll('[data-dlg]').forEach(function (b) {
        b.addEventListener('click', function () { document.getElementById(b.dataset.dlg).showModal(); });
    });
    document.querySelectorAll('[data-close]').forEach(function (b) {
        b.addEventListener('click', function () { b.closest('dialog').close(); });
    });
    document.addEventListener('click', function (e) {
        document.querySelectorAll('.tx-more[open]').forEach(function (d) {
            if (!d.contains(e.target)) d.removeAttribute('open');
        });
    });
})();
</script>
@endsection