@extends('layouts.layouts_buyer.buyer')

@section('title', 'Keranjang Belanja')

@section('content')
<div class="bz-wrap" style="padding: 36px 0 60px;">
    <h1 style="font-family: 'Fraunces', serif; font-size: 28px; margin-bottom: 20px;">Keranjang Belanja</h1>

    @if (session('success'))
        <div style="background:#dcfce7; color:#166534; padding:12px 16px; border-radius:10px; margin-bottom:16px;">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div style="background:#fee2e2; color:#991b1b; padding:12px 16px; border-radius:10px; margin-bottom:16px;">{{ session('error') }}</div>
    @endif

    @if (empty($items))
        <div style="background:#fff; border:1px solid #e7e2d8; border-radius:16px; padding:48px 24px; text-align:center;">
            <p style="color:#6b665c; margin-bottom:16px;">Keranjang belanja Anda masih kosong.</p>
            <a href="{{ route('buyer.katalog') }}" class="bz-btn">Mulai Belanja di Katalog</a>
        </div>
    @else
        <div style="display:grid; grid-template-columns: 1.6fr 1fr; gap:24px; align-items:start;">
            <div style="background:#fff; border:1px solid #e7e2d8; border-radius:16px; padding:20px;">
                @foreach ($items as $row)
                    @php $p = $row['product']; @endphp
                    <div style="display:flex; justify-content:space-between; align-items:center; gap:16px; padding:14px 0; border-bottom:1px solid #f0ece3;">
                        <div style="display:flex; align-items:center; gap:14px;">
                            <div style="width:64px; height:64px; border-radius:10px; background:#f5f0e6; display:flex; align-items:center; justify-content:center; overflow:hidden; flex-shrink:0;">
                                @if ($p->image_url)
                                    <img src="{{ $p->image_url }}" alt="{{ $p->product_name }}" style="width:100%; height:100%; object-fit:cover;">
                                @else
                                    <x-buyer.icon :name="$row['ikon']" :size="30" />
                                @endif
                            </div>
                            <div>
                                <div style="font-weight:600; color:#1f1d18;">{{ $p->product_name }}</div>
                                <div style="font-size:13px; color:#6b665c;">{{ $row['toko'] }} · Stok: {{ $p->stock }}</div>
                                <div style="font-weight:600; color:#854d0e; margin-top:4px;">Rp {{ number_format($p->price, 0, ',', '.') }}</div>
                            </div>
                        </div>

                        <div style="display:flex; align-items:center; gap:8px;">
                            <form method="POST" action="{{ route('buyer.keranjang.ubah', $p->id) }}" style="display:flex; align-items:center; gap:6px;">
                                @csrf @method('PATCH')
                                <input type="number" name="qty" value="{{ $row['qty'] }}" min="1" max="{{ $p->stock }}"
                                       style="width:64px; padding:6px 8px; border:1px solid #d6d0c4; border-radius:8px; text-align:center;">
                                <button type="submit" style="padding:6px 10px; border:1px solid #d6d0c4; background:#faf8f4; border-radius:8px; cursor:pointer; font-size:13px;">Ubah</button>
                            </form>

                            <form method="POST" action="{{ route('buyer.keranjang.hapus', $p->id) }}">
                                @csrf @method('DELETE')
                                <button type="submit" style="padding:6px 10px; border:1px solid #fecaca; background:#fef2f2; color:#b91c1c; border-radius:8px; cursor:pointer; font-size:13px;">Hapus</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>

            <div style="background:#fff; border:1px solid #e7e2d8; border-radius:16px; padding:22px;">
                <h3 style="font-size:18px; margin-bottom:14px;">Ringkasan & Checkout</h3>
                <div style="display:flex; justify-content:space-between; margin-bottom:16px; padding-bottom:14px; border-bottom:1px solid #f0ece3;">
                    <span style="color:#6b665c;">Total Belanja</span>
                    <strong style="font-size:18px; color:#1f1d18;">Rp {{ number_format($total, 0, ',', '.') }}</strong>
                </div>

                @auth
                    <form method="POST" action="{{ route('buyer.checkout') }}" enctype="multipart/form-data">
                        @csrf
                        <div style="margin-bottom:12px;">
                            <label style="display:block; font-size:13px; font-weight:600; margin-bottom:4px;">Alamat Pengiriman Kebun / Rumah *</label>
                            <textarea name="shipping_address" rows="3" required placeholder="Masukkan alamat lengkap pengiriman..."
                                      style="width:100%; padding:10px; border:1px solid #d6d0c4; border-radius:10px; font-family:inherit;">{{ old('shipping_address') }}</textarea>
                        </div>

                        <div style="margin-bottom:12px;">
                            <label style="display:block; font-size:13px; font-weight:600; margin-bottom:4px;">Metode Pembayaran *</label>
                            <select name="payment_method" required style="width:100%; padding:10px; border:1px solid #d6d0c4; border-radius:10px;">
                                <option value="Transfer Bank">Transfer Bank</option>
                                <option value="COD / Bayar di Tempat">COD / Bayar di Tempat</option>
                                <option value="QRIS">QRIS</option>
                            </select>
                        </div>

                        <div style="margin-bottom:16px;">
                            <label style="display:block; font-size:13px; font-weight:600; margin-bottom:4px;">Bukti Transfer (Opsional, JPG/PNG)</label>
                            <input type="file" name="proof_file" accept="image/*" style="font-size:13px;">
                        </div>

                        <button type="submit" style="width:100%; padding:12px; background:#4a3520; color:#fff; border:none; border-radius:10px; font-weight:600; cursor:pointer;">
                            Buat Pesanan Sekarang
                        </button>
                    </form>
                @else
                    <p style="font-size:14px; color:#6b665c; margin-bottom:12px;">Silakan masuk ke akun pembeli terlebih dahulu untuk menyelesaikan pesanan.</p>
                    <a href="{{ route('login') }}" style="display:block; text-align:center; padding:12px; background:#4a3520; color:#fff; border-radius:10px; font-weight:600; text-decoration:none;">
                        Masuk untuk Checkout
                    </a>
                @endauth
            </div>
        </div>
    @endif
</div>
@endsection