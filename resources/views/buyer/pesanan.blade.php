@extends('layouts.layouts_buyer.buyer')
@section('title', 'Pesanan Saya')

@section('content')
<div class="bz-wrap ag-order-page">

    {{-- Banner Header Pesanan --}}
    <div class="ag-cart-banner">
        <div>
            <nav class="ag-kat-crumb" aria-label="Breadcrumb">
                <a href="{{ route('buyer.beranda') }}">Beranda</a>
                <span>/</span>
                <span>Pesanan Saya</span>
            </nav>
            <h1>Pesanan Saya</h1>
            <p>Pantau status pembayaran, proses pengemasan penjual, dan pengiriman paket ke kebun Anda.</p>
        </div>
        <div class="ag-kat-count-box">
            <strong>{{ $orders->count() }}</strong>
            <span>Transaksi</span>
        </div>
    </div>

    @if (session('success') || session('sukses'))
        <div class="ag-alert success">
            <x-buyer.icon name="check" :size="18" />
            <span>{{ session('success') ?? session('sukses') }}</span>
        </div>
    @endif
    @if (session('error'))
        <div class="ag-alert danger">
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @forelse ($orders as $order)
        @php
            $metodeDipilih = $order->payment?->payment_method ?? '';
            $isCodOrder    = str_contains($metodeDipilih, 'COD');
            $metodeNonCod  = collect($aturan['metode_pembayaran'] ?? [])
                ->reject(fn ($label, $val) => str_contains($val, 'COD') || str_contains($label, 'COD'));

            // Pemetaan label bahasa Indonesia
            $labelStatusBayar = match ($order->payment_status) {
                'paid'     => 'Lunas',
                'waiting'  => 'Menunggu Verifikasi',
                'rejected' => 'Bukti Ditolak',
                default    => 'Belum Dibayar',
            };

            $labelStatusOrder = match ($order->order_status) {
                'pending_payment' => 'Menunggu Pembayaran',
                'processing'      => 'Sedang Diproses',
                'shipped'         => 'Dalam Pengiriman',
                'completed'       => 'Selesai',
                'cancelled'       => 'Dibatalkan',
                default           => ucfirst(str_replace('_', ' ', $order->order_status)),
            };

            $namaToko = $namaTokoMap[$order->vendor_id] ?? ($order->vendor->name ?? 'Toko Mitra');
            $namaToko = preg_replace('/^(Toko\s+)+/i', 'Toko ', trim($namaToko));
        @endphp

        <div class="ag-order-card">
            {{-- Header Kartu Pesanan --}}
            <div class="ag-oc-head">
                <div class="ag-oc-meta">
                    <strong class="ag-oc-inv">{{ $order->order_number }}</strong>
                    <span class="ag-ci-shop">{{ $namaToko }}</span>
                    <span class="ag-oc-date">{{ $order->created_at->format('d M Y · H:i') }} WIB</span>
                </div>

                <div class="ag-oc-badges">
                    @if ($isCodOrder)
                        <span class="ag-badge cod">COD (Bayar di Tempat)</span>
                    @else
                        <span class="ag-badge pay-{{ $order->payment_status }}">
                            Pembayaran: {{ $labelStatusBayar }}
                        </span>
                    @endif
                    <span class="ag-badge st-{{ $order->order_status }}">
                        {{ $labelStatusOrder }}
                    </span>
                </div>
            </div>

            {{-- Daftar Produk & Form Ulasan Jika Pesanan Selesai --}}
            <div class="ag-oc-items">
                @foreach ($order->items as $item)
                    <div class="ag-oc-item-block">
                        <div class="ag-oc-item-row">
                            <span>{{ $item->product->product_name ?? 'Produk' }} <b>× {{ $item->quantity }}</b></span>
                            <b>Rp {{ number_format($item->price_at_purchase * $item->quantity, 0, ',', '.') }}</b>
                        </div>

                        @if ($order->order_status === 'completed' && $item->product_id)
                            @php
                                $ulasanSaya = \App\Models\Review::where('order_id', $order->id)
                                    ->where('product_id', $item->product_id)
                                    ->where('user_id', auth()->id())
                                    ->first();
                            @endphp

                            @if ($ulasanSaya)
                                <div class="ag-reviewed-box">
                                    <span class="ag-reviewed-stars">{{ str_repeat('★', $ulasanSaya->rating) }}{{ str_repeat('☆', 5 - $ulasanSaya->rating) }}</span>
                                    <span>Ulasan Anda: <b>"{{ $ulasanSaya->komentar ?: 'Produk sesuai deskripsi.' }}"</b></span>
                                </div>
                            @else
                                <form method="POST" action="{{ route('buyer.pesanan.ulasan', $order->id) }}" class="ag-review-inline-form">
                                    @csrf
                                    <input type="hidden" name="product_id" value="{{ $item->product_id }}">
                                    <select name="rating" required aria-label="Pilih rating bintang">
                                        <option value="5">★★★★★ (5 - Sangat Bagus)</option>
                                        <option value="4">★★★★☆ (4 - Bagus)</option>
                                        <option value="3">★★★☆☆ (3 - Cukup)</option>
                                        <option value="2">★★☆☆☆ (2 - Kurang)</option>
                                        <option value="1">★☆☆☆☆ (1 - Kecewa)</option>
                                    </select>
                                    <input type="text" name="komentar" placeholder="Tulis pengalaman Anda menggunakan produk ini..." maxlength="300">
                                    <button type="submit">Kirim Ulasan</button>
                                </form>
                            @endif
                        @endif
                    </div>
                @endforeach
            </div>

            {{-- Footer Alamat & Total --}}
            <div class="ag-oc-footer">
                <div class="ag-oc-addr">
                    <span>Alamat: <b>{{ $order->shipping_address }}</b></span>
                    @if ($order->tracking_number)
                        <span class="ag-oc-resi">No. Resi: <b>{{ $order->tracking_number }}</b></span>
                    @endif
                </div>
                <div class="ag-oc-total">
                    <small>Total Tagihan</small>
                    <strong>Rp {{ number_format($order->grand_total, 0, ',', '.') }}</strong>
                </div>
            </div>

            {{-- Blok Informasi COD vs Form Pembayaran Transfer/QRIS --}}
            @if ($order->order_status !== 'cancelled')
                @if ($isCodOrder)
                    <div class="ag-oc-cod-box">
                        <x-buyer.icon name="truck" :size="20" />
                        <div>
                            <strong>Pembayaran Tunai di Tempat (COD)</strong>
                            <p>Pesanan diteruskan ke penjual. Siapkan uang tunai pas sebesar <strong>Rp {{ number_format($order->grand_total, 0, ',', '.') }}</strong> saat kurir tiba di lokasi pengiriman.</p>
                        </div>
                    </div>
                @elseif (in_array($order->payment_status, ['unpaid', 'rejected'], true))
                    @php
                        $batasBayar = $order->created_at->copy()->addHours($aturan['batas_konfirmasi'] ?? 24);
                    @endphp
                    <div class="ag-oc-pay-box">
                        <div class="ag-oc-pay-top">
                            <span class="ag-oc-pay-title">
                                {{ $order->payment_status === 'rejected' ? 'Bukti sebelumnya ditolak. Silakan unggah ulang bukti pembayaran:' : 'Selesaikan Pembayaran Anda:' }}
                            </span>
                            <span class="ag-oc-deadline">
                                Batas waktu: {{ $batasBayar->format('d M Y H:i') }} WIB ({{ $aturan['batas_konfirmasi'] ?? 24 }} jam)
                            </span>
                        </div>

                        <p class="ag-oc-pay-desc">
                            Transfer ke <strong>BRI VA: 880120001998827</strong> (a.n. {{ $umum['platform'] }}) atau scan QRIS sebesar <strong>Rp {{ number_format($order->grand_total, 0, ',', '.') }}</strong>.
                        </p>

                        <form method="POST" action="{{ route('buyer.pesanan.bayar', $order->id) }}" enctype="multipart/form-data" class="ag-oc-pay-form">
                            @csrf
                            <select name="payment_method" required>
                                @foreach ($metodeNonCod as $val => $label)
                                    <option value="{{ $val }}" @selected($metodeDipilih === $val)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <input type="file" name="proof_file" accept="image/*" required>
                            <button type="submit" class="ag-qty-save" style="height:38px; padding:0 16px;">
                                Kirim Bukti Pembayaran
                            </button>
                        </form>
                    </div>
                @endif
            @endif

            {{-- Tombol Konfirmasi Pesanan Diterima jika status SHIPPED --}}
            @if ($order->order_status === 'shipped')
                <div class="ag-oc-confirm">
                    <span>Sudah menerima paket dengan baik?</span>
                    <form method="POST" action="{{ route('buyer.pesanan.selesai', $order->id) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="ag-co-submit" style="width:auto; height:38px; padding:0 18px; font-size:13px;">
                            Pesanan Diterima / Selesai
                        </button>
                    </form>
                </div>
            @endif
        </div>
    @empty
        <div class="ag-cart-empty">
            <h3>Belum ada riwayat pesanan</h3>
            <p>Mulai belanja pupuk dan perlengkapan kebun sawit dari penjual terverifikasi.</p>
            <a href="{{ route('buyer.katalog') }}" class="ag-kc-submit" style="display:inline-flex; align-items:center; justify-content:center; width:auto; padding:0 28px; text-decoration:none;">
                Belanja Sekarang
            </a>
        </div>
    @endforelse
</div>
@endsection