@extends('seller.layout')

@section('title', 'Chat Pembeli')

@section('content')
@php
    $resolveAvatar = function ($user) {
        if (! $user) return null;
        $raw = $user->profile_photo_path
            ?? $user->avatar
            ?? $user->foto
            ?? $user->photo
            ?? session('user_avatar_' . $user->id);
        return $raw ? asset('storage/' . ltrim($raw, '/')) : null;
    };

    $cleanPreview = function ($rawMsg) {
        $text = preg_replace('/^\[PRODUK\|([^|\]]+)\|[^\]]*\]\s*/', 'Produk $1: ', (string) $rawMsg);
        $text = preg_replace('/^\[FOTO\|[^\]]+\]\s*/', '📷 Foto: ', $text);
        return \Illuminate\Support\Str::limit(trim($text) ?: 'Mengirim lampiran foto', 44);
    };
@endphp

<div class="page-head">
    <div>
        <h1>Chat Pembeli</h1>
        <p>Balas pertanyaan stok, spesifikasi produk, dan konfirmasi pesanan dari pembeli secara langsung.</p>
    </div>
</div>

@if ($buyers->isEmpty())
    <div class="panel sc-empty">
        <div class="sc-empty-ico">💬</div>
        <strong>Belum ada pesan masuk</strong>
        <span>Pertanyaan dari pembeli di halaman katalog akan langsung muncul di sini.</span>
    </div>
@else
    <div class="sc-shell">
        <aside class="sc-side">
            <div class="sc-side-head">
                <strong>Daftar Pembeli</strong>
                <span class="sc-side-count">{{ $buyers->count() }} Kontak</span>
            </div>
            <div class="sc-list">
                @foreach ($buyers as $b)
                    @php
                        $aktif     = $buyerAktif && $buyerAktif->id === $b->id;
                        $avatarUrl = $resolveAvatar($b);
                        $lastMsg   = $lastMessages[$b->id] ?? null;
                    @endphp
                    <a href="{{ route('seller.chat.index', ['buyer' => $b->id]) }}"
                       class="sc-contact {{ $aktif ? 'active' : '' }}">
                        @if ($avatarUrl)
                            <img src="{{ $avatarUrl }}" alt="{{ $b->name }}" class="sc-avatar">
                        @else
                            <span class="sc-avatar">{{ strtoupper(mb_substr($b->name, 0, 1)) }}</span>
                        @endif

                        <div class="sc-c-body">
                            <div class="sc-c-top">
                                <span class="sc-c-name">{{ $b->name }}</span>
                                @if ($lastMsg)
                                    <span class="sc-c-time">{{ $lastMsg->created_at->format('H:i') }}</span>
                                @endif
                            </div>
                            <div class="sc-c-prev">
                                {{ $lastMsg ? $cleanPreview($lastMsg->message) : $b->email }}
                            </div>
                        </div>

                        @if (($unreadMap[$b->id] ?? 0) > 0)
                            <span class="sc-unread">{{ $unreadMap[$b->id] }}</span>
                        @endif
                    </a>
                @endforeach
            </div>
        </aside>

        <section class="sc-main">
            @if ($buyerAktif)
                @php
                    $aktifAvatar   = $resolveAvatar($buyerAktif);
                    $lastDateLabel = null;
                @endphp

                <div class="sc-head">
                    <div class="sc-head-user">
                        @if ($aktifAvatar)
                            <img src="{{ $aktifAvatar }}" alt="{{ $buyerAktif->name }}" class="sc-avatar">
                        @else
                            <span class="sc-avatar">{{ strtoupper(mb_substr($buyerAktif->name, 0, 1)) }}</span>
                        @endif
                        <div>
                            <strong>{{ $buyerAktif->name }}</strong>
                            <span>{{ $buyerAktif->email }}</span>
                        </div>
                    </div>
                    <span class="sc-status-pill">
                        <span class="sc-status-dot"></span> Pembeli Terverifikasi
                    </span>
                </div>

                <div id="sellerChatBox" class="sc-body">
                    @foreach ($messages as $m)
                        @php
                            $isMe         = $m->sender_role === 'vendor';
                            $dateLabel    = $m->created_at->isToday() ? 'Hari Ini' : $m->created_at->format('d M Y');
                            $rawText      = (string) $m->message;
                            $prodCard     = null;
                            $fotoLampiran = null;
                            $isiPesan     = $rawText;

                            if (preg_match('/^\[PRODUK\|([^|\]]+)\|([^|\]]+)\|([^|\]]+)\|([^\]]*)\]\s*(.*)$/s', $rawText, $match)) {
                                $prodCard = [
                                    'nama'   => trim($match[1]),
                                    'harga'  => trim($match[2]),
                                    'satuan' => trim($match[3]),
                                    'foto'   => trim($match[4]),
                                ];
                                $isiPesan = trim($match[5]);
                            } elseif (preg_match('/^\[FOTO\|([^\]]+)\]\s*(.*)$/s', $rawText, $fMatch)) {
                                $fotoLampiran = trim($fMatch[1]);
                                $isiPesan     = trim($fMatch[2]);
                            }
                        @endphp

                        @if ($dateLabel !== $lastDateLabel)
                            <div class="sc-date-sep">{{ $dateLabel }}</div>
                            @php $lastDateLabel = $dateLabel; @endphp
                        @endif

                        <div class="sc-msg-row {{ $isMe ? 'me' : 'them' }}">
                            @if (! $isMe)
                                @if ($aktifAvatar)
                                    <img src="{{ $aktifAvatar }}" alt="{{ $buyerAktif->name }}" class="sc-msg-mini-av">
                                @else
                                    <span class="sc-msg-mini-av">{{ strtoupper(mb_substr($buyerAktif->name, 0, 1)) }}</span>
                                @endif
                            @endif

                            <div class="sc-bubble">
                                @if ($prodCard)
                                    <div class="sc-prod-card">
                                        @if ($prodCard['foto'] !== '')
                                            <img src="{{ $prodCard['foto'] }}" alt="{{ $prodCard['nama'] }}">
                                        @endif
                                        <div>
                                            <span class="sc-prod-badge">Produk Ditanyakan</span>
                                            <div class="sc-prod-title">{{ $prodCard['nama'] }}</div>
                                            <div class="sc-prod-price">{{ $prodCard['harga'] }} / {{ $prodCard['satuan'] }}</div>
                                        </div>
                                    </div>
                                @endif

                                @if ($fotoLampiran)
                                    <a href="{{ $fotoLampiran }}" target="_blank">
                                        <img src="{{ $fotoLampiran }}" alt="Lampiran foto" class="sc-chat-img">
                                    </a>
                                @endif

                                @if ($isiPesan !== '')
                                    <div>{!! nl2br(e($isiPesan)) !!}</div>
                                @endif

                                <div class="sc-meta">
                                    <span>{{ $m->created_at->format('H:i') }}</span>
                                    @if ($isMe)
                                        <span>{{ $m->is_read ? '· Dibaca' : '· Terkirim' }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="sc-quick">
                    <button type="button" data-quick-reply="Halo Kak, stok produk tersedia dan siap dikirim hari ini.">Stok Ready</button>
                    <button type="button" data-quick-reply="Bisa COD (Bayar di Tempat) maupun transfer ya Kak, silakan langsung checkout.">Bisa COD</button>
                    <button type="button" data-quick-reply="Pesanan sedang kami kemas dan segera diserahkan ke kurir. Terima kasih!">Sedang Dikemas</button>
                </div>

                <div id="scFilePreview" class="sc-file-preview">
                    <span id="scFileName">📎 Foto dipilih</span>
                    <button type="button" id="scCancelPhoto" class="sc-file-cancel">Batal</button>
                </div>

                <form method="POST" action="{{ route('seller.chat.kirim', $buyerAktif->id) }}" enctype="multipart/form-data" class="sc-form">
                    @csrf
                    <label for="scFotoInput" class="sc-attach-btn" title="Kirim foto produk / paket">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="3" width="18" height="18" rx="3"/>
                            <circle cx="8.5" cy="8.5" r="1.5"/>
                            <polyline points="21 15 16 10 5 21"/>
                        </svg>
                    </label>
                    <input type="file" id="scFotoInput" name="foto" accept="image/*" hidden>

                    <input type="text" id="scMsgInput" name="message" placeholder="Tulis balasan ke {{ $buyerAktif->name }}..." autocomplete="off" class="sc-input">
                    <button type="submit" class="sc-send-btn">
                        <span>Kirim</span>
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="22" y1="2" x2="11" y2="13"/>
                            <polygon points="22 2 15 22 11 13 2 9 22 2"/>
                        </svg>
                    </button>
                </form>
            @endif
        </section>
    </div>
@endif
@endsection