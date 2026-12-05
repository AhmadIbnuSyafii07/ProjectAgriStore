@extends('layouts.layouts_buyer.buyer')

@section('title', 'Notifikasi Pesanan')

@section('content')
<div class="bz-wrap" style="padding: 36px 0 60px; max-width: 860px;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; flex-wrap:wrap; gap:10px;">
        <h1 style="font-family: 'Fraunces', serif; font-size: 28px; margin:0;">Notifikasi Pesanan</h1>
        @auth
            <a href="{{ route('buyer.pesanan') }}" style="font-size:14px; font-weight:600; color:#854d0e; text-decoration:none;">Lihat Semua Pesanan →</a>
        @endauth
    </div>

    @guest
        <div style="background:#fff; border:1px solid #e7e2d8; border-radius:16px; padding:48px 24px; text-align:center;">
            <p style="color:#6b665c; margin-bottom:16px;">Silakan masuk terlebih dahulu untuk melihat pembaruan status pesanan Anda.</p>
            <a href="{{ route('login') }}" class="bz-btn">Masuk ke Akun</a>
        </div>
    @else
        @forelse ($notifikasi as $n)
            <div style="background:#fff; border:1px solid #e7e2d8; border-left:5px solid {{ $n['warna'] }}; border-radius:14px; padding:18px 20px; margin-bottom:12px; display:flex; justify-content:space-between; align-items:flex-start; gap:16px;">
                <div>
                    <div style="display:flex; align-items:center; gap:8px; margin-bottom:6px; flex-wrap:wrap;">
                        <span style="font-size:12px; font-weight:600; padding:3px 10px; border-radius:99px; background:{{ $n['bg'] }}; color:{{ $n['warna'] }};">
                            {{ $n['badge'] }}
                        </span>
                        <strong style="font-size:15px; color:#1f1d18;">{{ $n['judul'] }}</strong>
                    </div>
                    <p style="margin:0 0 6px; font-size:14px; color:#4b463d; line-height:1.5;">{{ $n['pesan'] }}</p>
                    <div style="font-size:12px; color:#8a8275;">
                        Invoice: <strong>{{ $n['invoice'] }}</strong> · {{ $n['toko'] }} · Diperbarui {{ $n['waktu'] }}
                    </div>
                </div>
                <a href="{{ route('buyer.pesanan') }}" style="padding:7px 12px; border:1px solid #d6d0c4; border-radius:8px; font-size:13px; font-weight:600; color:#1f1d18; text-decoration:none; white-space:nowrap;">
                    Detail
                </a>
            </div>
        @empty
            <div style="background:#fff; border:1px solid #e7e2d8; border-radius:16px; padding:48px 24px; text-align:center;">
                <p style="color:#6b665c; margin-bottom:16px;">Belum ada notifikasi pesanan saat ini.</p>
                <a href="{{ route('buyer.katalog') }}" class="bz-btn">Mulai Belanja</a>
            </div>
        @endforelse
    @endguest
</div>
@endsection