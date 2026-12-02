@extends('layouts.layouts_admin.admin')

@section('title', 'Kelola Transaksi')
@section('breadcrumb', 'Dashboard Super Admin / Kelola Transaksi')

@section('content')
@php
    $tren = $ringkasan['tren'];
    $catatanVolume = $tren === null ? 'Belum ada pembanding' : (($tren >= 0 ? '+' : '') . $tren . '% dari bulan lalu');
    $langkah = ['Dipesan', 'Dibayar', 'Diproses', 'Dikirim', 'Selesai'];
@endphp

@if (session('success')) <div class="alert success">{{ session('success') }}</div> @endif
@if (session('error'))   <div class="alert danger">{{ session('error') }}</div> @endif

{{-- ============ 4 KARTU RINGKASAN (nyata) ============ --}}
<section class="p-stats">
    <div class="p-stat kc ts-vol">
        <div class="p-stat-top"><span>Volume Transaksi</span><span class="p-icon"><x-admin.icon name="trend" :size="14" /></span></div>
        <strong>{{ $volumeFmt }}</strong>
        <span class="p-sub">{{ $catatanVolume }}</span>
    </div>
    <div class="p-stat kc ts-wait">
        <div class="p-stat-top"><span>Menunggu Verifikasi</span><span class="p-icon"><x-admin.icon name="clock" :size="14" /></span></div>
        <strong>{{ number_format($ringkasan['verifikasi'], 0, ',', '.') }}</strong>
        <span class="p-sub">Pembayaran perlu dicek</span>
    </div>
    <div class="p-stat kc ts-ship">
        <div class="p-stat-top"><span>Dalam Pengiriman</span><span class="p-icon"><x-admin.icon name="repeat" :size="14" /></span></div>
        <strong>{{ number_format($ringkasan['dikirim'], 0, ',', '.') }}</strong>
        <span class="p-sub">Pesanan</span>
    </div>
    <div class="p-stat kc ts-done">
        <div class="p-stat-top"><span>Transaksi Selesai</span><span class="p-icon"><x-admin.icon name="check" :size="14" /></span></div>
        <strong>{{ number_format($ringkasan['selesai'], 0, ',', '.') }}</strong>
        <span class="p-sub">Pesanan</span>
    </div>
</section>

{{-- ============ DAFTAR TRANSAKSI ============ --}}
<section class="card">
    <div class="p-toolbar">
        <h2 class="p-title">Daftar Transaksi Platform</h2>

        <div class="p-tools">
            <form method="GET" action="{{ route('admin.transaksi') }}" class="p-tools-form">
                @if ($aktif) <input type="hidden" name="status" value="{{ $aktif }}"> @endif
                <div class="p-search">
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari invoice, pembeli, vendor...">
                    <x-admin.icon name="search" :size="14" />
                </div>
            </form>
            <a href="{{ route('admin.transaksi.export', request()->query()) }}" class="btn add lg">
                <x-admin.icon name="download" :size="14" /> Unduh Laporan
            </a>
        </div>
    </div>

    {{-- Tab status --}}
    <nav class="tx-tabs">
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
                        <span class="sub dark">{{ $t->tanggal }}{{ $t->jam ? ', ' . $t->jam : '' }}</span>
                    </td>
                    <td>
                        <div class="u-user">
                            <span class="avatar-sm sq initial">{{ strtoupper(mb_substr($t->pembeli, 0, 1)) }}</span>
                            <div>
                                <strong>{{ $t->pembeli }}</strong>
                                <span class="sub">{{ $t->pembeli_email }}</span>
                            </div>
                        </div>
                    </td>
                    <td><span class="chip">{{ $t->vendor }}</span></td>
                    <td>
                        <strong>Rp {{ number_format($t->total, 0, ',', '.') }}</strong>
                        <span class="sub dark">({{ $t->metode }})</span>
                    </td>
                    <td><span class="st {{ $t->css }}">{{ $t->label }}</span></td>
                    <td class="center">
                        <div class="ab-group">
                            <button type="button" class="btn-o" data-dlg="trx-{{ $t->id }}">Detail</button>

                            @if ($t->bisa_verifikasi || $t->bisa_batal)
                                <details class="tx-more">
                                    <summary class="btn-o sq" aria-label="Tindakan lain"><x-admin.icon name="dots" :size="14" /></summary>
                                    <div class="tx-menu">
                                        @include('admin.transaksi.partials.aksi', ['t' => $t])
                                    </div>
                                </details>
                            @endif
                        </div>

                        {{-- ===== Modal detail ===== --}}
                        <dialog id="trx-{{ $t->id }}" class="detail-dialog tx-dialog">
                            <div class="tx-dhead">
                                <div><small>No. Invoice</small><h3>{{ $t->invoice }}</h3></div>
                                <span class="st {{ $t->css }}">{{ $t->label }}</span>
                            </div>

                            @if ($t->status === 'batal')
                                <div class="tx-cancel">Pesanan ini dibatalkan.</div>
                            @else
                                <ol class="tx-steps">
                                    @foreach ($langkah as $i => $nama)
                                        <li class="{{ $i <= $t->langkah ? 'done' : '' }}">
                                            <i>@if ($i <= $t->langkah)<x-admin.icon name="check" :size="12" />@else{{ $i + 1 }}@endif</i>
                                            <span>{{ $nama }}</span>
                                        </li>
                                    @endforeach
                                </ol>
                            @endif

                            <dl class="tx-info">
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

                            <div class="tx-sum">
                                <div><span>Subtotal produk</span><b>Rp {{ number_format($t->subtotal, 0, ',', '.') }}</b></div>
                                @if ($t->ongkir > 0)
                                    <div><span>Ongkos kirim</span><b>Rp {{ number_format($t->ongkir, 0, ',', '.') }}</b></div>
                                @endif
                                <div class="total"><span>Total tagihan</span><b>Rp {{ number_format($t->total, 0, ',', '.') }}</b></div>
                            </div>

                            <div class="tx-foot">
                                @include('admin.transaksi.partials.aksi', ['t' => $t])
                                <button type="button" class="btn-o" data-close>Tutup</button>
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

    <div class="p-foot">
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
    // tutup menu "..." saat klik di luar
    document.addEventListener('click', function (e) {
        document.querySelectorAll('.tx-more[open]').forEach(function (d) {
            if (!d.contains(e.target)) d.removeAttribute('open');
        });
    });
})();
</script>
@endsection