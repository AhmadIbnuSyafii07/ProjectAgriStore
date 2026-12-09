@extends('layouts.layouts_buyer.buyer')

@section('title', 'Keranjang Belanja')

@section('content')
<div class="bz-wrap ag-cart-page">

    {{-- ============ BANNER HEADER KERANJANG ============ --}}
    <div class="ag-cart-banner">
        <div>
            <nav class="ag-kat-crumb" aria-label="Breadcrumb">
                <a href="{{ route('buyer.beranda') }}">Beranda</a>
                <span>/</span>
                <span>Keranjang Belanja</span>
            </nav>
            <h1>Keranjang Belanja</h1>
            <p>Centang produk yang ingin Anda bayar sekarang. Produk yang tidak dicentang akan tetap tersimpan di keranjang.</p>
        </div>
        @if (! empty($items))
            <div class="ag-kat-count-box">
                <strong>{{ collect($items)->sum('qty') }}</strong>
                <span>Total Item</span>
            </div>
        @endif
    </div>

    @if (session('success'))
        <div class="ag-alert success">
            <x-buyer.icon name="check" :size="18" />
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if (session('error'))
        <div class="ag-alert danger">
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if (empty($items))
        <div class="ag-cart-empty">
            <div class="ag-empty-icon">
                <x-buyer.icon name="cart" :size="36" />
            </div>
            <h3>Keranjang belanja Anda masih kosong</h3>
            <p>Jelajahi berbagai pilihan pupuk, alat panen, dan perlengkapan kebun sawit dari penjual terverifikasi.</p>
            <a href="{{ route('buyer.katalog') }}" class="ag-kc-submit" style="display:inline-flex; align-items:center; justify-content:center; width:auto; padding:0 28px; text-decoration:none;">
                Mulai Belanja di Katalog
            </a>
        </div>
    @else
        @php
            $memenuhiMinimal = $subtotalBelanja >= $aturan['min_transaksi'];
            $kurangMinimal   = max(0, $aturan['min_transaksi'] - $subtotalBelanja);
            $metodeAktif     = $aturan['metode_pembayaran'];
        @endphp

        <div class="ag-cart-layout"
             id="ag-cart-app"
             data-fee-pct="{{ $aturan['persen_biaya'] }}"
             data-min-tx="{{ $aturan['min_transaksi'] }}"
             data-platform="{{ $umum['platform'] }}">

            {{-- ============ KOLOM KIRI: DAFTAR ITEM ============ --}}
            <div class="ag-cart-list" id="ag-cart-list">
                <div class="ag-cart-list-head">
                    <label class="ag-check-all">
                        <input type="checkbox" id="ag-select-all" checked>
                        <span class="ag-cbox"></span>
                        <span>Pilih Semua (<b id="ag-selected-count">{{ count($items) }}</b>/{{ count($items) }} produk)</span>
                    </label>
                    <a href="{{ route('buyer.katalog') }}">+ Tambah produk lain</a>
                </div>

                @foreach ($items as $row)
                    @php
                        $p = $row['product'];
                        $subtotalItem = $p->price * $row['qty'];
                    @endphp
                    <div class="ag-cart-item is-selected" data-item-id="{{ $p->id }}" data-subtotal="{{ $subtotalItem }}">
                        <div class="ag-ci-main">
                            {{-- Checkbox Pilih Produk --}}
                            <label class="ag-item-check" title="Pilih produk ini untuk dibayar">
                                <input type="checkbox" class="ag-item-cb" value="{{ $p->id }}" checked>
                                <span class="ag-cbox"></span>
                            </label>

                            <div class="ag-ci-thumb">
                                @if ($p->image_url)
                                    <img src="{{ $p->image_url }}" alt="{{ $p->product_name }}">
                                @else
                                    <x-buyer.icon :name="$row['ikon']" :size="32" />
                                @endif
                            </div>

                            <div class="ag-ci-info">
                                <span class="ag-ci-shop">{{ $row['toko'] }}</span>
                                <h4>{{ $p->product_name }}</h4>
                                <div class="ag-ci-meta">
                                    <span class="ag-ci-unit">Rp {{ number_format($p->price, 0, ',', '.') }} / unit</span>
                                    <span class="ag-ci-stock">Sisa stok: {{ $p->stock }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="ag-ci-actions">
                            <div class="ag-ci-subtotal">
                                <small>Subtotal</small>
                                <b>Rp {{ number_format($subtotalItem, 0, ',', '.') }}</b>
                            </div>

                            <div class="ag-ci-controls">
                                <form method="POST" action="{{ route('buyer.keranjang.ubah', $p->id) }}" class="ag-qty-form">
                                    @csrf
                                    @method('PATCH')
                                    <div class="ag-qty-stepper">
                                        <button type="button" class="ag-qty-btn" data-step="-1" aria-label="Kurangi jumlah">−</button>
                                        <input type="number" name="qty" value="{{ $row['qty'] }}" min="1" max="{{ $p->stock }}" class="ag-qty-input">
                                        <button type="button" class="ag-qty-btn" data-step="1" aria-label="Tambah jumlah">+</button>
                                    </div>
                                    <button type="submit" class="ag-qty-save">Ubah</button>
                                </form>

                                <form method="POST" action="{{ route('buyer.keranjang.hapus', $p->id) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="ag-ci-del" title="Hapus produk">Hapus</button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- ============ KOLOM KANAN: RINGKASAN & CHECKOUT ============ --}}
            <aside class="ag-checkout-card">
                <div class="ag-co-head">
                    <span class="ag-guide-tag">Pembayaran Aman</span>
                    <h3>Ringkasan &amp; Checkout</h3>
                </div>

                <div class="ag-co-summary">
                    <div class="ag-co-row">
                        <span>Subtotal (<span id="co-item-qty">{{ count($items) }}</span> produk dipilih)</span>
                        <b id="co-subtotal">Rp {{ number_format($subtotalBelanja, 0, ',', '.') }}</b>
                    </div>
                    <div class="ag-co-row">
                        <span>Biaya Penanganan ({{ rtrim(rtrim(number_format($aturan['persen_biaya'], 2, '.', ''), '0'), '.') }}%)</span>
                        <b id="co-fee">Rp {{ number_format($biayaPenanganan, 0, ',', '.') }}</b>
                    </div>
                </div>

                <div class="ag-co-total-box">
                    <span>Total Tagihan</span>
                    <strong id="co-total">Rp {{ number_format($total, 0, ',', '.') }}</strong>
                </div>

                <div id="co-warn-box" class="ag-co-warn" style="{{ $memenuhiMinimal ? 'display:none;' : '' }}">
                    Minimal belanja di {{ $umum['platform'] }} adalah <strong>Rp {{ number_format($aturan['min_transaksi'], 0, ',', '.') }}</strong>.
                    Tambahkan produk senilai <strong id="co-kurang-text">Rp {{ number_format($kurangMinimal, 0, ',', '.') }}</strong> lagi untuk melanjutkan checkout.
                </div>

                <div id="co-empty-select-box" class="ag-co-warn" style="display:none;">
                    Pilih minimal <strong>1 produk</strong> di sebelah kiri untuk melanjutkan proses checkout.
                </div>

                @auth
                    @if (empty($metodeAktif))
                        <div class="ag-alert danger" style="margin-bottom:0;">
                            Seluruh metode pembayaran sedang dinonaktifkan sementara oleh admin.
                        </div>
                    @else
                        <form method="POST" action="{{ route('buyer.checkout') }}" enctype="multipart/form-data" class="ag-co-form" id="ag-checkout-form">
                            @csrf
                            {{-- Wadah input hidden ID produk yang dicentang --}}
                            <div id="ag-selected-inputs">
                                @foreach ($items as $row)
                                    <input type="hidden" name="selected_ids[]" value="{{ $row['product']->id }}">
                                @endforeach
                            </div>

                            <div class="ag-co-field">
                                <label for="shipping_address">Alamat Pengiriman Kebun / Rumah *</label>
                                <textarea id="shipping_address" name="shipping_address" rows="3" required placeholder="Masukkan alamat lengkap pengiriman (Desa, Kecamatan, Kabupaten, Patokan)...">{{ old('shipping_address') }}</textarea>
                            </div>

                            <div class="ag-co-field">
                                <label for="metodeBayar">Metode Pembayaran *</label>
                                <select id="metodeBayar" name="payment_method" required>
                                    @foreach ($metodeAktif as $val => $label)
                                        <option value="{{ $val }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            @if (isset($metodeAktif['Transfer Bank']))
                                <div id="infoTransfer" class="ag-pay-box va">
                                    <div class="ag-pay-title">BRI Virtual Account (Rekening Bersama {{ $umum['platform'] }})</div>
                                    <div class="ag-va-row">
                                        <strong id="noVaText">880120001998827</strong>
                                        <button type="button" id="btnSalinVa" class="ag-copy-btn">Salin</button>
                                    </div>
                                    <div class="ag-pay-meta">a.n. PT SawitSupply Indonesia · Nominal: <strong class="js-dynamic-total">Rp {{ number_format($total, 0, ',', '.') }}</strong></div>
                                </div>
                            @endif

                            @if (isset($metodeAktif['QRIS']))
                                <div id="infoQris" class="ag-pay-box qris" style="display:none;">
                                    <div class="ag-pay-title">Scan QRIS {{ $umum['platform'] }} Official</div>
                                    <img id="qrisImg" src="https://api.qrserver.com/v1/create-qr-code/?size=170x170&data=SAWIT-SUPPLY-QRIS-{{ (int)$total }}"
                                         alt="QRIS Pembayaran">
                                    <div class="ag-pay-meta">Nominal: <strong class="js-dynamic-total">Rp {{ number_format($total, 0, ',', '.') }}</strong> · GoPay, OVO, DANA, Mobile Banking</div>
                                </div>
                            @endif

                            @if (isset($metodeAktif['COD / Bayar di Tempat']))
                                <div id="infoCod" class="ag-pay-box cod" style="display:none;">
                                    Siapkan uang tunai pas sebesar <strong class="js-dynamic-total">Rp {{ number_format($total, 0, ',', '.') }}</strong> saat kurir mengantarkan pesanan ke lokasi Anda.
                                </div>
                            @endif

                            <div id="blokBukti" class="ag-co-field">
                                <label>Upload Bukti Transfer / Screenshot QRIS <small>(Maks. {{ $aturan['batas_konfirmasi'] }} jam setelah pesan)</small></label>
                                <label class="ag-upload-zone" id="ag-upload-zone">
                                    <input type="file" name="proof_file" id="proof_file" accept="image/*">
                                    <span class="ag-uz-badge">Pilih Gambar</span>
                                    <span class="ag-uz-name" id="ag-uz-name">Belum ada file dipilih (JPG/PNG)</span>
                                </label>
                            </div>

                            <button type="submit" id="btnCheckoutSubmit" @disabled(! $memenuhiMinimal) class="ag-co-submit">
                                Buat Pesanan Sekarang ({{ count($items) }})
                            </button>
                        </form>
                    @endif
                @else
                    <p style="font-size:13.5px; color:#6b665c; margin-bottom:14px;">Silakan masuk ke akun pembeli terlebih dahulu untuk menyelesaikan pesanan.</p>
                    <a href="{{ route('login') }}" class="ag-co-submit" style="display:flex; align-items:center; justify-content:center; text-decoration:none;">
                        Masuk untuk Checkout
                    </a>
                @endauth
            </aside>
        </div>
    @endif
</div>
@endsection