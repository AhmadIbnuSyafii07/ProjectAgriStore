<!DOCTYPE html>
<html lang="id">
<head>
    @php
        $namaPlatform = \App\Models\Pengaturan::ambil('nama_platform', 'AgriStore');
        $logoPlatform = \App\Models\Pengaturan::ambil('logo_platform');
        $logoUrl      = $logoPlatform ? asset('storage/' . $logoPlatform) : null;
    @endphp
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk - {{ $namaPlatform }}</title>
    @if ($logoUrl)
        <link rel="icon" href="{{ $logoUrl }}">
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700&family=Instrument+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/auth-2029.css') }}">
</head>
<body class="auth-2029-body">
    <div class="auth-2029-scene" aria-hidden="true">
        <div class="auth-2029-grid"></div>
        <div class="auth-2029-glow g1"></div>
        <div class="auth-2029-glow g2"></div>
        <div class="auth-2029-orbit"></div>
    </div>

    <div class="auth-2029-wrap">
        <header class="auth-2029-topbar">
            <div class="auth-2029-chip">
                <span class="auth-2029-dot"></span>
                <span>{{ $namaPlatform }}</span>
                <span>• Portal Akses Terpadu</span>
            </div>

            <a href="{{ route('buyer.beranda') }}" class="auth-2029-back">
                <span>&larr;</span>
                <span>Kembali ke beranda</span>
            </a>
        </header>

        <main class="auth-2029-main">
            <section class="auth-2029-card" aria-label="Form masuk akun">
                <div class="auth-2029-brand">
                    <div class="auth-2029-logo-wrap">
                        @if ($logoUrl)
                            <img src="{{ $logoUrl }}" alt="Logo {{ $namaPlatform }}">
                        @else
                            <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M11 20A7 7 0 0 1 4 13c0-5 4-9 16-9 0 12-4 16-9 16z"/>
                                <path d="M4 20c3-6 7-9 12-11"/>
                            </svg>
                        @endif
                    </div>
                    <div class="auth-2029-title-brand">{{ $namaPlatform }}</div>
                    <div class="auth-2029-tagline">Suplai &amp; Perlengkapan Kebun Sawit</div>
                </div>

                <div class="auth-2029-heading">
                    <h1>Masuk ke Akun Anda</h1>
                    <p>Akses katalog, kelola toko, atau pantau operasional platform.</p>
                </div>

                @if (session('status'))
                    <div class="auth-2029-alert ok" role="status">{{ session('status') }}</div>
                @endif

                @if (session('success'))
                    <div class="auth-2029-alert ok" role="status">{{ session('success') }}</div>
                @endif

                @if ($errors->any() && ! $errors->has('email') && ! $errors->has('password') && ! $errors->has('captcha'))
                    <div class="auth-2029-alert error" role="alert">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ route('login.process') }}" id="loginForm" novalidate>
                    @csrf

                    <div class="auth-2029-field">
                        <label class="auth-2029-label" for="email">Email</label>
                        <div class="auth-2029-control">
                            <input
                                id="email"
                                type="email"
                                name="email"
                                value="{{ old('email') }}"
                                placeholder="nama@email.com"
                                autocomplete="email"
                                required
                                autofocus
                                class="auth-2029-input {{ $errors->has('email') ? 'invalid' : '' }}"
                                @error('email') aria-describedby="email-error" aria-invalid="true" @enderror
                            >
                        </div>
                        @error('email')
                            <p class="auth-2029-error" id="email-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="auth-2029-field">
                        <label class="auth-2029-label" for="password">Kata sandi</label>
                        <div class="auth-2029-control has-toggle">
                            <input
                                id="password"
                                type="password"
                                name="password"
                                placeholder="Masukkan kata sandi"
                                autocomplete="current-password"
                                required
                                class="auth-2029-input {{ $errors->has('password') ? 'invalid' : '' }}"
                                @error('password') aria-describedby="password-error" aria-invalid="true" @enderror
                            >
                            <button type="button" class="auth-2029-toggle" id="togglePw" aria-pressed="false" aria-label="Tampilkan kata sandi">
                                <svg class="eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>
                                </svg>
                                <svg class="eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M17.9 17.9A10.1 10.1 0 0 1 12 19C5.6 19 2 12 2 12a18.5 18.5 0 0 1 4.1-5.2M9.9 5.2A9.7 9.7 0 0 1 12 5c6.4 0 10 7 10 7a18.6 18.6 0 0 1-2.2 3.2M1 1l22 22"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/>
                                </svg>
                            </button>
                        </div>
                        @error('password')
                            <p class="auth-2029-error" id="password-error">{{ $message }}</p>
                        @enderror
                    </div>

                    @if (!empty($captchaAktif))
                        <div class="auth-2029-field">
                            <label class="auth-2029-label" for="captcha">
                                Verifikasi Keamanan: Berapa hasil dari <strong>{{ $captchaSoal }}</strong> ?
                            </label>
                            <div class="auth-2029-control">
                                <input
                                    id="captcha"
                                    type="number"
                                    name="captcha"
                                    placeholder="Masukkan hasil penjumlahan"
                                    required
                                    class="auth-2029-input {{ $errors->has('captcha') ? 'invalid' : '' }}"
                                    @error('captcha') aria-describedby="captcha-error" aria-invalid="true" @enderror
                                >
                            </div>
                            @error('captcha')
                                <p class="auth-2029-error" id="captcha-error">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    <label class="auth-2029-remember">
                        <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                        <span>Ingat saya di perangkat ini</span>
                    </label>

                    <button type="submit" class="auth-2029-btn" id="submitBtn">Masuk</button>
                </form>

                <div class="auth-2029-links">
                    <p>Belum punya akun? <a href="{{ route('register') }}">Daftar sebagai pembeli</a></p>
                    <p>Punya toko perlengkapan kebun? <a href="{{ route('penjual.register') }}">Daftar sebagai penjual</a></p>
                </div>
            </section>
        </main>

        <footer class="auth-2029-foot">
            &copy; {{ date('Y') }} {{ $namaPlatform }}
        </footer>
    </div>

    <script src="{{ asset('js/auth-2029.js') }}"></script>
</body>
</html>