@extends('layouts.layouts_admin.admin')

@section('title', 'Profil Saya')
@section('page_title', 'Profil Super Admin')
@section('subtitle', 'Kelola foto profil, identitas akun, dan keamanan login administrator.')

@section('content')
@php
    $namaVal     = old('name', $user->name);
    $initialAdm  = strtoupper(mb_substr($namaVal, 0, 1));
@endphp

@if (session('success'))
    <div class="ap-alert ap-alert-ok">{{ session('success') }}</div>
@endif

@if ($errors->any())
    <div class="ap-alert ap-alert-err">
        <strong>Periksa kembali isian Anda:</strong>
        <ul>
            @foreach ($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST" action="{{ route('admin.profil.update') }}" enctype="multipart/form-data" class="ap-grid">
    @csrf
    @method('PUT')

    {{-- Kartu Foto & Identitas Admin (Kiri) --}}
    <aside class="ap-card ap-side">
        <div class="ap-cover"></div>
        <div class="ap-avatar-box">
            @if ($fotoUrl)
                <img id="apAvatarPreview" src="{{ $fotoUrl }}" alt="{{ $namaVal }}" class="ap-avatar-img">
                <div id="apAvatarFallback" class="ap-avatar-fallback" style="display:none;">{{ $initialAdm }}</div>
            @else
                <img id="apAvatarPreview" src="" alt="{{ $namaVal }}" class="ap-avatar-img" style="display:none;">
                <div id="apAvatarFallback" class="ap-avatar-fallback">{{ $initialAdm }}</div>
            @endif

            <label for="apPhotoInput" class="ap-cam-btn" title="Pilih Foto Profil">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/>
                    <circle cx="12" cy="13" r="4"/>
                </svg>
            </label>
            <input type="file" id="apPhotoInput" name="foto_profil" accept="image/png,image/jpeg,image/webp" hidden>
        </div>

        <div class="ap-id-body">
            <span class="ap-badge">Super Admin</span>
            <h2>{{ $namaVal }}</h2>
            <p class="ap-email">{{ $user->email }}</p>

            <label for="apPhotoInput" class="ap-btn-upload">
                Unggah Foto Profil Baru
            </label>
            <small id="apPhotoHint" class="ap-hint">Format JPG, PNG, atau WEBP (maks. 2 MB)</small>
        </div>

        <div class="ap-meta">
            <div>
                <span>Hak Akses</span>
                <strong>Administrator Penuh</strong>
            </div>
            <div>
                <span>Terdaftar Sejak</span>
                <strong>{{ $user->created_at ? $user->created_at->format('d M Y') : '-' }}</strong>
            </div>
        </div>
    </aside>

    {{-- Kartu Form Edit Akun & Password (Kanan) --}}
    <section class="ap-card ap-main">
        <div class="ap-accent-line"></div>
        <div class="ap-form-pad">
            <div class="ap-sec-box">
                <h3>Informasi Akun Administrator</h3>
                <p>Perbarui nama tampilan dan alamat email yang digunakan untuk masuk ke panel Admin.</p>
            </div>

            <div class="ap-fields">
                <div class="ap-field">
                    <label for="name">Nama Lengkap Admin</label>
                    <input type="text" id="name" name="name" value="{{ $namaVal }}" required>
                </div>
                <div class="ap-field">
                    <label for="email">Email Login</label>
                    <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required>
                </div>
            </div>

            <div class="ap-sep"></div>

            <div class="ap-sec-box">
                <h3>Keamanan &amp; Password</h3>
                <p>Biarkan kosong apabila Anda tidak ingin mengganti password saat ini.</p>
            </div>

            <div class="ap-fields">
                <div class="ap-field">
                    <label for="password">Password Baru</label>
                    <input type="password" id="password" name="password" placeholder="Minimal 8 karakter" autocomplete="new-password">
                </div>
                <div class="ap-field">
                    <label for="password_confirmation">Konfirmasi Password Baru</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" placeholder="Ketik ulang password baru" autocomplete="new-password">
                </div>
            </div>
        </div>

        <div class="ap-footer">
            <button type="submit" class="ap-btn-save">Simpan Perubahan</button>
            <a href="{{ route('admin.dashboard') }}" class="ap-btn-cancel">Kembali</a>
        </div>
    </section>
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const input = document.getElementById('apPhotoInput');
    const preview = document.getElementById('apAvatarPreview');
    const fallback = document.getElementById('apAvatarFallback');
    const hint = document.getElementById('apPhotoHint');

    if (input && preview) {
        input.addEventListener('change', function () {
            const file = input.files && input.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = function (e) {
                preview.src = e.target.result;
                preview.style.display = 'block';
                if (fallback) fallback.style.display = 'none';
                if (hint) hint.textContent = '✓ Foto terpilih: ' + file.name + ' (klik Simpan Perubahan)';
            };
            reader.readAsDataURL(file);
        });
    }
});
</script>
@endsection