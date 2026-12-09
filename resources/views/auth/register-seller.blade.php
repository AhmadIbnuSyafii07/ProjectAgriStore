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
    <title>Daftar Penjual - {{ $namaPlatform }}</title>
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
                    <small>Portal Mitra Vendor 2029</small>
                </span>
            </a>

            <div class="reg-2029-hero">
                <div class="reg-2029-pill">Ekspansi Toko Perlengkapan Kebun</div>
                <h1>Kelola stok &amp; penjualan suplai sawit dalam satu dashboard.</h1>
                <p>Daftarkan toko Anda untuk mengelola produk, membalas chat pembeli, dan memproses pesanan secara terstruktur.</p>

                <div class="reg-2029-metrics">
                    <div class="reg-2029-metric">
                        <b>Verifikasi Admin</b>
                        <span>Toko aktif setelah ditinjau</span>
                    </div>
                    <div class="reg-2029-metric">
                        <b>Panel Penjual</b>
                        <span>Stok, pesanan &amp; chat terpusat</span>
                    </div>
                </div>
            </div>

            <div class="reg-2029-foot">&copy; {{ date('Y') }} {{ $namaPlatform }}</div>
        </aside>

        <main class="reg-2029-form-pane">
            <div class="reg-2029-top-actions">
                <a href="{{ route('register') }}" class="reg-2029-nav-link">Daftar Pembeli</a>
                <a href="{{ route('buyer.beranda') }}" class="reg-2029-nav-link">Beranda</a>
            </div>

            <div class="reg-2029-card-wrap">
                <section class="reg-2029-card" aria-label="Form daftar akun penjual">
                    <div class="reg-2029-card-head">
                        <h2>Daftar Akun Penjual</h2>
                        <p>Data toko akan dibuat dengan status menunggu verifikasi admin.</p>
                    </div>

                    @if ($errors->any())
                        <div class="reg-2029-alert" role="alert">{{ $errors->first() }}</div>
                    @endif

                    <form method="POST" action="{{ route('penjual.register.process') }}" id="registerForm" novalidate>
                        @csrf

                        <div class="reg-2029-group">
                            <label class="reg-2029-label" for="seller-name">Nama Pemilik</label>
                            <input id="seller-name" type="text" name="name" value="{{ old('name') }}"
                                   placeholder="Nama lengkap Anda" required autofocus class="reg-2029-input">
                        </div>

                        <div class="reg-2029-row-2">
                            <div class="reg-2029-group">
                                <label class="reg-2029-label" for="seller-toko">Nama Toko</label>
                                <input id="seller-toko" type="text" name="nama_toko" value="{{ old('nama_toko') }}"
                                       placeholder="Contoh: Toko Tani Makmur" required class="reg-2029-input">
                            </div>

                            <div class="reg-2029-group">
                                <label class="reg-2029-label" for="seller-wilayah">Wilayah / Kota (Opsional)</label>
                                <input id="seller-wilayah" type="text" name="wilayah" value="{{ old('wilayah') }}"
                                       placeholder="Contoh: Pekanbaru, Riau" class="reg-2029-input">
                            </div>
                        </div>

                        <div class="reg-2029-group">
                            <label class="reg-2029-label" for="seller-email">Email</label>
                            <input id="seller-email" type="email" name="email" value="{{ old('email') }}"
                                   placeholder="email@contoh.com" required class="reg-2029-input">
                        </div>

                        <div class="reg-2029-row-2">
                            <div class="reg-2029-group">
                                <label class="reg-2029-label" for="seller-password">Password</label>
                                <input id="seller-password" type="password" name="password"
                                       placeholder="Minimal 8 karakter" required class="reg-2029-input">
                            </div>

                            <div class="reg-2029-group">
                                <label class="reg-2029-label" for="seller-password-confirm">Konfirmasi Password</label>
                                <input id="seller-password-confirm" type="password" name="password_confirmation"
                                       placeholder="Ulangi password" required class="reg-2029-input">
                            </div>
                        </div>

                        <button type="submit" class="reg-2029-submit" id="registerSubmitBtn">Daftar sebagai Penjual</button>
                    </form>

                    <div class="reg-2029-switch">
                        <span>Sudah punya akun? <a href="{{ route('login') }}">Login</a></span>
                        <a href="{{ route('register') }}">Daftar pembeli</a>
                    </div>
                </section>
            </div>

            <div></div>
        </main>
    </div>

    <script src="{{ asset('js/register-2029.js') }}"></script>
</body>
</html>