@extends('seller.layout')

@section('title', 'Tambah Produk')

@section('content')
<div class="sp-banner sp-banner-compact">
    <div class="sp-banner-text">
        <span class="sp-kicker">Katalog Baru</span>
        <h1>Tambah Produk</h1>
        <p>Lengkapi detail produk, harga satuan, berat pengiriman, dan foto berkualitas agar menarik minat pembeli.</p>
    </div>
    <a href="{{ route('seller.products.index') }}" class="btn btn-glass">
        &larr; Kembali ke Katalog
    </a>
</div>

<form method="POST" action="{{ route('seller.products.store') }}" enctype="multipart/form-data" class="panel sp-form-card">
    @csrf
    <div class="sp-form-accent-bar"></div>
    <div class="sp-form-body">
        @include('seller.products._form')

        <div id="spImgPreviewBox" class="sp-img-preview-box">
            <img id="spImgPreview" src="" alt="Pratinjau foto produk">
            <div>
                <strong>Pratinjau Foto Produk</strong>
                <span id="spImgFileName">Siap diunggah ke katalog</span>
            </div>
        </div>
    </div>

    <div class="form-actions sp-form-footer">
        <button class="btn btn-primary sp-submit-btn" type="submit">
            <x-seller.icon name="check" :size="17" /> Simpan Produk
        </button>
        <a href="{{ route('seller.products.index') }}" class="btn btn-outline">Batal</a>
    </div>
</form>
@endsection