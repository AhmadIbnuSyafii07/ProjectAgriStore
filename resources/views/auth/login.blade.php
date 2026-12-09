<!DOCTYPE html>
<html lang="id">
<head>
    @php
        $namaPlatform = \App\Models\Pengaturan::ambil('nama_platform', 'SawitSupply');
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
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,600;12..96,700&family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --forest: #123524;
            --forest-2: #1a4731;
            --leaf: #2f6b47;
            --paper: #f6f7f3;
            --white: #ffffff;
            --ink: #16211b;
            --muted: #5f6b63;
            --line: #d9ded6;
            --amber: #d98a1f;
            --danger: #a8281f;
            --danger-bg: #fcefed;
            --ok: #1d6a3a;
            --ok-bg: #e9f5ed;
            --font-display: 'Bricolage Grotesque', 'Segoe UI', system-ui, sans-serif;
            --font-body: 'Instrument Sans', 'Segoe UI', system-ui, sans-serif;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        html { -webkit-text-size-adjust: 100%; }

        body {
            font-family: var(--font-body);
            color: var(--ink);
            background: var(--paper);
            min-height: 100vh;
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
        }

        a { color: inherit; }

        :focus-visible {
            outline: 3px solid var(--amber);
            outline-offset: 2px;
        }

        .page {
            display: grid;
            grid-template-columns: minmax(380px, 5fr) 7fr;
            min-height: 100vh;
        }

        /* ============ Panel kiri ============ */
        .aside {
            position: relative;
            background: var(--forest);
            color: #fff;
            padding: 44px 52px 48px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
            isolation: isolate;
        }

        .lattice {
            position: absolute;
            inset: 0;
            z-index: -1;
            color: #6fae86;
            opacity: .22;
            -webkit-mask-image: linear-gradient(170deg, #000 0%, rgba(0,0,0,.55) 45%, transparent 85%);
                    mask-image: linear-gradient(170deg, #000 0%, rgba(0,0,0,.55) 45%, transparent 85%);
        }
        .lattice svg { width: 100%; height: 100%; display: block; }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            width: fit-content;
        }
        .brand-mark {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: var(--amber);
            display: grid;
            place-items: center;
        }
        .brand-mark svg { width: 20px; height: 20px; stroke: var(--forest); }
        .brand-logo {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            object-fit: cover;
            background: #fff;
        }
        .brand-name {
            font-family: var(--font-display);
            font-weight: 600;
            font-size: 21px;
            letter-spacing: -.01em;
        }

        .aside-body { max-width: 440px; }

        .aside h1 {
            font-family: var(--font-display);
            font-weight: 600;
            font-size: clamp(30px, 3.1vw, 42px);
            line-height: 1.12;
            letter-spacing: -.02em;
            margin-bottom: 36px;
        }

        .catalog { list-style: none; border-top: 1px solid rgba(255,255,255,.16); }
        .catalog li {
            display: flex;
            justify-content: space-between;
            gap: 20px;
            padding: 13px 0;
            border-bottom: 1px solid rgba(255,255,255,.16);
            font-size: 14.5px;
        }
        .catalog b { font-weight: 600; }
        .catalog span { color: #b9cfc0; text-align: right; }

        /* ============ Panel kanan ============ */
        .main {
            position: relative;
            display: flex;
            flex-direction: column;
            padding: 28px 40px 36px;
        }

        .topbar {
            display: flex;
            justify-content: flex-end;
            font-size: 14px;
        }
        .topbar a {
            color: var(--muted);
            text-decoration: none;
            padding: 8px 4px;
        }
        .topbar a:hover { color: var(--ink); text-decoration: underline; text-underline-offset: 4px; }

        .center {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 0;
        }

        .form-box { width: 100%; max-width: 392px; }

        .form-box h2 {
            font-family: var(--font-display);
            font-weight: 600;
            font-size: 32px;
            line-height: 1.15;
            letter-spacing: -.02em;
            margin-bottom: 8px;
        }
        .form-box .sub {
            color: var(--muted);
            font-size: 15.5px;
            margin-bottom: 30px;
        }

        .alert {
            border-radius: 10px;
            padding: 12px 14px;
            font-size: 14px;
            margin-bottom: 20px;
            border: 1px solid transparent;
        }
        .alert.error { background: var(--danger-bg); color: var(--danger); border-color: #f0c9c5; }
        .alert.ok { background: var(--ok-bg); color: var(--ok); border-color: #c4e3cd; }

        .field { margin-bottom: 20px; }

        label.lbl {
            display: block;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .control { position: relative; }

        .control input {
            width: 100%;
            height: 48px;
            padding: 0 14px;
            font: inherit;
            font-size: 15.5px;
            color: var(--ink);
            background: var(--white);
            border: 1px solid #bfc7bd;
            border-radius: 10px;
            transition: border-color .15s, box-shadow .15s;
        }
        .control input::placeholder { color: #8d978f; }
        .control input:hover { border-color: #98a399; }
        .control input:focus {
            outline: none;
            border-color: var(--leaf);
            box-shadow: 0 0 0 4px rgba(47,107,71,.16);
        }
        .control input.invalid { border-color: var(--danger); }
        .control input.invalid:focus { box-shadow: 0 0 0 4px rgba(168,40,31,.14); }
        .control.has-toggle input { padding-right: 48px; }

        .toggle {
            position: absolute;
            top: 0; right: 0;
            width: 48px; height: 48px;
            display: grid;
            place-items: center;
            background: none;
            border: 0;
            border-radius: 0 10px 10px 0;
            color: var(--muted);
            cursor: pointer;
        }
        .toggle:hover { color: var(--ink); }
        .toggle svg { width: 20px; height: 20px; }
        .toggle .eye-off { display: none; }
        .toggle[aria-pressed="true"] .eye { display: none; }
        .toggle[aria-pressed="true"] .eye-off { display: block; }

        .error-text { color: var(--danger); font-size: 13.5px; margin-top: 7px; }

        .remember {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 14.5px;
            margin: 2px 0 24px;
            cursor: pointer;
            width: fit-content;
        }
        .remember input {
            width: 18px; height: 18px;
            accent-color: var(--leaf);
            cursor: pointer;
        }

        .btn {
            width: 100%;
            height: 50px;
            border: 0;
            border-radius: 10px;
            background: var(--forest);
            color: #fff;
            font: inherit;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background .15s, transform .08s;
        }
        .btn:hover { background: var(--forest-2); }
        .btn:active { transform: translateY(1px); }
        .btn[disabled] { opacity: .7; cursor: progress; }

        .register {
            margin-top: 32px;
            padding-top: 24px;
            border-top: 1px solid var(--line);
            display: grid;
            gap: 10px;
            font-size: 14.5px;
            color: var(--muted);
        }
        .register a {
            color: var(--forest);
            font-weight: 600;
            text-decoration: underline;
            text-decoration-color: rgba(18,53,36,.3);
            text-underline-offset: 4px;
        }
        .register a:hover { text-decoration-color: var(--forest); }

        .foot {
            font-size: 13px;
            color: #7b867e;
            text-align: center;
        }

        /* ============ Responsif ============ */
        @media (max-width: 900px) {
            .page { grid-template-columns: 1fr; }
            .aside { padding: 22px 24px; }
            .aside-body { display: none; }
            .main { padding: 20px 24px 28px; }
            .center { align-items: flex-start; padding-top: 28px; }
            .form-box h2 { font-size: 28px; }
        }

        @media (prefers-reduced-motion: reduce) {
            * { transition: none !important; }
        }
    </style>
</head>
<body>
<div class="page">

    <aside class="aside">
        <div class="lattice" aria-hidden="true">
            <svg xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMid slice">
                <defs>
                    <pattern id="trunk" width="64" height="64" patternUnits="userSpaceOnUse">
                        <path d="M32 0 L64 32 L32 64 L0 32 Z" fill="none" stroke="currentColor" stroke-width="1.2"/>
                        <path d="M32 14 L50 32 L32 50 L14 32 Z" fill="none" stroke="currentColor" stroke-width="1" opacity=".55"/>
                    </pattern>
                </defs>
                <rect width="100%" height="100%" fill="url(#trunk)"/>
            </svg>
        </div>

        <a href="{{ route('buyer.beranda') }}" class="brand" aria-label="{{ $namaPlatform }}, ke beranda">
            @if ($logoUrl)
                <img src="{{ $logoUrl }}" alt="{{ $namaPlatform }}" class="brand-logo">
            @else
                <span class="brand-mark">
                    <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M11 20A7 7 0 0 1 4 13c0-5 4-9 16-9 0 12-4 16-9 16z"/>
                        <path d="M4 20c3-6 7-9 12-11"/>
                    </svg>
                </span>
            @endif
            <span class="brand-name">{{ $namaPlatform }}</span>
        </a>

        <div class="aside-body">
            <h1>Pupuk dan peralatan kebun sawit, dikirim langsung ke kebun Anda.</h1>

            <ul class="catalog">
                <li><b>Pupuk</b><span>NPK, Urea, KCl, Dolomit</span></li>
                <li><b>Alat panen</b><span>Egrek, dodos, angkong</span></li>
                <li><b>Alat semprot</b><span>Sprayer, nozzle, selang</span></li>
                <li><b>Keselamatan kerja</b><span>Sepatu, sarung tangan, helm</span></li>
            </ul>
        </div>
    </aside>

    <main class="main">
        <div class="topbar">
            <a href="{{ route('buyer.beranda') }}">Kembali ke beranda</a>
        </div>

        <div class="center">
            <div class="form-box">
                <h2>Masuk ke akun Anda</h2>
                <p class="sub">Gunakan email dan kata sandi yang terdaftar.</p>

                @if (session('status'))
                    <div class="alert ok" role="status">{{ session('status') }}</div>
                @endif

                @if ($errors->any() && ! $errors->has('email') && ! $errors->has('password'))
                    <div class="alert error" role="alert">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ route('login.process') }}" id="loginForm" novalidate>
                    @csrf

                    <div class="field">
                        <label class="lbl" for="email">Email</label>
                        <div class="control">
                            <input id="email" type="email" name="email" value="{{ old('email') }}"
                                   placeholder="nama@email.com" autocomplete="email" required autofocus
                                   class="{{ $errors->has('email') ? 'invalid' : '' }}"
                                   @error('email') aria-describedby="email-error" aria-invalid="true" @enderror>
                        </div>
                        @error('email') <p class="error-text" id="email-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="field">
                        <label class="lbl" for="password">Kata sandi</label>
                        <div class="control has-toggle">
                            <input id="password" type="password" name="password"
                                   placeholder="Masukkan kata sandi" autocomplete="current-password" required
                                   class="{{ $errors->has('password') ? 'invalid' : '' }}"
                                   @error('password') aria-describedby="password-error" aria-invalid="true" @enderror>
                            <button type="button" class="toggle" id="togglePw" aria-pressed="false" aria-label="Tampilkan kata sandi">
                                <svg class="eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>
                                </svg>
                                <svg class="eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M17.9 17.9A10.1 10.1 0 0 1 12 19C5.6 19 2 12 2 12a18.5 18.5 0 0 1 4.1-5.2M9.9 5.2A9.7 9.7 0 0 1 12 5c6.4 0 10 7 10 7a18.6 18.6 0 0 1-2.2 3.2M1 1l22 22"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/>
                                </svg>
                            </button>
                        </div>
                        @error('password') <p class="error-text" id="password-error">{{ $message }}</p> @enderror
                    </div>

                    @if (!empty($captchaAktif))
                        <div class="field">
                            <label class="lbl" for="captcha">
                                Verifikasi Keamanan: Berapa hasil dari <strong>{{ $captchaSoal }}</strong> ?
                            </label>
                            <div class="control">
                                <input id="captcha" type="number" name="captcha"
                                       placeholder="Masukkan hasil penjumlahan" required
                                       class="{{ $errors->has('captcha') ? 'invalid' : '' }}"
                                       @error('captcha') aria-describedby="captcha-error" aria-invalid="true" @enderror>
                            </div>
                            @error('captcha') <p class="error-text" id="captcha-error">{{ $message }}</p> @enderror
                        </div>
                    @endif

                    <label class="remember">
                        <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                        Ingat saya di perangkat ini
                    </label>

                    <button type="submit" class="btn" id="submitBtn">Masuk</button>
                </form>

                <div class="register">
                    <p>Belum punya akun? <a href="{{ route('register') }}">Daftar sebagai pembeli</a></p>
                    <p>Ingin berjualan? <a href="{{ route('penjual.register') }}">Daftar sebagai penjual</a></p>
                </div>
            </div>
        </div>

        <p class="foot">&copy; {{ date('Y') }} {{ $namaPlatform }}</p>
    </main>
</div>

<script>
    (function () {
        var pw = document.getElementById('password');
        var toggle = document.getElementById('togglePw');
        toggle.addEventListener('click', function () {
            var show = pw.type === 'password';
            pw.type = show ? 'text' : 'password';
            toggle.setAttribute('aria-pressed', show ? 'true' : 'false');
            toggle.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        });

        var form = document.getElementById('loginForm');
        var btn = document.getElementById('submitBtn');
        form.addEventListener('submit', function () {
            btn.disabled = true;
            btn.textContent = 'Memproses...';
        });
    })();
</script>
</body>
</html>