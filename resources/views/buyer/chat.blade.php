@extends('layouts.layouts_buyer.buyer')

@section('title', 'Chat Penjual')

@section('content')
<div class="bz-wrap" style="padding: 32px 0 60px;">
    <h1 style="font-family: 'Fraunces', serif; font-size: 28px; margin-bottom: 18px;">Chat Penjual</h1>

    @if ($tokoList->isEmpty())
        <div style="background:#fff; border:1px solid #e7e2d8; border-radius:16px; padding:48px 24px; text-align:center;">
            <p style="color:#6b665c;">Belum ada toko aktif yang tersedia untuk dihubungi.</p>
        </div>
    @else
        <div style="display:grid; grid-template-columns: 280px 1fr; gap:20px; background:#fff; border:1px solid #e7e2d8; border-radius:16px; overflow:hidden; min-height:480px;">
            {{-- Daftar Toko --}}
            <div style="border-right:1px solid #f0ece3; background:#faf8f4; padding:12px;">
                <div style="font-size:12px; font-weight:600; color:#8a8275; text-transform:uppercase; padding:6px 10px;">Daftar Toko Mitra</div>
                @foreach ($tokoList as $t)
                    @php $aktif = $tokoAktif && $tokoAktif->vendor_id === $t->vendor_id; @endphp
                    <a href="{{ route('buyer.chat', ['vendor' => $t->vendor_id]) }}"
                       style="display:flex; justify-content:space-between; align-items:center; padding:12px; border-radius:10px; text-decoration:none; margin-bottom:4px; background:{{ $aktif ? '#4a3520' : 'transparent' }}; color:{{ $aktif ? '#fff' : '#1f1d18' }};">
                        <div>
                            <div style="font-weight:600; font-size:14px;">{{ $t->nama_toko }}</div>
                            <div style="font-size:12px; opacity:0.75;">{{ $t->wilayah ?: $t->pemilik }}</div>
                        </div>
                        @if (($unreadMap[$t->vendor_id] ?? 0) > 0)
                            <span style="background:#eab308; color:#1f1d18; font-size:11px; font-weight:700; padding:2px 7px; border-radius:99px;">
                                {{ $unreadMap[$t->vendor_id] }}
                            </span>
                        @endif
                    </a>
                @endforeach
            </div>

            {{-- Ruang Obrolan --}}
            <div style="display:flex; flex-direction:column; height:520px;">
                @if ($tokoAktif)
                    <div style="padding:16px 20px; border-bottom:1px solid #f0ece3; display:flex; justify-content:space-between; align-items:center;">
                        <div>
                            <strong style="font-size:16px; color:#1f1d18;">{{ $tokoAktif->nama_toko }}</strong>
                            <div style="font-size:12px; color:#6b665c;">Pemilik: {{ $tokoAktif->pemilik }} {{ $tokoAktif->wilayah ? '· ' . $tokoAktif->wilayah : '' }}</div>
                        </div>
                    </div>

                    <div id="chatBox" style="flex:1; padding:20px; overflow-y:auto; display:flex; flex-direction:column; gap:10px; background:#fcfbf9;">
                        @forelse ($messages as $m)
                            @php $isMe = $m->sender_role === 'buyer'; @endphp
                            <div style="align-self:{{ $isMe ? 'flex-end' : 'flex-start' }}; max-width:72%; background:{{ $isMe ? '#4a3520' : '#f0ece3' }}; color:{{ $isMe ? '#fff' : '#1f1d18' }}; padding:10px 14px; border-radius:14px; font-size:14px; line-height:1.45;">
                                <div>{{ $m->message }}</div>
                                <div style="font-size:11px; opacity:0.7; margin-top:4px; text-align:right;">{{ $m->created_at->format('H:i') }}</div>
                            </div>
                        @empty
                            <div style="margin:auto; text-align:center; color:#8a8275; font-size:14px;">
                                Belum ada percakapan dengan <strong>{{ $tokoAktif->nama_toko }}</strong>.<br>Kirim pesan di bawah untuk menanyakan stok atau produk.
                            </div>
                        @endforelse
                    </div>

                    <form method="POST" action="{{ route('buyer.chat.kirim', $tokoAktif->vendor_id) }}" style="padding:14px 16px; border-top:1px solid #f0ece3; display:flex; gap:10px; background:#fff;">
                        @csrf
                        <input type="text" name="message" required placeholder="Tulis pesan ke {{ $tokoAktif->nama_toko }}..." autocomplete="off"
                               style="flex:1; padding:10px 14px; border:1px solid #d6d0c4; border-radius:10px; font-family:inherit;">
                        <button type="submit" style="padding:10px 20px; background:#4a3520; color:#fff; border:none; border-radius:10px; font-weight:600; cursor:pointer;">Kirim</button>
                    </form>
                @endif
            </div>
        </div>
    @endif
</div>
<script>
    var box = document.getElementById('chatBox');
    if (box) box.scrollTop = box.scrollHeight;
</script>
@endsection