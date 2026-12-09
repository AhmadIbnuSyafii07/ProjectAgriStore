@extends('layouts.layouts_buyer.buyer')

@section('title', 'Profil Akun Saya')

@section('content')
@php
    $user = auth()->user();
    $inisial = mb_strtoupper(mb_substr(trim($user->name ?? 'P'), 0, 1));

    // Ambil foto profil dari kolom database (jika ada) atau cadangan session
    $rawFoto = $user->profile_photo_path
        ?? $user->avatar
        ?? $user->foto
        ?? $user->photo
        ?? session('user_avatar_' . $user->id);

    $fotoUrl = $rawFoto ? asset('storage/' . ltrim($rawFoto, '/')) : null;
@endphp

<div class="bz-wrap ag-prof-page">

    {{-- Banner Header Profil --}}
    <div class="ag-cart-banner">
        <div>
            <nav class="ag-kat-crumb" aria-label="Breadcrumb">
                <a href="{{ route('buyer.beranda') }}">Beranda</a>
                <span>/</span>
                <span>Profil Saya</span>
            </nav>
            <h1>Profil Akun Saya</h1>
            <p>Kelola foto profil, informasi identitas akun, dan keamanan kata sandi Anda dalam satu tempat.</p>
        </div>

        <div class="ag-kat-count-box">
            <strong>Pembeli</strong>
            <span>Akun Aktif</span>
        </div>
    </div>

    {{-- Notifikasi Sukses / Error --}}
    @if (session('sukses'))
        <div class="ag-prof-alert is-ok">{{ session('sukses') }}</div>
    @endif
    @if ($errors->any())
        <div class="ag-prof-alert is-err">
            <ul style="margin:0; padding-left:18px;">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Grid 2 Kolom Sejajar --}}
    <div class="ag-prof-grid">

        {{-- KARTU 1: INFORMASI PROFIL & FOTO --}}
        <section class="ag-prof-card">
            <div class="ag-pc-head">
                <span class="ag-pc-tag">Identitas Akun</span>
                <h2>Informasi Pribadi &amp; Foto</h2>
            </div>

            <form method="POST" action="{{ route('buyer.profil.update') }}" enctype="multipart/form-data" class="ag-pc-form">
                @csrf
                @method('PUT')

                {{-- Kotak Unggah & Pratinjau Avatar --}}
                <div class="ag-avatar-box">
                    <label for="input-foto-profil" class="ag-avatar-ring" title="Klik untuk ganti foto profil">
                        <img id="preview-foto-profil"
                             src="{{ $fotoUrl ?? '' }}"
                             alt="Foto {{ $user->name }}"
                             style="{{ $fotoUrl ? '' : 'display:none;' }}">
                        <span id="preview-inisial-profil" style="{{ $fotoUrl ? 'display:none;' : '' }}">{{ $inisial }}</span>

                        <span class="ag-avatar-cam" aria-hidden="true">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                                <circle cx="12" cy="13" r="4"></circle>
                            </svg>
                        </span>
                    </label>

                    <div class="ag-avatar-meta">
                        <strong>{{ $user->name }}</strong>
                        <span class="ag-ci-shop">Pembeli Terdaftar</span>
                        <label for="input-foto-profil" class="ag-upload-link">
                            Pilih Foto Profil (JPG/PNG, maks. 2MB)
                        </label>
                        <input type="file" id="input-foto-profil" name="foto_profil" accept="image/png,image/jpeg,image/webp" hidden>
                    </div>
                </div>

                <div class="ag-field">
                    <label for="prof-name">Nama Lengkap</label>
                    <input type="text" id="prof-name" name="name" value="{{ old('name', $user->name) }}" required>
                </div>

                <div class="ag-field">
                    <label for="prof-email">Alamat Email</label>
                    <input type="email" id="prof-email" name="email" value="{{ old('email', $user->email) }}" required>
                </div>

                <div class="ag-field">
                    <label>Bergabung Sejak</label>
                    <input type="text" value="{{ $user->created_at?->translatedFormat('d F Y') ?? '-' }}" disabled>
                </div>

                <button type="submit" class="ag-prof-btn is-green">
                    Simpan Perubahan Profil
                </button>
            </form>
        </section>

        {{-- KARTU 2: KEAMANAN KATA SANDI --}}
        <section class="ag-prof-card is-brown-accent">
            <div class="ag-pc-head">
                <span class="ag-pc-tag is-gold">Proteksi Akun</span>
                <h2>Keamanan Kata Sandi</h2>
                <p>Gunakan kombinasi minimal 8 karakter huruf dan angka agar akun Anda tetap aman.</p>
            </div>

            <form method="POST" action="{{ route('buyer.profil.password') }}" class="ag-pc-form">
                @csrf
                @method('PUT')

                <div class="ag-field">
                    <label for="cur-pass">Kata Sandi Saat Ini</label>
                    <input type="password" id="cur-pass" name="current_password" placeholder="Masukkan kata sandi lama" required>
                </div>

                <div class="ag-field">
                    <label for="new-pass">Kata Sandi Baru</label>
                    <input type="password" id="new-pass" name="password" placeholder="Minimal 8 karakter" required>
                </div>

                <div class="ag-field">
                    <label for="conf-pass">Konfirmasi Kata Sandi Baru</label>
                    <input type="password" id="conf-pass" name="password_confirmation" placeholder="Ulangi kata sandi baru" required>
                </div>

                <div class="ag-pass-tip">
                    Tip: Hindari menggunakan tanggal lahir atau kata sandi yang sama dengan layanan lain.
                </div>

                <button type="submit" class="ag-prof-btn is-brown">
                    Perbarui Kata Sandi
                </button>
            </form>
        </section>

    </div>
</div>

{{-- Pratinjau Foto Profil Seketika Sebelum Disimpan --}}
<script>
    document.getElementById('input-foto-profil')?.addEventListener('change', function (e) {
        const file = e.target.files?.[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = function (ev) {
            const img = document.getElementById('preview-foto-profil');
            const init = document.getElementById('preview-inisial-profil');
            if (img) {
                img.src = ev.target.result;
                img.style.display = 'block';
            }
            if (init) init.style.display = 'none';
        };
        reader.readAsDataURL(file);
    });
</script>
@endsection