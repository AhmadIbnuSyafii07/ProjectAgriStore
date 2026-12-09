@extends('layouts.layouts_admin.admin')

@section('title', 'Konfigurasi Sistem')
@section('page_title', 'Konfigurasi Sistem')
@section('subtitle', 'Atur identitas, transaksi, pembayaran, dan keamanan platform.')

@section('content')
@php
    // Saklar: pakai isian lama kalau validasi gagal, kalau tidak pakai nilai dari database
    $aktif = fn ($k) => count(old()) ? (bool) old($k) : (($p[$k] ?? '0') === '1');
    $nilai = fn ($k) => old($k, $p[$k] ?? '');

    // Kalau ada error validasi, buka tab yang berisi field bermasalah
    $tabError = null;
    $petaTab = [
        'umum'      => ['nama_platform', 'email_dukungan', 'telepon', 'alamat', 'logo'],
        'transaksi' => ['min_transaksi', 'biaya_penanganan', 'batas_konfirmasi'],
        'master'    => ['nama'],
    ];
    foreach ($petaTab as $tab => $fields) {
        foreach ($fields as $f) {
            if ($errors->has($f)) { $tabError = $tab; break 2; }
        }
    }

    $maint = $aktif('mode_pemeliharaan');
    $jumlahAman = collect(['aman_captcha', 'aman_ip', 'aman_backup'])->filter(fn ($k) => $aktif($k))->count();
    $logoUrl = !empty($p['logo_platform']) ? asset('storage/' . $p['logo_platform']) : null;
@endphp

@if (session('success'))
    <div class="alert success">{{ session('success') }}</div>
@endif
@if (session('error'))
    <div class="alert danger">{{ session('error') }}</div>
@endif
@if ($errors->any())
    <div class="alert danger">{{ $errors->first() }}</div>
@endif

<form id="konfig-form" method="POST" action="{{ route('admin.konfigurasi.update') }}" enctype="multipart/form-data">
    @csrf
    @method('PUT')

    {{-- ============ 4 KARTU STATUS GRADASI + SPARKLINE ============ --}}
    <section class="p-stats v3-p-stats">
        <div class="p-stat v3-p-stat kc kc-sys {{ $maint ? 'is-maint' : '' }}" id="card-sys">
            <div class="p-stat-top">
                <span>Status Sistem</span>
                <span class="p-icon"><x-admin.icon name="radio" :size="15" /></span>
            </div>
            <strong><span id="sys-value">{{ $maint ? 'Pemeliharaan' : 'Aktif / Online' }}</span></strong>
            <div class="v3-ps-foot">
                <small id="sys-sub">{{ $maint ? 'Akses publik dibatasi' : 'Layanan berjalan normal' }}</small>
                <svg viewBox="0 0 100 40" preserveAspectRatio="none" class="v3-ps-spark">
                    <path d="M0,32 C25,30 45,22 70,18 C85,15 95,12 100,10 L100,40 L0,40 Z" fill="rgba(255,255,255,.18)"/>
                    <path d="M0,32 C25,30 45,22 70,18 C85,15 95,12 100,10" fill="none" stroke="rgba(255,255,255,.88)" stroke-width="2.2" stroke-linecap="round" vector-effect="non-scaling-stroke"/>
                </svg>
            </div>
        </div>

        <div class="p-stat v3-p-stat kc kc-ver">
            <div class="p-stat-top">
                <span>Versi Platform</span>
                <span class="p-icon"><x-admin.icon name="trend" :size="15" /></span>
            </div>
            <strong>{{ $versi }}</strong>
            <div class="v3-ps-foot">
                <small>Versi terbaru</small>
                <svg viewBox="0 0 100 40" preserveAspectRatio="none" class="v3-ps-spark">
                    <path d="M0,34 C30,32 50,26 75,20 C88,16 95,14 100,12 L100,40 L0,40 Z" fill="rgba(255,255,255,.18)"/>
                    <path d="M0,34 C30,32 50,26 75,20 C88,16 95,14 100,12" fill="none" stroke="rgba(255,255,255,.88)" stroke-width="2.2" stroke-linecap="round" vector-effect="non-scaling-stroke"/>
                </svg>
            </div>
        </div>

        <div class="p-stat v3-p-stat kc kc-sec">
            <div class="p-stat-top">
                <span>Keamanan</span>
                <span class="p-icon"><x-admin.icon name="shield" :size="15" /></span>
            </div>
            <strong id="sec-value">{{ $jumlahAman }} / 3 Proteksi Aktif</strong>
            <div class="v3-ps-foot">
                <small id="sec-sub">{{ $jumlahAman === 3 ? 'Semua proteksi aktif' : ($jumlahAman === 2 ? 'Proteksi Standar' : 'Perlu ditinjau') }}</small>
                <svg viewBox="0 0 100 40" preserveAspectRatio="none" class="v3-ps-spark">
                    <path d="M0,35 C35,34 55,28 75,22 C88,18 95,19 100,18 L100,40 L0,40 Z" fill="rgba(255,255,255,.18)"/>
                    <path d="M0,35 C35,34 55,28 75,22 C88,18 95,19 100,18" fill="none" stroke="rgba(255,255,255,.88)" stroke-width="2.2" stroke-linecap="round" vector-effect="non-scaling-stroke"/>
                </svg>
            </div>
        </div>

        <div class="p-stat v3-p-stat kc kc-mnt">
            <div class="p-stat-top">
                <span>Mode Pemeliharaan</span>
                <label class="switch">
                    <input type="checkbox" name="mode_pemeliharaan" value="1" @checked($maint)>
                    <span class="slider"></span>
                </label>
            </div>
            <strong id="mnt-value">{{ $maint ? 'Aktif' : 'Nonaktif' }}</strong>
            <div class="v3-ps-foot">
                <small id="mnt-sub">{{ $maint ? 'Mode maintenance menyala' : 'Platform terbuka untuk publik' }}</small>
                <svg viewBox="0 0 100 40" preserveAspectRatio="none" class="v3-ps-spark">
                    <path d="M0,35 C30,35 55,24 75,22 C88,21 95,24 100,25 L100,40 L0,40 Z" fill="rgba(255,255,255,.18)"/>
                    <path d="M0,35 C30,35 55,24 75,22 C88,21 95,24 100,25" fill="none" stroke="rgba(255,255,255,.88)" stroke-width="2.2" stroke-linecap="round" vector-effect="non-scaling-stroke"/>
                </svg>
            </div>
        </div>
    </section>

    {{-- ============ TAB BAR GLASS ============ --}}
    <nav class="k-tabs v3-k-tabs" role="tablist">
        <button type="button" class="k-tab active" data-tab="umum">Umum</button>
        <button type="button" class="k-tab" data-tab="transaksi">Transaksi</button>
        <button type="button" class="k-tab" data-tab="pembayaran">Pembayaran</button>
        <button type="button" class="k-tab" data-tab="keamanan">Fitur &amp; Keamanan</button>
        <button type="button" class="k-tab" data-tab="master">Master Data</button>
    </nav>

    {{-- ---------- TAB: UMUM ---------- --}}
    <section class="k-panel active" data-panel="umum">
        <div class="k-split">
            <div class="k-card v3-k-card v3-accent-cyan">
                <h2 class="k-h">Identitas Platform</h2>
                <p class="k-sub">Nama dan kontak yang tampil ke pembeli dan penjual.</p>
                <div class="k-fields">
                    <div class="field v3-field">
                        <label for="nama_platform">Nama Platform</label>
                        <input id="nama_platform" name="nama_platform" value="{{ $nilai('nama_platform') }}">
                        @error('nama_platform') <p class="err">{{ $message }}</p> @enderror
                    </div>
                    <div class="field v3-field">
                        <label for="email_dukungan">Email Dukungan</label>
                        <input id="email_dukungan" type="email" name="email_dukungan" value="{{ $nilai('email_dukungan') }}">
                        @error('email_dukungan') <p class="err">{{ $message }}</p> @enderror
                    </div>
                    <div class="field v3-field">
                        <label for="telepon">Nomor Telepon</label>
                        <input id="telepon" name="telepon" value="{{ $nilai('telepon') }}" placeholder="08xx-xxxx-xxxx">
                        @error('telepon') <p class="err">{{ $message }}</p> @enderror
                    </div>
                    <div class="field v3-field full">
                        <label for="alamat">Alamat Kantor</label>
                        <textarea id="alamat" name="alamat" rows="3" placeholder="Jl. ...">{{ $nilai('alamat') }}</textarea>
                        @error('alamat') <p class="err">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div style="margin-top: 14px;">
                    <button type="submit" class="btn add lg v3-btn-add">Simpan Perubahan</button>
                </div>
            </div>

            <div class="k-card v3-k-card v3-accent-pink">
                <h2 class="k-h">Logo &amp; Favicon</h2>
                <p class="k-sub">Gambar persegi, minimal 256 × 256 px.</p>
                <div class="k-drop">
                    <div class="k-preview v3-k-preview" id="logo-preview">
                        @if ($logoUrl)
                            <img src="{{ $logoUrl }}" alt="Logo Platform" style="width:100%; height:100%; object-fit:cover; border-radius:inherit;">
                        @else
                            <x-admin.icon name="globe" :size="28" />
                        @endif
                    </div>
                    <div>
                        <label class="k-btn v3-btn-upload" for="logo-input">Unggah Baru</label>
                        <input id="logo-input" name="logo" type="file" accept="image/*" hidden>
                        <p class="k-hint">Format PNG/JPG/WebP maks. 2 MB. Klik Simpan Perubahan setelah memilih file.</p>
                        @error('logo') <p class="err">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ---------- TAB: TRANSAKSI ---------- --}}
    <section class="k-panel" data-panel="transaksi">
        <div class="k-card v3-k-card v3-accent-cyan">
            <h2 class="k-h">Pengaturan Transaksi</h2>
            <p class="k-sub">Aturan yang berlaku untuk semua pesanan di platform.</p>
            <div class="k-fields three">
                <div class="field v3-field">
                    <label for="min_transaksi">Minimal Transaksi</label>
                    <div class="k-affix pre">
                        <em>Rp</em>
                        <input id="min_transaksi" type="number" min="0" step="1" name="min_transaksi" value="{{ $nilai('min_transaksi') }}">
                    </div>
                    @error('min_transaksi') <p class="err">{{ $message }}</p> @enderror
                </div>
                <div class="field v3-field">
                    <label for="biaya_penanganan">Default Biaya Penanganan</label>
                    <div class="k-affix suf">
                        <input id="biaya_penanganan" type="number" min="0" max="100" step="0.1" name="biaya_penanganan" value="{{ $nilai('biaya_penanganan') }}">
                        <em>%</em>
                    </div>
                    @error('biaya_penanganan') <p class="err">{{ $message }}</p> @enderror
                </div>
                <div class="field v3-field">
                    <label for="batas_konfirmasi">Batas Waktu Konfirmasi Pembayaran</label>
                    <div class="k-affix suf">
                        <input id="batas_konfirmasi" type="number" min="1" max="720" step="1" name="batas_konfirmasi" value="{{ $nilai('batas_konfirmasi') }}">
                        <em>jam</em>
                    </div>
                    @error('batas_konfirmasi') <p class="err">{{ $message }}</p> @enderror
                </div>
            </div>
            <div style="margin-top: 14px;">
                <button type="submit" class="btn add lg v3-btn-add">Simpan Perubahan</button>
            </div>
        </div>
    </section>

    {{-- ---------- TAB: PEMBAYARAN ---------- --}}
    <section class="k-panel" data-panel="pembayaran">
        <div class="k-card v3-k-card v3-accent-cyan">
            <h2 class="k-h">Metode Pembayaran &amp; Gateway</h2>
            <p class="k-sub">Aktifkan metode yang boleh dipakai pembeli saat checkout.</p>

            @foreach ([
                ['bayar_va',       'Virtual Account (Pembayaran Otomatis)', 'Pembeli membayar lewat nomor VA bank, terverifikasi otomatis.', 'card',   'green'],
                ['bayar_ewallet',  'E-Wallet',                              'Pembayaran lewat dompet digital seperti GoPay, OVO, dan DANA.',   'wallet', 'violet'],
                ['bayar_transfer', 'Transfer Bank Manual',                  'Pembeli mengunggah bukti transfer, lalu diverifikasi manual.',    'bank',   'amber'],
            ] as [$kunci, $judul, $ket, $ikon, $warna])
                <div class="k-row v3-k-row">
                    <span class="k-ico {{ $warna }}"><x-admin.icon :name="$ikon" :size="18" /></span>
                    <div class="k-txt"><strong>{{ $judul }}</strong><span>{{ $ket }}</span></div>
                    <button type="button" class="k-btn v3-btn-ghost" data-soon="Konfigurasi API aktif setelah modul pembayaran terhubung.">Konfigurasi API</button>
                    <label class="switch">
                        <input type="checkbox" name="{{ $kunci }}" value="1" @checked($aktif($kunci))>
                        <span class="slider"></span>
                    </label>
                </div>
            @endforeach
        </div>
    </section>

    {{-- ---------- TAB: FITUR & KEAMANAN ---------- --}}
    <section class="k-panel" data-panel="keamanan">
        <div class="k-split even">
            <div class="k-card v3-k-card v3-accent-cyan">
                <h2 class="k-h">Fitur Unggulan &amp; Layanan</h2>
                <p class="k-sub">Fitur tambahan yang tersedia untuk pengguna.</p>
                @foreach ([
                    ['fitur_kalkulator',  'Kalkulator Dosis Pupuk',  'Hitung kebutuhan pupuk per hektare untuk pembeli.', 'calc',  'green'],
                    ['fitur_stok_kritis', 'Peringatan Stok Kritis',  'Kirim notifikasi ke penjual saat stok menipis.',    'alert', 'amber'],
                ] as [$kunci, $judul, $ket, $ikon, $warna])
                    <div class="k-row v3-k-row">
                        <span class="k-ico {{ $warna }}"><x-admin.icon :name="$ikon" :size="18" /></span>
                        <div class="k-txt"><strong>{{ $judul }}</strong><span>{{ $ket }}</span></div>
                        <label class="switch">
                            <input type="checkbox" name="{{ $kunci }}" value="1" @checked($aktif($kunci))>
                            <span class="slider"></span>
                        </label>
                    </div>
                @endforeach
            </div>

            <div class="k-card v3-k-card v3-accent-pink">
                <h2 class="k-h">Keamanan &amp; Server</h2>
                <p class="k-sub">Perlindungan akses dan cadangan data.</p>
                @foreach ([
                    ['aman_captcha', 'Gunakan Captcha saat Login',   'Mengurangi percobaan login otomatis oleh bot.', 'shield',   'blue'],
                    ['aman_ip',      'Pembatasan Akses IP',          'Batasi panel admin hanya dari IP tertentu.',    'server',   'violet'],
                    ['aman_backup',  'Backup Database Otomatis',     'Cadangan data terjadwal setiap hari.',          'database', 'green'],
                ] as [$kunci, $judul, $ket, $ikon, $warna])
                    <div class="k-row v3-k-row">
                        <span class="k-ico {{ $warna }}"><x-admin.icon :name="$ikon" :size="18" /></span>
                        <div class="k-txt"><strong>{{ $judul }}</strong><span>{{ $ket }}</span></div>
                        <label class="switch">
                            <input type="checkbox" name="{{ $kunci }}" value="1" @checked($aktif($kunci))>
                            <span class="slider"></span>
                        </label>
                    </div>
                @endforeach
                <a href="{{ route('admin.konfigurasi.backup') }}" class="k-btn v3-btn-upload mt" style="display:inline-flex; align-items:center; gap:6px; text-decoration:none;">
                    <x-admin.icon name="database" :size="14" /> Backup Sekarang (.SQL)
                </a>
            </div>
        </div>
    </section>

    {{-- ---------- TAB: MASTER DATA ---------- --}}
    <section class="k-panel" data-panel="master">
        <div class="k-split even">
            {{-- KARTU 1: KATEGORI PRODUK --}}
            <div class="k-card v3-k-card v3-accent-cyan">
                <div class="k-card-head">
                    <span class="k-ico blue"><x-admin.icon name="tag" :size="18" /></span>
                    <div class="k-txt"><strong>Kategori Produk</strong><span>Dipakai penjual saat menambah produk.</span></div>
                    <button type="button" class="k-btn v3-btn-upload sm"
                            onclick="bukaModalMaster('Tambah Kategori Produk', '{{ route('admin.konfigurasi.kategori.store') }}', 'POST', '')">
                        <x-admin.icon name="plus" :size="13" /> Tambah
                    </button>
                </div>

                <table class="table compact-md">
                    <thead>
                        <tr><th>Nama</th><th>Dipakai</th><th class="center">Aksi</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($kategori as $row)
                            <tr>
                                <td>{{ $row->nama }}</td>
                                <td>{{ $row->produk_count ?? 0 }} produk</td>
                                <td class="center">
                                    <div class="ab-group">
                                        <button type="button" class="btn v3-btn-edit"
                                                onclick="bukaModalMaster('Edit Kategori Produk', '{{ route('admin.konfigurasi.kategori.update', $row->id) }}', 'PUT', @js($row->nama))">
                                            Edit
                                        </button>
                                        <button type="button" class="btn v3-btn-del"
                                                onclick="hapusMaster('{{ route('admin.konfigurasi.kategori.destroy', $row->id) }}', 'kategori {{ $row->nama }}')">
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="empty">Belum ada kategori produk.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- KARTU 2: SATUAN PRODUK --}}
            <div class="k-card v3-k-card v3-accent-cyan">
                <div class="k-card-head">
                    <span class="k-ico violet"><x-admin.icon name="layers" :size="18" /></span>
                    <div class="k-txt"><strong>Satuan Produk</strong><span>Contoh: Sak, Pcs, Pasang, Liter. Tampil di kolom stok.</span></div>
                    <button type="button" class="k-btn v3-btn-upload sm"
                            onclick="bukaModalMaster('Tambah Satuan Produk', '{{ route('admin.konfigurasi.satuan.store') }}', 'POST', '')">
                        <x-admin.icon name="plus" :size="13" /> Tambah
                    </button>
                </div>

                <table class="table compact-md">
                    <thead>
                        <tr><th>Nama</th><th>Status</th><th class="center">Aksi</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($satuan as $row)
                            <tr>
                                <td>{{ $row->nama }}</td>
                                <td>Aktif</td>
                                <td class="center">
                                    <div class="ab-group">
                                        <button type="button" class="btn v3-btn-edit"
                                                onclick="bukaModalMaster('Edit Satuan Produk', '{{ route('admin.konfigurasi.satuan.update', $row->id) }}', 'PUT', @js($row->nama))">
                                            Edit
                                        </button>
                                        <button type="button" class="btn v3-btn-del"
                                                onclick="hapusMaster('{{ route('admin.konfigurasi.satuan.destroy', $row->id) }}', 'satuan {{ $row->nama }}')">
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="empty">Belum ada satuan produk.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    {{-- Bar simpan melayang: muncul saat ada perubahan --}}
    <div class="k-savebar v3-savebar" id="savebar">
        <span>Ada perubahan yang belum disimpan</span>
        <button type="reset" class="k-btn ghost-dark">Reset</button>
        <button type="submit" class="btn add lg v3-btn-add"><x-admin.icon name="save" :size="14" /> Simpan Perubahan</button>
    </div>
</form>

{{-- MODAL TAMBAH / EDIT MASTER DATA --}}
<div id="modal-master" style="display:none; position:fixed; inset:0; background:rgba(9,11,23,.72); backdrop-filter:blur(6px); z-index:999; align-items:center; justify-content:center; padding:16px;">
    <div style="width:100%; max-width:420px; background:#191d36; border:1px solid rgba(255,255,255,.14); border-radius:18px; padding:24px; color:#f8fafc; box-shadow:0 24px 60px rgba(0,0,0,.5);">
        <h3 id="modal-master-title" style="font-size:17px; font-weight:700; margin-bottom:14px;">Tambah Data</h3>
        <form id="form-master" method="POST" action="">
            @csrf
            <input type="hidden" name="_method" id="form-master-method" value="POST">
            <div class="field v3-field" style="margin-bottom:16px;">
                <label for="input-master-nama">Nama</label>
                <input id="input-master-nama" name="nama" required placeholder="Masukkan nama...">
            </div>
            <div style="display:flex; justify-content:flex-end; gap:8px;">
                <button type="button" class="k-btn v3-btn-ghost" onclick="tutupModalMaster()">Batal</button>
                <button type="submit" class="btn add v3-btn-add">Simpan</button>
            </div>
        </form>
    </div>
</div>

{{-- FORM HAPUS TERSEMBUNYI UNTUK MASTER DATA --}}
<form id="form-master-delete" method="POST" action="" style="display:none;">
    @csrf
    @method('DELETE')
</form>

<div class="k-toast v3-toast" id="toast"></div>

<script>
(function () {
    var form = document.getElementById('konfig-form');
    var bar = document.getElementById('savebar');
    var toastEl = document.getElementById('toast');
    var timer;

    /* ---- Tab ---- */
    var tabs = [].slice.call(document.querySelectorAll('[data-tab]'));
    var panels = [].slice.call(document.querySelectorAll('[data-panel]'));
    function show(name) {
        tabs.forEach(function (t) { t.classList.toggle('active', t.dataset.tab === name); });
        panels.forEach(function (p) { p.classList.toggle('active', p.dataset.panel === name); });
        try { localStorage.setItem('konfig-tab', name); } catch (e) {}
    }
    tabs.forEach(function (t) { t.addEventListener('click', function () { show(t.dataset.tab); }); });

    var forceTab = @json($tabError);
    var saved = null;
    try { saved = localStorage.getItem('konfig-tab'); } catch (e) {}
    var awal = forceTab || saved;
    if (awal && tabs.some(function (t) { return t.dataset.tab === awal; })) show(awal);

    /* ---- Kartu status hidup ---- */
    var maint = form.elements['mode_pemeliharaan'];
    var aman = ['aman_captcha', 'aman_ip', 'aman_backup'].map(function (n) { return form.elements[n]; });
    function sync() {
        document.getElementById('sys-value').textContent = maint.checked ? 'Pemeliharaan' : 'Aktif / Online';
        document.getElementById('sys-sub').textContent = maint.checked ? 'Akses publik dibatasi' : 'Layanan berjalan normal';
        document.getElementById('card-sys').classList.toggle('is-maint', maint.checked);
        document.getElementById('mnt-value').textContent = maint.checked ? 'Aktif' : 'Nonaktif';
        document.getElementById('mnt-sub').textContent = maint.checked ? 'Mode maintenance menyala' : 'Platform terbuka untuk publik';
        var jml = aman.filter(function (c) { return c.checked; }).length;
        document.getElementById('sec-value').textContent = jml + ' / 3 Proteksi Aktif';
        document.getElementById('sec-sub').textContent = jml === 3 ? 'Semua proteksi aktif' : (jml === 2 ? 'Proteksi Standar' : 'Perlu ditinjau');
    }
    function ubah() { sync(); bar.classList.add('show'); }
    form.addEventListener('input', ubah);
    form.addEventListener('change', ubah);
    form.addEventListener('reset', function () {
        setTimeout(function () { sync(); bar.classList.remove('show'); }, 0);
    });

    /* ---- Notifikasi kecil ---- */
    function toast(msg) {
        toastEl.textContent = msg;
        toastEl.classList.add('show');
        clearTimeout(timer);
        timer = setTimeout(function () { toastEl.classList.remove('show'); }, 2800);
    }
    [].forEach.call(document.querySelectorAll('[data-soon]'), function (b) {
        b.addEventListener('click', function () { toast(b.dataset.soon); });
    });

    /* ---- Pratinjau logo ---- */
    var file = document.getElementById('logo-input');
    file.addEventListener('change', function () {
        if (!file.files[0]) return;
        var r = new FileReader();
        r.onload = function (e) {
            var box = document.getElementById('logo-preview');
            box.innerHTML = '';
            var img = document.createElement('img');
            img.src = e.target.result;
            img.style.width = '100%';
            img.style.height = '100%';
            img.style.objectFit = 'cover';
            img.style.borderRadius = 'inherit';
            box.appendChild(img);
            bar.classList.add('show');
        };
        r.readAsDataURL(file.files[0]);
    });
})();

function bukaModalMaster(judul, actionUrl, method, nilaiAwal) {
    document.getElementById('modal-master-title').textContent = judul;
    document.getElementById('form-master').action = actionUrl;
    document.getElementById('form-master-method').value = method;
    var input = document.getElementById('input-master-nama');
    input.value = nilaiAwal || '';
    document.getElementById('modal-master').style.display = 'flex';
    setTimeout(function () { input.focus(); }, 50);
}

function tutupModalMaster() {
    document.getElementById('modal-master').style.display = 'none';
}

function hapusMaster(actionUrl, label) {
    if (!confirm('Yakin ingin menghapus ' + label + '?')) return;
    var formDel = document.getElementById('form-master-delete');
    formDel.action = actionUrl;
    formDel.submit();
}
</script>
@endsection