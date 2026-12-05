@extends('seller.layout')

@section('title', 'Chat Pembeli')

@section('content')
<div class="page-head">
    <div>
        <h1>Chat Pembeli</h1>
        <p>Balas pertanyaan dan konfirmasi pesanan dari pembeli secara langsung.</p>
    </div>
</div>

@if ($buyers->isEmpty())
    <div class="panel" style="text-align:center; padding:48px 20px; color:#64748b;">
        Belum ada pesan masuk dari pembeli.
    </div>
@else
    <div class="panel" style="display:grid; grid-template-columns: 260px 1fr; padding:0; overflow:hidden; min-height:480px;">
        <div style="border-right:1px solid #e2e8f0; background:#f8fafc; padding:12px;">
            @foreach ($buyers as $b)
                @php $aktif = $buyerAktif && $buyerAktif->id === $b->id; @endphp
                <a href="{{ route('seller.chat.index', ['buyer' => $b->id]) }}"
                   style="display:flex; justify-content:space-between; align-items:center; padding:11px 12px; border-radius:10px; text-decoration:none; margin-bottom:4px; background:{{ $aktif ? '#0f172a' : 'transparent' }}; color:{{ $aktif ? '#fff' : '#0f172a' }};">
                    <div>
                        <div style="font-weight:600; font-size:14px;">{{ $b->name }}</div>
                        <div style="font-size:12px; opacity:0.75;">{{ $b->email }}</div>
                    </div>
                    @if (($unreadMap[$b->id] ?? 0) > 0)
                        <span class="badge">{{ $unreadMap[$b->id] }}</span>
                    @endif
                </a>
            @endforeach
        </div>

        <div style="display:flex; flex-direction:column; height:500px;">
            @if ($buyerAktif)
                <div style="padding:14px 20px; border-bottom:1px solid #e2e8f0;">
                    <strong>{{ $buyerAktif->name }}</strong>
                    <span style="font-size:12px; color:#64748b; margin-left:8px;">{{ $buyerAktif->email }}</span>
                </div>

                <div id="sellerChatBox" style="flex:1; padding:20px; overflow-y:auto; display:flex; flex-direction:column; gap:10px; background:#f8fafc;">
                    @foreach ($messages as $m)
                        @php $isMe = $m->sender_role === 'vendor'; @endphp
                        <div style="align-self:{{ $isMe ? 'flex-end' : 'flex-start' }}; max-width:72%; background:{{ $isMe ? '#0f172a' : '#e2e8f0' }}; color:{{ $isMe ? '#fff' : '#0f172a' }}; padding:10px 14px; border-radius:12px; font-size:14px;">
                            <div>{{ $m->message }}</div>
                            <div style="font-size:11px; opacity:0.7; margin-top:4px; text-align:right;">{{ $m->created_at->format('H:i') }}</div>
                        </div>
                    @endforeach
                </div>

                <form method="POST" action="{{ route('seller.chat.kirim', $buyerAktif->id) }}" style="padding:14px 16px; border-top:1px solid #e2e8f0; display:flex; gap:10px; background:#fff;">
                    @csrf
                    <input type="text" name="message" required placeholder="Tulis balasan ke {{ $buyerAktif->name }}..." autocomplete="off"
                           style="flex:1; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px;">
                    <button type="submit" class="btn btn-primary">Kirim</button>
                </form>
            @endif
        </div>
    </div>
@endif
<script>
    var sBox = document.getElementById('sellerChatBox');
    if (sBox) sBox.scrollTop = sBox.scrollHeight;
</script>
@endsection