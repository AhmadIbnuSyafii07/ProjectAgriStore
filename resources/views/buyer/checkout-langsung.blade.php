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
                <span>Biaya Penanganan ({{ $aturan['persen_biaya'] }}%)</span>
                <strong>Rp {{ number_format($biayaPenanganan, 0, ',', '.') }}</strong>
            </div>

            <div class="ag-co-total-bar">
                <span>Total Tagihan</span>
                <strong>Rp {{ number_format($total, 0, ',', '.') }}</strong>
            </div>
        </div>

        {{-- Kolom Kanan: Alamat & Metode Pembayaran --}}
        <div class="ag-co-box">
            <h2>Alamat & Pembayaran</h2>

            <form method="POST" action="{{ route('buyer.checkout.langsung.proses') }}" enctype="multipart/form-data">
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
                        @foreach ($aturan['metode_pembayaran'] as $val => $label)
                            <option value="{{ $val }}" @selected(old('payment_method') === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div style="background:#fff9eb; border:1px solid #f3d999; border-radius:12px; padding:12px 14px; margin-bottom:16px; font-size:13px; color:#6b4411;">
                    <strong>Rekening Bersama SawitSupply (BRI VA):</strong> <code>880120001998827</code><br>
                    Nominal Transfer: <strong>Rp {{ number_format($total, 0, ',', '.') }}</strong> (abaikan jika memilih COD).
                </div>

                <div class="ag-co-field">
                    <label for="proof_file">Upload Bukti Transfer / Screenshot QRIS (Opsional jika COD)</label>
                    <input type="file" id="proof_file" name="proof_file" accept="image/*">
                </div>

                <button type="submit" class="ag-co-submit">
                    Buat Pesanan Sekarang
                </button>
            </form>
        </div>
    </div>
</div>
@endsection