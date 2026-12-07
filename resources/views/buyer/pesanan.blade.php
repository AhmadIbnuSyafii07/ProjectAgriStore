@extends('layouts.layouts_buyer.buyer')
@section('title', 'Pesanan Saya')

@section('content')
<div class="bz-wrap" style="padding: 36px 0 60px;">
    <h1 style="font-family: 'Fraunces', serif; font-size: 28px; margin-bottom: 20px;">Pesanan Saya</h1>

    @if (session('success'))
        <div style="background:#dcfce7; color:#166534; padding:12px 16px; border-radius:10px; margin-bottom:16px;">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div style="background:#fee2e2; color:#991b1b; padding:12px 16px; border-radius:10px; margin-bottom:16px;">{{ session('error') }}</div>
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

            <div style="display:flex; justify-content:space-between; align-items:center; padding-top:10px; border-top:1px solid #f0ece3; font-size:14px; flex-wrap:wrap; gap:8px;">
                <span style="color:#6b665c;">Alamat: {{ $order->shipping_address }} @if($order->tracking_number) · <strong>Resi: {{ $order->tracking_number }}</strong> @endif</span>
                <strong style="font-size:16px;">Total: Rp {{ number_format($order->grand_total, 0, ',', '.') }}</strong>
            </div>

            {{-- Form Bayar & Upload Bukti jika status masih UNPAID atau REJECTED --}}
            @if (in_array($order->payment_status, ['unpaid', 'rejected'], true) && $order->order_status !== 'cancelled')
                @php
                    $batasBayar = $order->created_at->copy()->addHours($aturan['batas_konfirmasi'] ?? 24);
                @endphp
                <div style="margin-top:14px; padding:14px 16px; background:#faf8f4; border:1px dashed #d6d0c4; border-radius:12px;">
                    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:6px; margin-bottom:8px;">
                        <span style="font-size:13px; font-weight:600; color:#854d0e;">
                            {{ $order->payment_status === 'rejected' ? 'Bukti sebelumnya ditolak. Silakan unggah ulang bukti transfer:' : 'Selesaikan Pembayaran Anda:' }}
                        </span>
                        <span style="font-size:12px; color:#b91c1c; font-weight:600;">
                            Batas waktu: {{ $batasBayar->format('d M Y H:i') }} WIB ({{ $aturan['batas_konfirmasi'] ?? 24 }} jam)
                        </span>
                    </div>
                    <div style="font-size:13px; color:#4b463d; margin-bottom:10px;">
                        Transfer ke <strong>BRI VA: 880120001998827</strong> (a.n. PT SawitSupply Indonesia) atau scan QRIS sebesar <strong>Rp {{ number_format($order->grand_total, 0, ',', '.') }}</strong>.
                    </div>
                    <form method="POST" action="{{ route('buyer.pesanan.bayar', $order->id) }}" enctype="multipart/form-data" style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                        @csrf
                        <select name="payment_method" style="padding:7px 10px; border:1px solid #d6d0c4; border-radius:8px; font-size:13px;">
                            @foreach ($aturan['metode_pembayaran'] as $val => $label)
                                <option value="{{ $val }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        <input type="file" name="proof_file" accept="image/*" required style="font-size:13px;">
                        <button type="submit" style="padding:8px 14px; background:#4a3520; color:#fff; border:none; border-radius:8px; font-size:13px; font-weight:600; cursor:pointer;">
                            Kirim Bukti Pembayaran
                        </button>
                    </form>
                </div>
            @endif

            {{-- Tombol Konfirmasi Pesanan Diterima jika status SHIPPED --}}
            @if ($order->order_status === 'shipped')
                <div style="margin-top:14px; padding-top:12px; border-top:1px solid #f0ece3; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
                    <span style="font-size:13px; color:#6b665c;">Sudah menerima paket dengan baik?</span>
                    <form method="POST" action="{{ route('buyer.pesanan.selesai', $order->id) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" style="padding:8px 16px; background:#166534; color:#fff; border:none; border-radius:8px; font-size:13px; font-weight:600; cursor:pointer;">
                            Pesanan Diterima / Selesai
                        </button>
                    </form>
                </div>
            @endif
        </div>
    @empty
        <div style="background:#fff; border:1px solid #e7e2d8; border-radius:16px; padding:48px 24px; text-align:center;">
            <p style="color:#6b665c; margin-bottom:16px;">Belum ada riwayat pesanan.</p>
            <a href="{{ route('buyer.katalog') }}" class="bz-btn">Belanja Sekarang</a>
        </div>
    @endforelse
</div>
@endsection