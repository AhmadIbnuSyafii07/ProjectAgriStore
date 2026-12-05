@extends('layouts.layouts_admin.admin')

@section('title', 'Laporan Global')
@section('page_title', 'Laporan Global')
@section('subtitle', 'Analisis pendapatan dan performa seluruh platform.')

@section('content')
@php
    $persenVerif = $ringkasan['total_toko'] > 0
        ? round($ringkasan['vendor_aktif'] / $ringkasan['total_toko'] * 100)
        : 0;
    $naik = $ringkasan['pertumbuhan'] >= 0;

    $kartu = [
        ['Total Pendapatan Platform', 'Rp ' . number_format($ringkasan['pendapatan'], 0, ',', '.'), ($naik ? '+' : '') . $ringkasan['pertumbuhan'] . '% dari bulan lalu', 'trend', 'lp-c1', 'M0,32 C25,30 45,22 70,18 C85,15 95,12 100,10'],
        ['Total Transaksi Sukses',    number_format($ringkasan['transaksi'], 0, ',', '.'),         'Pesanan selesai',                                                     'check', 'lp-c2', 'M0,34 C30,32 50,26 75,20 C88,16 95,14 100,12'],
        ['Produk Terlaris',           $ringkasan['terlaris'] ?? '-',                               number_format($ringkasan['terjual'], 0, ',', '.') . ' terjual',          'star',  'lp-c3', 'M0,35 C35,34 55,28 75,22 C88,18 95,19 100,18'],
        ['Vendor Aktif',              $ringkasan['vendor_aktif'] . ' Toko',                        $persenVerif . '% dari ' . $ringkasan['total_toko'] . ' toko terverifikasi', 'store', 'lp-c4', 'M0,35 C30,35 55,24 75,22 C88,21 95,24 100,25'],
    ];
    $avColors = ['av-2', 'av-1', 'av-4', 'av-3', 'av-5'];
@endphp

{{-- ============ 4 KARTU RINGKASAN GRADASI + SPARKLINE ============ --}}
<section class="p-stats v3-p-stats">
    @foreach ($kartu as [$label, $val, $sub, $icon, $class, $sparkPath])
        <div class="p-stat v3-p-stat kc {{ $class }}">
            <div class="p-stat-top">
                <span>{{ $label }}</span>
                <span class="p-icon"><x-admin.icon :name="$icon" :size="15" /></span>
            </div>
            <strong class="{{ $class === 'lp-c3' ? 'v3-lp-terlaris' : '' }}">{{ $val }}</strong>
            <div class="v3-ps-foot">
                <small>{{ $sub }}</small>
                <svg viewBox="0 0 100 40" preserveAspectRatio="none" class="v3-ps-spark">
                    <path d="{{ $sparkPath }} L100,40 L0,40 Z" fill="rgba(255,255,255,.18)"/>
                    <path d="{{ $sparkPath }}" fill="none" stroke="rgba(255,255,255,.88)" stroke-width="2.2" stroke-linecap="round" vector-effect="non-scaling-stroke"/>
                </svg>
            </div>
        </div>
    @endforeach
</section>

{{-- ============ FILTER BAR GLASS ============ --}}
<form method="GET" action="{{ route('admin.laporan') }}" class="lp-filter v3-lp-filter" id="lp-form">
    <div class="lp-date v3-lp-date">
        <x-admin.icon name="calendar" :size="14" />
        <input type="date" name="dari" value="{{ $dari->toDateString() }}" aria-label="Dari tanggal">
        <span>–</span>
        <input type="date" name="sampai" value="{{ $sampai->toDateString() }}" aria-label="Sampai tanggal">
    </div>

    <div class="lp-presets v3-lp-presets">
        <button type="button" data-preset="30">30 Hari</button>
        <button type="button" data-preset="bulan">Bulan Ini</button>
        <button type="button" data-preset="tahun" class="active">Tahun Ini</button>
    </div>

    <select name="kategori" class="lp-select v3-p-select" onchange="this.form.submit()">
        <option value="">Semua Kategori</option>
        @foreach ($kategori as $k)
            <option value="{{ $k }}" @selected(request('kategori') === $k)>{{ $k }}</option>
        @endforeach
    </select>

    <button type="submit" class="btn-o v3-btn-o">Terapkan</button>

    <div class="lp-export">
        <button type="button" class="lp-btn pdf v3-btn-pdf" data-soon="Export PDF aktif setelah modul cetak terhubung.">Export PDF</button>
        <button type="button" class="lp-btn xls v3-btn-xls" data-soon="Export Excel aktif setelah modul cetak terhubung.">Export Excel</button>
    </div>
</form>

{{-- ============ GRAFIK ============ --}}
<section class="lp-grid">
    <div class="card v3-card lp-card">
        <div class="lp-card-head">
            <h2 class="card-title lp-title">Pertumbuhan Pendapatan &amp; Transaksi ({{ $sampai->year }})</h2>
            <div class="lp-legends v3-lp-legends">
                <button type="button" class="lp-leg" data-series="pendapatan"><i style="background:#38bdf8"></i> Pendapatan</button>
                <button type="button" class="lp-leg" data-series="transaksi"><i style="background:#8b5cf6"></i> Transaksi</button>
            </div>
        </div>
        <div class="lp-chart v3-lp-chart" id="lp-line">
            <div class="lp-empty" id="lp-line-empty">
                <span class="ic"><x-admin.icon name="chart" :size="20" /></span>
                <strong>Belum ada data transaksi</strong>
                <span>Grafik akan terisi otomatis saat pesanan masuk.</span>
            </div>
            <div class="lp-tip" id="lp-tip"></div>
        </div>
    </div>

    <div class="card v3-card lp-card">
        <div class="lp-card-head">
            <h2 class="card-title lp-title">Distribusi Penjualan per Kategori</h2>
        </div>
        <div class="lp-donut v3-lp-donut" id="lp-donut"></div>
        <ul class="lp-dl v3-lp-dl" id="lp-dl"></ul>
    </div>
</section>

{{-- ============ REKAP VENDOR ============ --}}
<section class="card v3-card lp-card">
    <div class="lp-card-head">
        <h2 class="card-title lp-title">Rekapitulasi Performa Vendor</h2>
        <span class="lp-note">Periode {{ $dari->locale('id')->translatedFormat('d M Y') }} – {{ $sampai->locale('id')->translatedFormat('d M Y') }}</span>
    </div>

    <table class="table lp-table">
        <thead>
            <tr>
                <th>Nama Vendor</th>
                <th>Total Produk</th>
                <th>Pesanan Selesai</th>
                <th>Total Omzet</th>
                <th>Kontribusi</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($vendor as $v)
                @php $kontribusi = $totalOmzet > 0 ? round($v->omzet / $totalOmzet * 100) : 0; @endphp
                <tr>
                    <td>
                        <div class="lp-vendor">
                            <span class="lp-av {{ $avColors[$loop->index % count($avColors)] }}">
                                {{ strtoupper(mb_substr($v->nama, 0, 1)) }}
                            </span>
                            <div>
                                <strong>{{ $v->nama }}</strong>
                                @if ($v->wilayah && $v->wilayah !== '-')
                                    <span class="sub">{{ $v->wilayah }}</span>
                                @endif
                            </div>
                        </div>
                    </td>
                    <td>{{ number_format($v->produk, 0, ',', '.') }}</td>
                    <td>{{ number_format($v->pesanan, 0, ',', '.') }}</td>
                    <td class="td-price">Rp {{ number_format($v->omzet, 0, ',', '.') }}</td>
                    <td>
                        <div class="lp-bar v3-lp-bar"><span><i style="width: {{ $kontribusi }}%"></i></span><b>{{ $kontribusi }}%</b></div>
                    </td>
                    <td><span class="pill s-{{ $v->status }}"><i class="st-dot"></i>{{ ucfirst($v->status) }}</span></td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty">Belum ada vendor aktif. Vendor muncul di sini setelah toko disetujui di Kelola Toko.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="lp-foot v3-p-foot">
        <span>Menampilkan {{ $vendor->count() }} dari {{ $vendor->total() }} vendor aktif</span>
        {{ $vendor->links('pagination::bootstrap-4') }}
    </div>
</section>

<div class="k-toast v3-toast" id="lp-toast"></div>

<script>
(function () {
    const bulan = @json($grafik['bulan']);
    const real = { pendapatan: @json($grafik['pendapatan']), transaksi: @json($grafik['transaksi']) };
    const realDist = @json($distribusi);
    const warna = ['#6366f1', '#ec4899', '#38bdf8', '#f59e0b', '#10b981', '#a855f7'];
    const state = { show: { pendapatan: true, transaksi: true } };
    const NS = 'http://www.w3.org/2000/svg';

    const rp = v => v >= 1e9 ? (v / 1e9).toFixed(1).replace('.0', '') + ' M'
                 : v >= 1e6 ? Math.round(v / 1e6) + ' jt'
                 : v >= 1e3 ? Math.round(v / 1e3) + ' rb' : String(Math.round(v));
    const rpFull = v => 'Rp ' + Math.round(v).toLocaleString('id-ID');
    const nice = (max, fb) => {
        if (!(max > 0)) return fb;
        const e = Math.pow(10, Math.floor(Math.log10(max))), f = max / e;
        return (f <= 1 ? 1 : f <= 2 ? 2 : f <= 5 ? 5 : 10) * e;
    };
    function smooth(p) {
        let d = 'M' + p[0][0].toFixed(1) + ',' + p[0][1].toFixed(1);
        for (let i = 0; i < p.length - 1; i++) {
            const a = p[Math.max(i - 1, 0)], b = p[i], c = p[i + 1], e = p[Math.min(i + 2, p.length - 1)];
            d += ' C' + (b[0] + (c[0] - a[0]) / 6).toFixed(1) + ',' + (b[1] + (c[1] - a[1]) / 6).toFixed(1) +
                 ' ' + (c[0] - (e[0] - b[0]) / 6).toFixed(1) + ',' + (c[1] - (e[1] - b[1]) / 6).toFixed(1) +
                 ' ' + c[0].toFixed(1) + ',' + c[1].toFixed(1);
        }
        return d;
    }

    /* ---------- grafik garis/area ---------- */
    const wrap = document.getElementById('lp-line');
    const tip = document.getElementById('lp-tip');
    const emptyBox = document.getElementById('lp-line-empty');

    function renderLine() {
        const old = wrap.querySelector('svg');
        if (old) old.remove();

        const kosong = real.pendapatan.every(v => v === 0) && real.transaksi.every(v => v === 0);
        emptyBox.classList.toggle('show', kosong);

        const W = wrap.clientWidth || 600, H = wrap.clientHeight || 270;
        const m = { l: 46, r: 40, t: 14, b: 28 };
        const iw = W - m.l - m.r, ih = H - m.t - m.b, n = bulan.length;
        const maxP = nice(Math.max.apply(null, real.pendapatan), 100e6);
        const maxT = nice(Math.max.apply(null, real.transaksi), 100);
        const X = i => m.l + i * iw / (n - 1);
        const ptsP = real.pendapatan.map((v, i) => [X(i), m.t + ih - v / maxP * ih]);
        const ptsT = real.transaksi.map((v, i) => [X(i), m.t + ih - v / maxT * ih]);

        let s = '<defs>' +
            '<linearGradient id="gP" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#38bdf8" stop-opacity=".45"/><stop offset="1" stop-color="#38bdf8" stop-opacity="0"/></linearGradient>' +
            '<linearGradient id="gT" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#8b5cf6" stop-opacity=".4"/><stop offset="1" stop-color="#8b5cf6" stop-opacity="0"/></linearGradient></defs>';

        for (let g = 0; g <= 4; g++) {
            const y = m.t + ih - g * ih / 4;
            s += '<line x1="' + m.l + '" x2="' + (W - m.r) + '" y1="' + y + '" y2="' + y + '" stroke="rgba(255,255,255,0.07)" stroke-dasharray="' + (g ? '3 4' : '0') + '"/>' +
                 '<text x="' + (m.l - 8) + '" y="' + (y + 3.5) + '" text-anchor="end">' + rp(maxP * g / 4) + '</text>' +
                 '<text x="' + (W - m.r + 8) + '" y="' + (y + 3.5) + '">' + Math.round(maxT * g / 4) + '</text>';
        }
        bulan.forEach((b, i) => { s += '<text x="' + X(i) + '" y="' + (H - 8) + '" text-anchor="middle">' + b + '</text>'; });

        [['transaksi', ptsT, '#8b5cf6', 'gT'], ['pendapatan', ptsP, '#38bdf8', 'gP']].forEach(function (c) {
            if (!state.show[c[0]]) return;
            const d = smooth(c[1]);
            s += '<path class="lp-area" d="' + d + ' L' + c[1][n - 1][0] + ',' + (m.t + ih) + ' L' + c[1][0][0] + ',' + (m.t + ih) + ' Z" fill="url(#' + c[3] + ')"/>' +
                 '<path class="lp-linepath" pathLength="1" d="' + d + '" fill="none" stroke="' + c[2] + '" stroke-width="2.6" stroke-linecap="round"/>';
        });

        s += '<line id="hv" y1="' + m.t + '" y2="' + (m.t + ih) + '" stroke="rgba(255,255,255,0.25)" stroke-dasharray="3 3" opacity="0"/>' +
             '<circle id="hp" r="4.5" fill="#191d36" stroke="#38bdf8" stroke-width="2.5" opacity="0"/>' +
             '<circle id="ht" r="4.5" fill="#191d36" stroke="#8b5cf6" stroke-width="2.5" opacity="0"/>' +
             '<rect id="hr" x="' + m.l + '" y="' + m.t + '" width="' + iw + '" height="' + ih + '" fill="transparent"/>';

        const svg = document.createElementNS(NS, 'svg');
        svg.setAttribute('width', W); svg.setAttribute('height', H);
        svg.innerHTML = s;
        wrap.insertBefore(svg, wrap.firstChild);

        const hv = svg.querySelector('#hv'), hp = svg.querySelector('#hp'), ht = svg.querySelector('#ht'), hr = svg.querySelector('#hr');
        function off() { [hv, hp, ht].forEach(e => e.setAttribute('opacity', 0)); tip.style.opacity = 0; }
        hr.addEventListener('mousemove', function (ev) {
            const box = svg.getBoundingClientRect();
            const i = Math.max(0, Math.min(n - 1, Math.round((ev.clientX - box.left - m.l) / (iw / (n - 1)))));
            hv.setAttribute('x1', X(i)); hv.setAttribute('x2', X(i)); hv.setAttribute('opacity', 1);
            hp.setAttribute('cx', X(i)); hp.setAttribute('cy', ptsP[i][1]); hp.setAttribute('opacity', state.show.pendapatan ? 1 : 0);
            ht.setAttribute('cx', X(i)); ht.setAttribute('cy', ptsT[i][1]); ht.setAttribute('opacity', state.show.transaksi ? 1 : 0);
            tip.innerHTML = '<b>' + bulan[i] + '</b>' +
                (state.show.pendapatan ? '<br><span style="color:#38bdf8">●</span> ' + rpFull(real.pendapatan[i]) : '') +
                (state.show.transaksi ? '<br><span style="color:#a78bfa">●</span> ' + real.transaksi[i] + ' transaksi' : '');
            tip.style.left = X(i) + 'px';
            tip.style.top = Math.min(ptsP[i][1], ptsT[i][1]) + 'px';
            tip.style.opacity = 1;
        });
        hr.addEventListener('mouseleave', off);
    }

    /* ---------- donut ---------- */
    const donut = document.getElementById('lp-donut');
    const dl = document.getElementById('lp-dl');

    function renderDonut() {
        const items = realDist.map((d, i) => ({ k: d.kategori, v: d.nilai, c: warna[i % warna.length] }));
        const total = items.reduce((a, b) => a + b.v, 0);
        const R = 44, C = 2 * Math.PI * R;
        let off = 0, segs = '';
        items.forEach(function (it, i) {
            const len = total ? it.v / total * C : 0;
            if (len > 0) {
                const dash = Math.max(len - 2.5, 0.5);
                segs += '<circle class="seg" data-i="' + i + '" cx="60" cy="60" r="' + R + '" fill="none" stroke="' + it.c + '" stroke-width="15" ' +
                        'stroke-dasharray="0 ' + C + '" data-dash="' + dash + ' ' + (C - dash) + '" stroke-dashoffset="' + (-off) + '" transform="rotate(-90 60 60)" stroke-linecap="round"/>';
            }
            off += len;
        });
        donut.innerHTML =
            '<svg viewBox="0 0 120 120"><circle cx="60" cy="60" r="' + R + '" fill="none" stroke="rgba(255,255,255,0.08)" stroke-width="15"/>' + segs + '</svg>' +
            '<div class="lp-donut-c"><b id="dc-a">' + (total ? rp(total) : '0') + '</b><span id="dc-b">' + (total ? 'Total penjualan' : 'Belum ada data') + '</span></div>';

        requestAnimationFrame(function () {
            donut.querySelectorAll('.seg').forEach(function (c) { c.setAttribute('stroke-dasharray', c.dataset.dash); });
        });

        const a = donut.querySelector('#dc-a'), b = donut.querySelector('#dc-b');
        const base = [a.textContent, b.textContent];
        donut.querySelectorAll('.seg').forEach(function (c) {
            c.addEventListener('mouseenter', function () {
                const it = items[c.dataset.i];
                a.textContent = Math.round(it.v / total * 100) + '%'; b.textContent = it.k;
            });
            c.addEventListener('mouseleave', function () { a.textContent = base[0]; b.textContent = base[1]; });
        });

        dl.innerHTML = items.map(function (it) {
            const p = total ? Math.round(it.v / total * 100) : 0;
            return '<li><span><i style="background:' + it.c + '"></i>' + it.k + '</span><b>' + p + '%</b></li>';
        }).join('');
    }

    function renderAll() { renderLine(); renderDonut(); }

    document.querySelectorAll('[data-series]').forEach(function (b) {
        b.addEventListener('click', function () {
            const k = b.dataset.series;
            state.show[k] = !state.show[k];
            b.classList.toggle('off', !state.show[k]);
            renderLine();
        });
    });

    const form = document.getElementById('lp-form');
    const iso = d => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    document.querySelectorAll('[data-preset]').forEach(function (b) {
        b.addEventListener('click', function () {
            const t = new Date(); let f = new Date();
            if (b.dataset.preset === '30') f.setDate(t.getDate() - 29);
            if (b.dataset.preset === 'bulan') f = new Date(t.getFullYear(), t.getMonth(), 1);
            if (b.dataset.preset === 'tahun') f = new Date(t.getFullYear(), 0, 1);
            form.elements['dari'].value = iso(f);
            form.elements['sampai'].value = iso(t);
            form.submit();
        });
    });

    const toastEl = document.getElementById('lp-toast'); let timer;
    document.querySelectorAll('[data-soon]').forEach(function (b) {
        b.addEventListener('click', function () {
            toastEl.textContent = b.dataset.soon; toastEl.classList.add('show');
            clearTimeout(timer); timer = setTimeout(function () { toastEl.classList.remove('show'); }, 2800);
        });
    });

    let rz; window.addEventListener('resize', function () { clearTimeout(rz); rz = setTimeout(renderLine, 150); });
    renderAll();
})();
</script>
@endsection