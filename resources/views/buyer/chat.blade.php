@extends('layouts.layouts_buyer.buyer')

@section('title', 'Chat Penjual')

@section('content')
<div class="bz-wrap ag-chat-page">

    {{-- Banner Header Chat Penjual --}}
    <div class="ag-cart-banner">
        <div>
            <nav class="ag-kat-crumb" aria-label="Breadcrumb">
                <a href="{{ route('buyer.beranda') }}">Beranda</a>
                <span>/</span>
                <span>Chat Penjual</span>
            </nav>
            <h1>Chat Penjual Mitra</h1>
            <p>Tanyakan ketersediaan stok pupuk, spesifikasi alat panen, hingga estimasi pengiriman langsung ke toko penjual.</p>
        </div>
        @if (! $tokoList->isEmpty())
            <div class="ag-kat-count-box">
                <strong>{{ $tokoList->count() }}</strong>
                <span>Toko Mitra</span>
            </div>
        @endif
    </div>

    @if ($tokoList->isEmpty())
        <div class="ag-cart-empty">
            <div class="ag-empty-icon">
                <x-buyer.icon name="bell" :size="34" />
            </div>
            <h3>Belum ada toko mitra yang tersedia</h3>
            <p>Daftar penjual terverifikasi akan tampil di sini untuk dihubungi secara langsung.</p>
            <a href="{{ route('buyer.katalog') }}" class="ag-kc-submit" style="display:inline-flex; align-items:center; justify-content:center; width:auto; padding:0 28px; text-decoration:none;">
                Jelajahi Katalog Produk
            </a>
        </div>
    @else
        <div class="ag-chat-shell">
            {{-- Sidebar Daftar Toko --}}
            <aside class="ag-chat-sidebar">
                <div class="ag-cs-head">Daftar Toko Mitra</div>

                <div class="ag-cs-list">
                    @foreach ($tokoList as $t)
                        @php
                            $aktif    = $tokoAktif && $tokoAktif->vendor_id === $t->vendor_id;
                            $namaToko = preg_replace('/^(Toko\s+)+/i', 'Toko ', trim($t->nama_toko));
                            $inisial  = mb_strtoupper(mb_substr(preg_replace('/^Toko\s+/i', '', $namaToko), 0, 2));
                            $unread   = $unreadMap[$t->vendor_id] ?? 0;
                        @endphp
                        <a href="{{ route('buyer.chat', ['vendor' => $t->vendor_id]) }}"
                           class="ag-cs-item {{ $aktif ? 'is-active' : '' }}">
                            <div class="ag-cs-avatar">{{ $inisial }}</div>
                            <div class="ag-cs-info">
                                <div class="ag-cs-name">{{ $namaToko }}</div>
                                <div class="ag-cs-sub">{{ $t->wilayah ?: $t->pemilik }}</div>
                            </div>
                            @if ($unread > 0)
                                <span class="ag-cs-badge">{{ $unread }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            </aside>

            {{-- Ruang Obrolan --}}
            <section class="ag-chat-main">
                @if ($tokoAktif)
                    @php
                        $namaAktif    = preg_replace('/^(Toko\s+)+/i', 'Toko ', trim($tokoAktif->nama_toko));
                        $inisialAktif = mb_strtoupper(mb_substr(preg_replace('/^Toko\s+/i', '', $namaAktif), 0, 2));
                    @endphp

                    {{-- Header Toko Aktif --}}
                    <div class="ag-cm-head">
                        <div class="ag-cm-store">
                            <div class="ag-cs-avatar is-lg">{{ $inisialAktif }}</div>
                            <div>
                                <h3>{{ $namaAktif }}</h3>
                                <p>Pemilik: <strong>{{ $tokoAktif->pemilik }}</strong> {{ $tokoAktif->wilayah ? '· ' . $tokoAktif->wilayah : '' }}</p>
                            </div>
                        </div>
                        <span class="ag-ci-shop">Penjual Terverifikasi</span>
                    </div>

                    {{-- Area Gelembung Pesan --}}
                    <div id="chatBox" class="ag-cm-body">
                        @forelse ($messages as $m)
                            @php
                                $isMe = $m->sender_role === 'buyer';
                                $rawMsg = $m->message;
                                $prodCard = null;

                                // Deteksi pesan berformat kartu produk: [PRODUK|nama|harga|satuan|gambar] teks pesan
                                if (preg_match('/^\[PRODUK\|([^|]*)\|([^|]*)\|([^|]*)\|([^\]]*)\]\s*(.*)$/s', $rawMsg, $match)) {
                                    $prodCard = [
                                        'nama'   => $match[1],
                                        'harga'  => $match[2],
                                        'satuan' => $match[3],
                                        'gambar' => $match[4],
                                    ];
                                    $cleanText = $match[5];
                                } else {
                                    // Bersihkan sisa tanda bintang *...* lama agar tetap rapi
                                    $cleanText = preg_replace('/\*([^*]+)\*/', '$1', $rawMsg);
                                }
                            @endphp

                            <div class="ag-msg {{ $isMe ? 'is-me' : 'is-vendor' }}">
                                @if ($prodCard)
                                    <div class="ag-msg-pcard">
                                        <div class="ag-msg-pthumb">
                                            @if (! empty($prodCard['gambar']))
                                                <img src="{{ $prodCard['gambar'] }}" alt="{{ $prodCard['nama'] }}">
                                            @else
                                                <x-buyer.icon name="sack" :size="24" />
                                            @endif
                                        </div>
                                        <div class="ag-msg-pinfo">
                                            <span class="ag-msg-ptag">Produk yang Ditanyakan</span>
                                            <strong>{{ $prodCard['nama'] }}</strong>
                                            <span>{{ $prodCard['harga'] }} {{ $prodCard['satuan'] ? '/ ' . $prodCard['satuan'] : '' }}</span>
                                        </div>
                                    </div>
                                @endif

                                <div class="ag-msg-text">{{ $cleanText }}</div>
                                <div class="ag-msg-time">{{ $m->created_at->format('H:i') }}</div>
                            </div>
                        @empty
                            <div class="ag-cm-empty">
                                <div class="ag-cm-empty-icon">
                                    <x-buyer.icon name="bell" :size="28" />
                                </div>
                                <h4>Mulai obrolan dengan {{ $namaAktif }}</h4>
                                <p>Kirim pesan di bawah untuk menanyakan ketersediaan stok, harga grosir, atau jadwal pengiriman ke kebun Anda.</p>
                            </div>
                        @endforelse
                    </div>

                    {{-- Kartu Rujukan Produk Otomatis dengan Foto --}}
                    @if (request()->filled('produk'))
                        @php
                            $tanyaProduk = request('produk');
                            $tanyaHarga  = request('harga');
                            $tanyaSatuan = request('satuan');
                            $tanyaStok   = request('stok');
                            $tanyaGambar = request('gambar');
                            $tanyaText   = "Halo {$namaAktif}, saya tertarik dengan produk ini. Apakah stoknya masih tersedia?";
                            $pesanOtomatis = "[PRODUK|{$tanyaProduk}|{$tanyaHarga}|{$tanyaSatuan}|{$tanyaGambar}] {$tanyaText}";
                        @endphp
                        <div class="ag-chat-ref-card">
                            <div class="ag-crc-left">
                                <div class="ag-crc-thumb">
                                    @if (! empty($tanyaGambar))
                                        <img src="{{ $tanyaGambar }}" alt="{{ $tanyaProduk }}">
                                    @else
                                        <x-buyer.icon name="sack" :size="24" />
                                    @endif
                                </div>
                                <div class="ag-crc-info">
                                    <span class="ag-crc-tag">Produk yang Ditanyakan</span>
                                    <strong>{{ $tanyaProduk }}</strong>
                                    <span>{{ $tanyaHarga }} {{ $tanyaSatuan ? '/ ' . $tanyaSatuan : '' }} · Sisa stok: {{ $tanyaStok }}</span>
                                </div>
                            </div>

                            <form method="POST" action="{{ route('buyer.chat.kirim', $tokoAktif->vendor_id) }}">
                                @csrf
                                <input type="hidden" name="message" value="{{ $pesanOtomatis }}">
                                <button type="submit" class="ag-crc-send-btn">
                                    Kirim Detail Produk →
                                </button>
                            </form>
                        </div>
                    @endif

                    {{-- Form Kirim Pesan --}}
                    <form method="POST" action="{{ route('buyer.chat.kirim', $tokoAktif->vendor_id) }}" class="ag-cm-form">
                        @csrf
                        <input type="text" name="message" required
                               value="{{ request()->filled('produk') ? 'Halo ' . $namaAktif . ', saya ingin menanyakan ketersediaan stok ' . request('produk') . ' (' . request('harga') . ').' : '' }}"
                               placeholder="Tulis pesan ke {{ $namaAktif }}..."
                               autocomplete="off">
                        <button type="submit">Kirim Pesan →</button>
                    </form>
                @endif
            </section>
        </div>
    @endif
</div>

<script>
    var box = document.getElementById('chatBox');
    if (box) box.scrollTop = box.scrollHeight;
</script>
@endsection