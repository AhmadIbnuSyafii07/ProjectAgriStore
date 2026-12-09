@extends('layouts.layouts_buyer.buyer')

@section('title', 'Checkout Langsung — ' . $product->product_name)

@section('content')
@php
    $rawImg = $product->image_url
        ?? $product->image_path
        ?? $product->image
        ?? $product->gambar
        ?? $product->photo
        ?? $product->foto
        ?? '';

    $gambarUrl = '';
    if (! empty($rawImg)) {
        if (\Illuminate\Support\Str::startsWith($rawImg, ['http://', 'https://', 'data:'])) {
            $gambarUrl = $rawImg;
        } elseif (\Illuminate\Support\Str::startsWith($rawImg, ['storage/', '/storage/'])) {
            $gambarUrl = asset(ltrim($rawImg, '/'));
        } elseif (file_exists(public_path($rawImg))) {
            $gambarUrl = asset(ltrim($rawImg, '/'));
        } else {
            $gambarUrl = asset('storage/' . ltrim($rawImg, '/'));
        }
    }

    $platformNama = $umum['platform'] ?? 'SawitSupply';
    $metodeAktif  = $aturan['metode_pembayaran'] ?? [];
    $metodeKeys   = array_keys($metodeAktif);
    $selectedPay  = old('payment_method', $metodeKeys[0] ?? '');
    $isCodInit    = str_contains(strtoupper((string) $selectedPay), 'COD');
    $isQrisInit   = str_contains(strtoupper((string) $selectedPay), 'QRIS');
@endphp

<div class="ag-co-wrap">
    <div class="ag-det-crumb">
        <a href="{{ route('buyer.beranda') }}">Beranda</a>
        <span>›</span>
        <a href="{{ route('buyer.produk.detail', $product->id) }}">{{ $product->product_name }}</a>
        <span>›</span>
        <span>Checkout Langsung</span>
    </div>

    @if ($errors->any())
        <div class="ag-det-alert error">{{ $errors->first() }}</div>
    @endif
    @if (session('error'))
        <div class="ag-det-alert error">{{ session('error') }}</div>
    @endif

    <div class="ag-co-grid">
        {{-- Kolom Kiri: Ringkasan Produk --}}
        <div class="ag-co-box">
            <h2>Ringkasan Pesanan</h2>

            <div class="ag-co-prod">
                @if ($gambarUrl)
                    <img src="{{ $gambarUrl }}" alt="{{ $product->product_name }}">
                @endif
                <div>
                    <span class="ag-ci-shop">{{ $namaToko }}</span>
                    <h3 style="margin:6px 0 4px; font-size:16px; color:#182219;">{{ $product->product_name }}</h3>
                    <div style="font-size:13.5px; color:#526054;">
                        Rp {{ number_format((float) $product->price, 0, ',', '.') }} × <strong>{{ $qty }} {{ $product->unit ?? 'Pcs' }}</strong>
                    </div>
                </div>
            </div>

            <div class="ag-co-row">
                <span>Subtotal Produk ({{ $qty }} item)</span>
                <strong>Rp {{ number_format($subtotal, 0, ',', '.') }}</strong>
            </div>
            <div class="ag-co-row">
                <span>Biaya Penanganan ({{ rtrim(rtrim(number_format($aturan['persen_biaya'], 2, '.', ''), '0'), '.') }}%)</span>
                <strong>Rp {{ number_format($biayaPenanganan, 0, ',', '.') }}</strong>
            </div>

            <div class="ag-co-total-bar">
                <span>Total Tagihan</span>
                <strong>Rp {{ number_format($total, 0, ',', '.') }}</strong>
            </div>
        </div>

        {{-- Kolom Kanan: Alamat & Metode Pembayaran --}}
        <div class="ag-co-box">
            <h2>Alamat &amp; Pembayaran</h2>

            @if (empty($metodeAktif))
                <div class="ag-det-alert error" style="margin-bottom:0;">
                    Seluruh metode pembayaran sedang dinonaktifkan sementara oleh admin.
                </div>
            @else
                <form method="POST" action="{{ route('buyer.checkout.langsung.proses') }}" enctype="multipart/form-data" id="ag-co-langsung-form">
                    @csrf

                    <div class="ag-co-field">
                        <label for="shipping_address">Alamat Lengkap Pengiriman Kebun / Rumah *</label>
                        <textarea id="shipping_address"
                                  name="shipping_address"
                                  rows="3"
                                  required
                                  placeholder="Masukkan alamat lengkap pengiriman (Desa, Kecamatan, Kabupaten, Patokan)...">{{ old('shipping_address', auth()->user()->address ?? '') }}</textarea>
                    </div>

                    <div class="ag-co-field">
                        <label for="payment_method">Metode Pembayaran *</label>
                        <select id="payment_method" name="payment_method" required>
                            @foreach ($metodeAktif as $val => $label)
                                <option value="{{ $val }}" @selected($selectedPay === $val)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    @if (isset($metodeAktif['Transfer Bank']))
                        <div id="infoTransferLangsung"
                             class="ag-pay-box va"
                             style="{{ (! $isCodInit && ! $isQrisInit) ? '' : 'display:none;' }}">
                            <div class="ag-pay-title">BRI Virtual Account (Rekening Bersama {{ $platformNama }})</div>
                            <div class="ag-va-row">
                                <strong id="noVaLangsung">880120001998827</strong>
                                <button type="button" id="btnSalinVaLangsung" class="ag-copy-btn">Salin</button>
                            </div>
                            <div class="ag-pay-meta">a.n. PT SawitSupply Indonesia · Nominal: <strong>Rp {{ number_format($total, 0, ',', '.') }}</strong></div>
                        </div>
                    @endif

                    @if (isset($metodeAktif['QRIS']))
                        <div id="infoQrisLangsung"
                             class="ag-pay-box qris"
                             style="{{ $isQrisInit ? '' : 'display:none;' }}">
                            <div class="ag-pay-title">Scan QRIS {{ $platformNama }} Official</div>
                            <img id="qrisImgLangsung"
                                 src="https://api.qrserver.com/v1/create-qr-code/?size=170x170&data=SAWIT-SUPPLY-QRIS-{{ (int) $total }}"
                                 alt="QRIS Pembayaran">
                            <div class="ag-pay-meta">Nominal: <strong>Rp {{ number_format($total, 0, ',', '.') }}</strong> · GoPay, OVO, DANA, Mobile Banking</div>
                        </div>
                    @endif

                    @if (isset($metodeAktif['COD / Bayar di Tempat']))
                        <div id="infoCodLangsung"
                             class="ag-pay-box cod"
                             style="{{ $isCodInit ? '' : 'display:none;' }}">
                            Siapkan uang tunai pas sebesar <strong>Rp {{ number_format($total, 0, ',', '.') }}</strong> saat kurir mengantarkan pesanan ke lokasi Anda.
                        </div>
                    @endif

                    <div id="blokBuktiLangsung" class="ag-co-field" style="{{ $isCodInit ? 'display:none;' : '' }}">
                        <label>Upload Bukti Transfer / Screenshot QRIS <small>(Maks. {{ $aturan['batas_konfirmasi'] ?? 24 }} jam setelah pesan)</small></label>
                        <label class="ag-upload-zone" id="ag-upload-zone-langsung">
                            <input type="file" name="proof_file" id="proof_file_langsung" accept="image/*">
                            <span class="ag-uz-badge">Pilih Gambar</span>
                            <span class="ag-uz-name" id="ag-uz-name-langsung">Belum ada file dipilih (JPG/PNG)</span>
                        </label>
                    </div>

                    <button type="submit" class="ag-co-submit">
                        Buat Pesanan Sekarang
                    </button>
                </form>
            @endif
        </div>
    </div>
</div>

<script>
(function () {
    const selectPay = document.getElementById('payment_method');
    if (!selectPay) return;

    const boxTransfer = document.getElementById('infoTransferLangsung');
    const boxQris     = document.getElementById('infoQrisLangsung');
    const boxCod      = document.getElementById('infoCodLangsung');
    const blokBukti   = document.getElementById('blokBuktiLangsung');
    const fileInput   = document.getElementById('proof_file_langsung');
    const fileLabel   = document.getElementById('ag-uz-name-langsung');
    const btnSalin    = document.getElementById('btnSalinVaLangsung');
    const noVaEl      = document.getElementById('noVaLangsung');

    function syncPaymentBoxes() {
        const valUpper = (selectPay.value || '').toUpperCase();
        const isCod    = valUpper.includes('COD');
        const isQris   = valUpper.includes('QRIS');

        if (boxTransfer) boxTransfer.style.display = (!isCod && !isQris) ? '' : 'none';
        if (boxQris)     boxQris.style.display     = isQris ? '' : 'none';
        if (boxCod)      boxCod.style.display      = isCod ? '' : 'none';
        if (blokBukti)   blokBukti.style.display   = isCod ? 'none' : '';
    }

    selectPay.addEventListener('change', syncPaymentBoxes);
    syncPaymentBoxes();

    if (fileInput && fileLabel) {
        fileInput.addEventListener('change', function () {
            fileLabel.textContent = (this.files && this.files.length > 0)
                ? this.files[0].name
                : 'Belum ada file dipilih (JPG/PNG)';
        });
    }

    if (btnSalin && noVaEl) {
        btnSalin.addEventListener('click', function () {
            const vaNum = noVaEl.textContent.trim();
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(vaNum).catch(function () {});
            }
            btnSalin.textContent = 'Tersalin';
            setTimeout(function () {
                btnSalin.textContent = 'Salin';
            }, 1500);
        });
    }
})();
</script>
@endsection