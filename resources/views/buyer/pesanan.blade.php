@extends('layouts.layouts_buyer.buyer')
@section('title', 'Pesanan Saya')

@section('content')
<div class="bz-wrap" style="padding: 36px 0 60px;">
    <h1 style="font-family: 'Fraunces', serif; font-size: 28px; margin-bottom: 20px;">Pesanan Saya</h1>

    @if (session('success'))
        <div style="background:#dcfce7; color:#166534; padding:12px 16px; border-radius:10px; margin-bottom:16px;">{{ session('success') }}</div>
    @endif

    @forelse ($orders as $order)
        <div style="background:#fff; border:1px solid #e7e2d8; border-radius:16px; padding:20px; margin-bottom:16px;">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; padding-bottom:12px; border-bottom:1px solid #f0ece3;">
                <div>
                    <strong>{{ $order->order_number }}</strong>
                    <span style="color:#6b665c; font-size:13px; margin-left:8px;">{{ $namaTokoMap[$order->vendor_id] ?? ($order->vendor->name ?? 'Toko') }} · {{ $order->created_at->format('d M Y H:i') }}</span>
                </div>
                <div style="display:flex; gap:8px; font-size:12px; font-weight:600;">
                    <span style="padding:4px 10px; border-radius:99px; background:#fef3c7; color:#92400e;">Bayar: {{ strtoupper($order->payment_status) }}</span>
                    <span style="padding:4px 10px; border-radius:99px; background:#e0f2fe; color:#075985;">Status: {{ strtoupper($order->order_status) }}</span>
                </div>
            </div>

            <div style="padding:12px 0;">
                @foreach ($order->items as $item)
                    <div style="display:flex; justify-content:space-between; font-size:14px; margin-bottom:6px;">
                        <span>{{ $item->product->product_name ?? 'Produk' }} × {{ $item->quantity }}</span>
                        <span>Rp {{ number_format($item->price_at_purchase * $item->quantity, 0, ',', '.') }}</span>
                    </div>
                @endforeach
            </div>

            <div style="display:flex; justify-content:space-between; align-items:center; padding-top:10px; border-top:1px solid #f0ece3; font-size:14px;">
                <span style="color:#6b665c;">Alamat: {{ $order->shipping_address }} @if($order->tracking_number) · <strong>Resi: {{ $order->tracking_number }}</strong> @endif</span>
                <strong style="font-size:16px;">Total: Rp {{ number_format($order->grand_total, 0, ',', '.') }}</strong>
            </div>
        </div>
    @empty
        <div style="background:#fff; border:1px solid #e7e2d8; border-radius:16px; padding:48px 24px; text-align:center;">
            <p style="color:#6b665c; margin-bottom:16px;">Belum ada riwayat pesanan.</p>
            <a href="{{ route('buyer.katalog') }}" class="bz-btn">Belanja Sekarang</a>
        </div>
    @endforelse
</div>
@endsection