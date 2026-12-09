@extends('seller.layout')

@section('title', 'Profil Toko')

@section('content')
@php
    $namaTokoVal = old('nama_toko', $toko->nama_toko ?? $user->name);
    $wilayahVal  = old('wilayah', $toko->wilayah ?? '');
    $initialShop = strtoupper(mb_substr($namaTokoVal, 0, 1));
@endphp

<div class="sp-banner">
    <div class="sp-banner-text">
        <span class="sp-kicker">Pengaturan Akun &amp; Toko</span>
        <h1>Profil Toko</h1>
        <p>Kelola identitas toko, foto profil, alamat operasional, dan keamanan akun penjual Anda.</p>
    </div>
    <a href="{{ route('seller.dashboard') }}" class="btn btn-glass">
        &larr; Kembali ke Dashboard
    </a>
</div>

<form method="POST" action="{{ route('seller.profile.update') }}" enctype="multipart/form-data" class="pf-layout">
    @csrf
    @method('PUT')

    {{-- Kartu Identitas & Unggah Foto Profil Toko (Kiri) --}}
    <aside class="panel pf-side-card">
        <div class="pf-cover"></div>
        <div class="pf-avatar-wrap">
            @if ($fotoUrl)
                <img id="pfAvatarPreview" src="{{ $fotoUrl }}" alt="{{ $namaTokoVal }}" class="pf-avatar-photo">
                <div id="pfAvatarFallback" class="pf-avatar-fallback" style="display:none;">{{ $initialShop }}</div>
            @else
                <img id="pfAvatarPreview" src="" alt="{{ $namaTokoVal }}" class="pf-avatar-photo" style="display:none;">
                <div id="pfAvatarFallback" class="pf-avatar-fallback">{{ $initialShop }}</div>
            @endif

            <label for="pfPhotoInput" class="pf-cam-btn" title="Pilih Foto Profil Toko">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/>
                    <circle cx="12" cy="13" r="4"/>
                </svg>
            </label>
            <input type="file" id="pfPhotoInput" name="foto_profil" accept="image/png,image/jpeg,image/webp" hidden>
        </div>

        <div class="pf-identity">
            <span class="pf-verified-badge">✓ Toko Penjual Aktif</span>
            <h2>{{ $namaTokoVal }}</h2>
            <p class="pf-owner-sub">Pemilik: <strong>{{ $user->name }}</strong></p>

            <label for="pfPhotoInput" class="btn btn-primary pf-upload-btn">
                <x-seller.icon name="plus" :size="16" /> Unggah Foto Profil Toko
            </label>
            <span id="pfPhotoHint" class="pf-photo-hint">Format JPG, PNG, atau WEBP (maks. 2 MB)</span>
        </div>

        <div class="pf-meta-list">
            <div class="pf-meta-item">
                <span>Email Login</span>
                <strong>{{ $user->email }}</strong>
            </div>
            <div class="pf-meta-item">
                <span>Wilayah Operasional</span>
                <strong>{{ $wilayahVal !== '' && $wilayahVal !== '-' ? $wilayahVal : 'Belum diatur' }}</strong>
            </div>
        </div>
    </aside>

    {{-- Kartu Form Edit Informasi & Keamanan (Kanan) --}}
    <div class="panel sp-form-card">
        <div class="sp-form-accent-bar"></div>
        <div class="sp-form-body">
            <div class="pf-sec-head">
                <h3>Informasi Dasar Toko</h3>
                <p>Nama toko, foto profil, dan wilayah akan ditampilkan kepada pembeli di katalog serta chat.</p>
            </div>

            <div class="form-grid">
                <div class="field">
                    <label for="nama_toko">Nama Toko</label>
                    <input type="text" id="nama_toko" name="nama_toko" value="{{ $namaTokoVal }}" required>
                </div>
                <div class="field">
                    <label for="name">Nama Pemilik</label>
                    <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required>
                </div>
                <div class="field">
                    <label for="wilayah">Wilayah / Kota</label>
                    <input type="text" id="wilayah" name="wilayah" value="{{ $wilayahVal }}" placeholder="Contoh: Kabupaten Bengkalis, Riau">
                </div>
                <div class="field">
                    <label for="email">Email Login</label>
                    <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required>
                </div>
            </div>

            <div class="pf-divider"></div>

            <div class="pf-sec-head">
                <h3>Keamanan &amp; Password</h3>
                <p>Kosongkan kolom di bawah jika Anda tidak ingin mengubah password saat ini.</p>
            </div>

            <div class="form-grid">
                <div class="field">
                    <label for="password">Password Baru</label>
                    <input type="password" id="password" name="password" placeholder="Minimal 8 karakter" autocomplete="new-password">
                </div>
                <div class="field">
                    <label for="password_confirmation">Ulangi Password Baru</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" placeholder="Ketik ulang password baru" autocomplete="new-password">
                </div>
            </div>
        </div>

        <div class="form-actions sp-form-footer">
            <button class="btn btn-primary sp-submit-btn" type="submit">
                <x-seller.icon name="check" :size="17" /> Simpan Perubahan
            </button>
            <a href="{{ route('seller.dashboard') }}" class="btn btn-outline">Batal</a>
        </div>
    </div>
</form>
@endsection