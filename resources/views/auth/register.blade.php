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
    <title>Daftar Pembeli - {{ $namaPlatform }}</title>
    @if ($logoUrl)
        <link rel="icon" href="{{ $logoUrl }}">
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700&family=Instrument+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/register-2029.css') }}">
</head>
<body class="reg-2029-body">
    <div class="reg-2029-ambient" aria-hidden="true">
        <div class="reg-2029-pulse-ring"></div>
    </div>

    <div class="reg-2029-shell">
        <aside class="reg-2029-showcase">
            <a href="{{ route('buyer.beranda') }}" class="reg-2029-brand">
                <span class="reg-2029-brand-badge">
                    @if ($logoUrl)
                        <img src="{{ $logoUrl }}" alt="Logo {{ $namaPlatform }}">
                    @else
                        <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M11 20A7 7 0 0 1 4 13c0-5 4-9 16-9 0 12-4 16-9 16z"/>
                            <path d="M4 20c3-6 7-9 12-11"/>
                        </svg>
                    @endif
                </span>
                <span>
                    <strong>{{ $namaPlatform }}</strong>
                    <small>Portal Pembeli 2029</small>
                </span>
            </a>

            <div class="reg-2029-hero">
                <div class="reg-2029-pill">Akses Langsung Kebutuhan Kebun</div>
                <h1>Belanja pupuk &amp; alat panen sawit lebih praktis.</h1>
                <p>Buat akun pembeli untuk menyimpan keranjang, checkout instan, dan memantau status pesanan dari berbagai toko mitra.</p>

                <div class="reg-2029-metrics">
                    <div class="reg-2029-metric">
                        <b>Checkout Instan</b>
                        <span>Pesan cepat tanpa ribet</span>
                    </div>
                    <div class="reg-2029-metric">
                        <b>Chat Penjual</b>
                        <span>Tanya stok &amp; pengiriman</span>
                    </div>
                </div>
            </div>

            <div class="reg-2029-foot">&copy; {{ date('Y') }} {{ $namaPlatform }}</div>
        </aside>

        <main class="reg-2029-form-pane">
            <div class="reg-2029-top-actions">
                <a href="{{ route('penjual.register') }}" class="reg-2029-nav-link">Daftar Penjual</a>
                <a href="{{ route('buyer.beranda') }}" class="reg-2029-nav-link">Beranda</a>
            </div>

            <div class="reg-2029-card-wrap">
                <section class="reg-2029-card" aria-label="Form daftar akun pembeli">
                    <div class="reg-2029-card-head">
                        <h2>Daftar Akun Pembeli</h2>
                        <p>Lengkapi data berikut untuk mulai berbelanja di {{ $namaPlatform }}.</p>
                    </div>

                    @if ($errors->any())
                        <div class="reg-2029-alert" role="alert">{{ $errors->first() }}</div>
                    @endif

                    <form method="POST" action="{{ route('register') }}" id="registerForm" novalidate>
                        @csrf

                        <div class="reg-2029-group">
                            <label class="reg-2029-label" for="reg-name">Nama Lengkap</label>
                            <input id="reg-name" type="text" name="name" value="{{ old('name') }}"
                                   placeholder="Contoh: Putdel" required autofocus class="reg-2029-input">
                        </div>

                        <div class="reg-2029-group">
                            <label class="reg-2029-label" for="reg-email">Email</label>
                            <input id="reg-email" type="email" name="email" value="{{ old('email') }}"
                                   placeholder="nama@email.com" required class="reg-2029-input">
                        </div>

                        <div class="reg-2029-row-2">
                            <div class="reg-2029-group">
                                <label class="reg-2029-label" for="reg-password">Password</label>
                                <input id="reg-password" type="password" name="password"
                                       placeholder="Min. 8 karakter" required class="reg-2029-input">
                            </div>

                            <div class="reg-2029-group">
                                <label class="reg-2029-label" for="reg-password-confirm">Konfirmasi Password</label>
                                <input id="reg-password-confirm" type="password" name="password_confirmation"
                                       placeholder="Ulangi password" required class="reg-2029-input">
                            </div>
                        </div>

                        <button type="submit" class="reg-2029-submit" id="registerSubmitBtn">Daftar Akun Pembeli</button>
                    </form>

                    <div class="reg-2029-switch">
                        <span>Sudah punya akun? <a href="{{ route('login') }}">Masuk di sini</a></span>
                        <a href="{{ route('penjual.register') }}">Buka toko penjual</a>
                    </div>
                </section>
            </div>

            <div></div>
        </main>
    </div>

    <script src="{{ asset('js/register-2029.js') }}"></script>
</body>
</html>