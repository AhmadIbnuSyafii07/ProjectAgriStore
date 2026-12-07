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
        @php
            $memenuhiMinimal = $subtotalBelanja >= $aturan['min_transaksi'];
            $kurangMinimal   = max(0, $aturan['min_transaksi'] - $subtotalBelanja);
            $metodeAktif     = $aturan['metode_pembayaran'];
        @endphp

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
                                @csrf
                                @method('PATCH')
                                <input type="number" name="qty" value="{{ $row['qty'] }}" min="1" max="{{ $p->stock }}"
                                       style="width:64px; padding:6px 8px; border:1px solid #d6d0c4; border-radius:8px; text-align:center;">
                                <button type="submit" style="padding:6px 10px; border:1px solid #d6d0c4; background:#faf8f4; border-radius:8px; cursor:pointer; font-size:13px;">Ubah</button>
                            </form>

                            <form method="POST" action="{{ route('buyer.keranjang.hapus', $p->id) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" style="padding:6px 10px; border:1px solid #fecaca; background:#fef2f2; color:#b91c1c; border-radius:8px; cursor:pointer; font-size:13px;">Hapus</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>

            <div style="background:#fff; border:1px solid #e7e2d8; border-radius:16px; padding:22px;">
                <h3 style="font-size:18px; margin-bottom:14px;">Ringkasan &amp; Checkout</h3>

                <div style="display:flex; justify-content:space-between; font-size:14px; margin-bottom:8px;">
                    <span style="color:#6b665c;">Subtotal Produk</span>
                    <span>Rp {{ number_format($subtotalBelanja, 0, ',', '.') }}</span>
                </div>

                <div style="display:flex; justify-content:space-between; font-size:14px; margin-bottom:12px;">
                    <span style="color:#6b665c;">Biaya Penanganan ({{ rtrim(rtrim(number_format($aturan['persen_biaya'], 2, '.', ''), '0'), '.') }}%)</span>
                    <span>Rp {{ number_format($biayaPenanganan, 0, ',', '.') }}</span>
                </div>

                <div style="display:flex; justify-content:space-between; margin-bottom:16px; padding-top:12px; padding-bottom:14px; border-top:1px solid #f0ece3; border-bottom:1px solid #f0ece3;">
                    <span style="font-weight:600; color:#1f1d18;">Total Tagihan</span>
                    <strong style="font-size:18px; color:#1f1d18;">Rp {{ number_format($total, 0, ',', '.') }}</strong>
                </div>

                @if (! $memenuhiMinimal)
                    <div style="background:#fef3c7; border:1px solid #fde68a; color:#92400e; padding:12px 14px; border-radius:10px; font-size:13px; margin-bottom:14px;">
                        Minimal belanja di {{ $umum['platform'] }} adalah <strong>Rp {{ number_format($aturan['min_transaksi'], 0, ',', '.') }}</strong>.
                        Tambahkan produk senilai <strong>Rp {{ number_format($kurangMinimal, 0, ',', '.') }}</strong> lagi untuk melanjutkan checkout.
                    </div>
                @endif

                @auth
                    @if (empty($metodeAktif))
                        <div style="background:#fee2e2; color:#991b1b; padding:12px 14px; border-radius:10px; font-size:13px;">
                            Seluruh metode pembayaran sedang dinonaktifkan sementara oleh admin.
                        </div>
                    @else
                        <form method="POST" action="{{ route('buyer.checkout') }}" enctype="multipart/form-data">
                            @csrf
                            <div style="margin-bottom:12px;">
                                <label style="display:block; font-size:13px; font-weight:600; margin-bottom:4px;">Alamat Pengiriman Kebun / Rumah *</label>
                                <textarea name="shipping_address" rows="3" required placeholder="Masukkan alamat lengkap pengiriman..."
                                          style="width:100%; padding:10px; border:1px solid #d6d0c4; border-radius:10px; font-family:inherit;">{{ old('shipping_address') }}</textarea>
                            </div>

                            <div style="margin-bottom:12px;">
                                <label style="display:block; font-size:13px; font-weight:600; margin-bottom:4px;">Metode Pembayaran *</label>
                                <select id="metodeBayar" name="payment_method" required style="width:100%; padding:10px; border:1px solid #d6d0c4; border-radius:10px;">
                                    @foreach ($metodeAktif as $val => $label)
                                        <option value="{{ $val }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            @if (isset($metodeAktif['Transfer Bank']))
                                <div id="infoTransfer" style="background:#faf8f4; border:1px solid #e7e2d8; border-radius:12px; padding:12px 14px; margin-bottom:12px;">
                                    <div style="font-size:12px; font-weight:600; color:#854d0e; margin-bottom:4px;">BRI Virtual Account (Rekening Bersama SawitSupply)</div>
                                    <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
                                        <strong id="noVaText" style="font-size:16px; letter-spacing:0.5px; color:#1f1d18;">880120001998827</strong>
                                        <button type="button" onclick="salinVa()" style="padding:4px 10px; font-size:12px; border:1px solid #d6d0c4; background:#fff; border-radius:6px; cursor:pointer;">Salin</button>
                                    </div>
                                    <div style="font-size:12px; color:#6b665c; margin-top:4px;">a.n. PT SawitSupply Indonesia · Nominal: <strong>Rp {{ number_format($total, 0, ',', '.') }}</strong></div>
                                </div>
                            @endif

                            @if (isset($metodeAktif['QRIS']))
                                <div id="infoQris" style="display:none; background:#faf8f4; border:1px solid #e7e2d8; border-radius:12px; padding:14px; margin-bottom:12px; text-align:center;">
                                    <div style="font-size:12px; font-weight:600; color:#1f1d18; margin-bottom:8px;">Scan QRIS SawitSupply Official</div>
                                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=170x170&data=SAWIT-SUPPLY-QRIS-{{ (int)$total }}"
                                         alt="QRIS Pembayaran" style="width:160px; height:160px; border-radius:8px; border:1px solid #e7e2d8; background:#fff; padding:6px;">
                                    <div style="font-size:12px; color:#6b665c; margin-top:8px;">Mendukung GoPay, OVO, DANA, ShopeePay, &amp; Mobile Banking</div>
                                </div>
                            @endif

                            @if (isset($metodeAktif['COD / Bayar di Tempat']))
                                <div id="infoCod" style="display:none; background:#f0fdf4; border:1px solid #bbf7d0; border-radius:12px; padding:12px 14px; margin-bottom:12px; font-size:13px; color:#166534;">
                                    Siapkan uang tunai pas sebesar <strong>Rp {{ number_format($total, 0, ',', '.') }}</strong> saat kurir mengantarkan pesanan ke lokasi Anda.
                                </div>
                            @endif

                            <div id="blokBukti" style="margin-bottom:12px;">
                                <label style="display:block; font-size:13px; font-weight:600; margin-bottom:4px;">Upload Bukti Transfer / Screenshot QRIS (Maks. {{ $aturan['batas_konfirmasi'] }} jam setelah pesan)</label>
                                <input type="file" name="proof_file" accept="image/*" style="font-size:13px;">
                            </div>

                            <button type="submit" @disabled(! $memenuhiMinimal)
                                    style="width:100%; padding:12px; background:{{ $memenuhiMinimal ? '#4a3520' : '#a8a29e' }}; color:#fff; border:none; border-radius:10px; font-weight:600; cursor:{{ $memenuhiMinimal ? 'pointer' : 'not-allowed' }};">
                                Buat Pesanan Sekarang
                            </button>
                        </form>
                    @endif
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

<script>
(function () {
    var sel = document.getElementById('metodeBayar');
    if (!sel) return;

    function updateMetode() {
        var v = sel.value;
        var elTf   = document.getElementById('infoTransfer');
        var elQris = document.getElementById('infoQris');
        var elCod  = document.getElementById('infoCod');
        var elBkt  = document.getElementById('blokBukti');

        if (elTf)   elTf.style.display   = (v === 'Transfer Bank') ? 'block' : 'none';
        if (elQris) elQris.style.display = (v === 'QRIS') ? 'block' : 'none';
        if (elCod)  elCod.style.display  = (v.indexOf('COD') !== -1) ? 'block' : 'none';
        if (elBkt)  elBkt.style.display  = (v.indexOf('COD') !== -1) ? 'none' : 'block';
    }

    sel.addEventListener('change', updateMetode);
    updateMetode();
})();

function salinVa() {
    var teks = document.getElementById('noVaText').innerText;
    navigator.clipboard.writeText(teks);
    alert('Nomor Virtual Account ' + teks + ' berhasil disalin!');
}
</script>
@endsection