<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') - AgriStore</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --green: #2e7d32;
            --green-dark: #1f5c24;
            --btn: #c9382d;        /* warna tombol utama (ganti ke #2e7d32 kalau mau hijau) */
            --btn-hover: #b03026;
            --line: #cdcdcd;
        }
        * { box-sizing: border-box; font-family: 'Plus Jakarta Sans', system-ui, sans-serif; }

        body { margin: 0; min-height: 100vh; background: #e8f3e8; overflow-x: hidden; }

        /* ===== Latar belakang di balik modal ===== */
        .bg-nav { display: flex; align-items: center; gap: 24px; padding: 14px 28px; }
        .bg-brand { font-weight: 800; font-size: 20px; color: var(--green); }
        .bg-spacer { flex: 1; }
        .bg-pill { padding: 10px 16px; border-radius: 24px; font-weight: 700; font-size: 14px; }
        .bg-pill.red { background: var(--btn); color: #fff; }
        .bg-pill.grey { background: #d6e5d6; color: #111; }
        .bg-hero { padding: 60px 8vw; text-align: right; }
        .bg-hero h2 { font-size: clamp(32px, 5vw, 56px); line-height: 1.1; color: var(--green-dark); margin: 0 0 12px; }
        .bg-hero p { color: #5d6b5d; font-size: 18px; margin: 0; }

        /* lapisan gelap */
        body::before { content: ""; position: fixed; inset: 0; background: rgba(0,0,0,.55); z-index: 5; }

        /* ===== Modal ===== */
        .card {
            position: fixed; z-index: 10; top: 50%; left: 50%;
            transform: translate(-50%, -50%);
            width: min(92vw, 400px); max-height: 94vh; overflow-y: auto;
            background: #fff; border-radius: 32px; padding: 36px 32px 28px;
            box-shadow: 0 12px 40px rgba(0,0,0,.3);
        }
        .close { position: absolute; top: 16px; right: 20px; font-size: 28px; line-height: 1;
                 color: #111; text-decoration: none; }
        .logo { width: 44px; height: 44px; margin: 0 auto 14px; border-radius: 50%;
                background: var(--green); display: grid; place-items: center; }

        h1 { text-align: center; font-size: 26px; line-height: 1.2; font-weight: 800; margin: 0 0 22px; }

        label { display: block; font-size: 12px; font-weight: 500; margin: 0 0 6px 2px; }
        input { width: 100%; height: 48px; padding: 0 16px; margin: 0 0 14px;
                border: 1px solid var(--line); border-radius: 16px; font-size: 15px; background: #fff; }
        input::placeholder { color: #aaa; }
        input:focus { outline: 3px solid rgba(46,125,50,.35); border-color: var(--green); }

        .pw-wrap { position: relative; }
        .pw-wrap input { padding-right: 46px; }
        .pw-toggle { position: absolute; top: 0; right: 4px; height: 48px; width: 42px;
                     border: 0; background: none; cursor: pointer; color: #111; }

        button[type=submit] { width: 100%; height: 48px; border: 0; border-radius: 24px;
                 background: var(--btn); color: #fff; font-weight: 700; font-size: 16px;
                 cursor: pointer; margin-top: 6px; }
        button[type=submit]:hover { background: var(--btn-hover); }

        .error { background: #fdecea; color: #8a1f17; padding: 10px 14px;
                 border-radius: 12px; font-size: 13px; margin-bottom: 14px; }
        .link { text-align: center; font-size: 12px; margin-top: 18px; line-height: 1.9; }
        .link a { color: #111; font-weight: 700; text-decoration: none; }
        .link a:hover { text-decoration: underline; }

        @media (max-width: 600px) {
            .bg-hero { text-align: left; padding: 40px 24px; }
            .card { padding: 32px 22px 24px; border-radius: 28px; }
        }
    </style>
</head>
<body>
    <div aria-hidden="true">
        <div class="bg-nav">
            <span class="bg-brand">AgriStore</span>
            <span class="bg-spacer"></span>
            <span class="bg-pill red">Login</span>
            <span class="bg-pill grey">Daftar</span>
        </div>
        <div class="bg-hero">
            <h2>Segar dari kebun,<br>langsung ke rumah.</h2>
            <p>Belanja hasil tani langsung dari petani lokal.</p>
        </div>
    </div>

    <div class="card" role="dialog" aria-modal="true">
        <a href="{{ url('/') }}" class="close" aria-label="Tutup">&times;</a>
        <div class="logo" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="26" height="26" fill="#fff"><path d="M12 2C7 6 4 9.5 4 13.5A8 8 0 0 0 12 22a8 8 0 0 0 8-8.5C20 9.5 17 6 12 2Zm0 17.5a1 1 0 0 1-1-1V12a1 1 0 1 1 2 0v6.5a1 1 0 0 1-1 1Z"/></svg>
        </div>

        @yield('content')
    </div>
</body>
</html>