<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Pengaturan;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class KeranjangController extends Controller
{
    private const KATEGORI = [
        'Pupuk'             => 'sack',
        'Alat Panen'        => 'sickle',
        'Alat Semprot'      => 'spray',
        'Keselamatan Kerja' => 'helmet',
        'Lainnya'           => 'box',
    ];

    public function index()
    {
        $cart = session('keranjang', []);
        $productIds = array_keys($cart);

        $products = Product::with(['category', 'vendor'])
            ->whereIn('id', $productIds)
            ->where('is_active', true)
            ->get()
            ->keyBy('id');

        $namaTokoMap = DB::table('toko')->pluck('nama_toko', 'user_id');

        $items = [];
        $subtotalBelanja = 0;

        foreach ($cart as $id => $qty) {
            if (! isset($products[$id])) {
                continue;
            }
            $p = $products[$id];
            $jumlah = min((int) $qty, (int) $p->stock);
            if ($jumlah <= 0) {
                continue;
            }

            $subtotal = (float) $p->price * $jumlah;
            $subtotalBelanja += $subtotal;

            $namaKategori = $p->category->category_name ?? 'Pupuk';
            $items[] = [
                'product'  => $p,
                'toko'     => $namaTokoMap[$p->vendor_id] ?? ($p->vendor->name ?? 'Toko Mitra'),
                'ikon'     => self::KATEGORI[$namaKategori] ?? 'sack',
                'qty'      => $jumlah,
                'subtotal' => $subtotal,
            ];
        }

        $aturan = $this->aturanTransaksi();
        $biayaPenanganan = round($subtotalBelanja * ($aturan['persen_biaya'] / 100));
        $totalAkhir = $subtotalBelanja + $biayaPenanganan;

        return view('buyer.keranjang', [
            'umum'            => $this->umum(),
            'kategori'        => self::KATEGORI,
            'items'           => $items,
            'subtotalBelanja' => $subtotalBelanja,
            'biayaPenanganan' => $biayaPenanganan,
            'total'           => $totalAkhir,
            'aturan'          => $aturan,
        ]);
    }

    public function tambah(Request $request, Product $product)
    {
        if (! $product->is_active || $product->stock <= 0) {
            return back()->with('error', 'Stok produk sedang habis.');
        }

        $qty = max(1, (int) $request->input('qty', 1));
        $cart = session('keranjang', []);
        $sekarang = (int) ($cart[$product->id] ?? 0);
        $cart[$product->id] = min($sekarang + $qty, (int) $product->stock);

        session(['keranjang' => $cart]);

        return redirect()
            ->route('buyer.keranjang')
            ->with('success', $product->product_name . ' ditambahkan ke keranjang.');
    }

    public function ubah(Request $request, Product $product)
    {
        $qty = (int) $request->input('qty', 1);
        $cart = session('keranjang', []);

        if ($qty <= 0) {
            unset($cart[$product->id]);
        } else {
            $cart[$product->id] = min($qty, (int) $product->stock);
        }

        session(['keranjang' => $cart]);

        return back()->with('success', 'Jumlah keranjang diperbarui.');
    }

    public function hapus(Product $product)
    {
        $cart = session('keranjang', []);
        unset($cart[$product->id]);
        session(['keranjang' => $cart]);

        return back()->with('success', 'Produk dihapus dari keranjang.');
    }

    public function beliLangsung(Request $request, Product $product)
    {
        if (! $product->is_active || $product->stock <= 0) {
            return back()->with('error', 'Stok produk sedang habis.');
        }

        $qty = min(max(1, (int) $request->input('qty', 1)), (int) $product->stock);

        session(['checkout_langsung' => [
            'product_id' => $product->id,
            'qty'        => $qty,
        ]]);

        return redirect()->route('buyer.checkout.langsung.form');
    }

    public function halamanCheckoutLangsung()
    {
        $langsung = session('checkout_langsung');
        if (empty($langsung['product_id'])) {
            return redirect()->route('buyer.katalog')->with('error', 'Pilih produk yang ingin dibeli terlebih dahulu.');
        }

        $product = Product::with(['category', 'vendor'])
            ->where('id', $langsung['product_id'])
            ->where('is_active', true)
            ->first();

        if (! $product || $product->stock <= 0) {
            session()->forget('checkout_langsung');
            return redirect()->route('buyer.katalog')->with('error', 'Produk tidak tersedia atau stok habis.');
        }

        $qty = min((int) ($langsung['qty'] ?? 1), (int) $product->stock);
        $subtotal = (float) $product->price * $qty;
        $aturan = $this->aturanTransaksi();
        $biayaPenanganan = round($subtotal * ($aturan['persen_biaya'] / 100));
        $totalAkhir = $subtotal + $biayaPenanganan;

        $namaToko = DB::table('toko')
            ->where('user_id', $product->vendor_id)
            ->value('nama_toko') ?? ($product->vendor->name ?? 'Toko Mitra');
        $namaToko = preg_replace('/^(Toko\s+)+/i', 'Toko ', trim($namaToko));

        return view('buyer.checkout-langsung', [
            'umum'            => $this->umum(),
            'kategori'        => self::KATEGORI,
            'product'         => $product,
            'namaToko'        => $namaToko,
            'qty'             => $qty,
            'subtotal'        => $subtotal,
            'biayaPenanganan' => $biayaPenanganan,
            'total'           => $totalAkhir,
            'aturan'          => $aturan,
        ]);
    }

    public function prosesCheckoutLangsung(Request $request)
    {
        $langsung = session('checkout_langsung');
        if (empty($langsung['product_id'])) {
            return redirect()->route('buyer.katalog')->with('error', 'Sesi beli langsung telah berakhir.');
        }

        $aturan = $this->aturanTransaksi();
        $metodeAktif = array_keys($aturan['metode_pembayaran']);

        if (empty($metodeAktif)) {
            return back()->with('error', 'Semua metode pembayaran sedang dinonaktifkan oleh admin.');
        }

        $data = $request->validate([
            'shipping_address' => 'required|string|max:500',
            'payment_method'   => ['required', 'string', Rule::in($metodeAktif)],
            'proof_file'       => 'nullable|image|max:2048',
        ], [
            'payment_method.in' => 'Metode pembayaran yang dipilih sedang tidak tersedia.',
        ]);

        $product = Product::where('id', $langsung['product_id'])
            ->where('is_active', true)
            ->firstOrFail();

        $qty = min(max(1, (int) ($langsung['qty'] ?? 1)), (int) $product->stock);
        if ($qty <= 0) {
            return redirect()->route('buyer.katalog')->with('error', 'Stok produk tidak mencukupi.');
        }

        $subtotal = (float) $product->price * $qty;
        if ($subtotal < $aturan['min_transaksi']) {
            return back()->with(
                'error',
                'Minimal transaksi adalah Rp ' . number_format($aturan['min_transaksi'], 0, ',', '.') . '.'
            );
        }

        $biayaAdmin = round($subtotal * ($aturan['persen_biaya'] / 100));
        $grandTotal = $subtotal + $biayaAdmin;
        $isCod = str_contains(strtoupper((string) $data['payment_method']), 'COD');

        $proofPath = (! $isCod && $request->hasFile('proof_file'))
            ? $request->file('proof_file')->store('payments', 'public')
            : null;

        DB::transaction(function () use ($product, $qty, $grandTotal, $data, $proofPath, $isCod) {
            $order = Order::create([
                'order_number'     => 'INV-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5)),
                'buyer_id'         => auth()->id(),
                'vendor_id'        => $product->vendor_id,
                'grand_total'      => $grandTotal,
                'shipping_address' => $data['shipping_address'],
                'payment_status'   => $proofPath ? 'waiting' : 'unpaid',
                'order_status'     => $isCod ? 'processing' : 'pending_payment',
            ]);

            OrderItem::create([
                'order_id'          => $order->id,
                'product_id'        => $product->id,
                'quantity'          => $qty,
                'price_at_purchase' => $product->price,
            ]);

            $product->decrement('stock', $qty);

            Payment::create([
                'order_id'       => $order->id,
                'payment_method' => $data['payment_method'],
                'proof_file'     => $proofPath,
                'payment_date'   => $proofPath ? now() : null,
            ]);
        });

        session()->forget('checkout_langsung');

        return redirect()->route('buyer.pesanan')->with('success', 'Pesanan langsung berhasil dibuat dan diteruskan ke penjual!');
    }

    public function checkout(Request $request)
    {
        $aturan = $this->aturanTransaksi();
        $metodeAktif = array_keys($aturan['metode_pembayaran']);

        if (empty($metodeAktif)) {
            return back()->with('error', 'Semua metode pembayaran sedang dinonaktifkan oleh admin.');
        }

        $data = $request->validate([
            'shipping_address' => 'required|string|max:500',
            'payment_method'   => ['required', 'string', Rule::in($metodeAktif)],
            'proof_file'       => 'nullable|image|max:2048',
            'selected_ids'     => 'nullable|array',
            'selected_ids.*'   => 'integer',
        ], [
            'payment_method.in' => 'Metode pembayaran yang dipilih sedang tidak tersedia.',
        ]);

        $cart = session('keranjang', []);
        if (empty($cart)) {
            return redirect()->route('buyer.keranjang')->with('error', 'Keranjang belanja masih kosong.');
        }

        $selectedIds = array_map('intval', $data['selected_ids'] ?? []);
        $itemCheckout = ! empty($selectedIds)
            ? array_intersect_key($cart, array_flip($selectedIds))
            : [];

        if (empty($itemCheckout)) {
            return redirect()->route('buyer.keranjang')->with('error', 'Pilih minimal satu produk untuk di-checkout.');
        }

        $products = Product::whereIn('id', array_keys($itemCheckout))
            ->where('is_active', true)
            ->get()
            ->keyBy('id');

        if ($products->isEmpty()) {
            return redirect()->route('buyer.keranjang')->with('error', 'Produk tidak tersedia.');
        }

        $subtotalKeseluruhan = 0;
        $perVendor = [];

        foreach ($itemCheckout as $productId => $qty) {
            if (! isset($products[$productId])) {
                continue;
            }
            $p = $products[$productId];
            $jumlah = min((int) $qty, (int) $p->stock);
            if ($jumlah <= 0) {
                continue;
            }
            $subtotalKeseluruhan += (float) $p->price * $jumlah;
            $perVendor[$p->vendor_id][] = ['product' => $p, 'qty' => $jumlah];
        }

        if ($subtotalKeseluruhan < $aturan['min_transaksi']) {
            return redirect()->route('buyer.keranjang')->with(
                'error',
                'Minimal transaksi adalah Rp ' . number_format($aturan['min_transaksi'], 0, ',', '.') . '.'
            );
        }

        $isCod = str_contains($data['payment_method'], 'COD');

        $proofPath = (! $isCod && $request->hasFile('proof_file'))
            ? $request->file('proof_file')->store('payments', 'public')
            : null;

        DB::transaction(function () use ($perVendor, $data, $proofPath, $aturan) {
            foreach ($perVendor as $vendorId => $items) {
                $subtotalVendor = 0;
                foreach ($items as $row) {
                    $subtotalVendor += (float) $row['product']->price * $row['qty'];
                }

                $biayaAdmin = round($subtotalVendor * ($aturan['persen_biaya'] / 100));
                $grandTotal = $subtotalVendor + $biayaAdmin;
                $isCodVendor = str_contains(strtoupper((string) $data['payment_method']), 'COD');

                $order = Order::create([
                    'order_number'     => 'INV-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5)),
                    'buyer_id'         => auth()->id(),
                    'vendor_id'        => $vendorId,
                    'grand_total'      => $grandTotal,
                    'shipping_address' => $data['shipping_address'],
                    'payment_status'   => 'unpaid',
                    'order_status'     => $isCodVendor ? 'processing' : 'pending_payment',
                ]);

                foreach ($items as $row) {
                    OrderItem::create([
                        'order_id'          => $order->id,
                        'product_id'        => $row['product']->id,
                        'quantity'          => $row['qty'],
                        'price_at_purchase' => $row['product']->price,
                    ]);

                    $row['product']->decrement('stock', $row['qty']);
                }

                Payment::create([
                    'order_id'       => $order->id,
                    'payment_method' => $data['payment_method'],
                    'proof_file'     => $proofPath,
                    'payment_date'   => $proofPath ? now() : null,
                ]);
            }
        });

        $sisaCart = array_diff_key($cart, $itemCheckout);
        if (empty($sisaCart)) {
            session()->forget('keranjang');
        } else {
            session(['keranjang' => $sisaCart]);
        }

        return redirect()->route('buyer.pesanan')->with('success', 'Pesanan berhasil dibuat dan diteruskan ke penjual!');
    }

    public function pesanan()
    {
        $orders = Order::with(['items.product', 'vendor', 'payment'])
            ->where('buyer_id', auth()->id())
            ->latest()
            ->get();

        $namaTokoMap = DB::table('toko')->pluck('nama_toko', 'user_id');

        return view('buyer.pesanan', [
            'umum'        => $this->umum(),
            'kategori'    => self::KATEGORI,
            'orders'      => $orders,
            'namaTokoMap' => $namaTokoMap,
            'aturan'      => $this->aturanTransaksi(),
        ]);
    }

    public function bayar(Request $request, Order $order)
    {
        abort_unless($order->buyer_id === auth()->id(), 403);

        $aturan = $this->aturanTransaksi();
        $metodeAktif = array_keys($aturan['metode_pembayaran']);

        $data = $request->validate([
            'payment_method' => ['required', 'string', Rule::in($metodeAktif)],
            'proof_file'     => 'required|image|max:2048',
        ], [
            'payment_method.in' => 'Metode pembayaran yang dipilih sedang tidak tersedia.',
        ]);

        $path = $request->file('proof_file')->store('bukti-pembayaran', 'public');

        Payment::updateOrCreate(
            ['order_id' => $order->id],
            [
                'payment_method' => $data['payment_method'],
                'proof_file'     => $path,
                'payment_date'   => now(),
            ]
        );

        $order->update([
            'payment_status' => 'waiting',
        ]);

        return back()->with('success', 'Bukti pembayaran berhasil dikirim dan sedang menunggu verifikasi penjual/admin.');
    }

    public function selesai(Order $order)
    {
        $pemilikId = $order->buyer_id ?? $order->user_id;
        abort_if((int) $pemilikId !== (int) auth()->id(), 403);

        $isCod = str_contains(strtoupper((string) ($order->payment?->payment_method ?? '')), 'COD');

        $order->update([
            'order_status'   => 'completed',
            'payment_status' => $isCod ? 'paid' : $order->payment_status,
        ]);

        if ($isCod && $order->payment) {
            $order->payment->update([
                'payment_date' => now(),
            ]);
        }

        return back()->with('success', 'Pesanan selesai! Terima kasih telah berbelanja.');
    }

    public function notifikasi()
    {
        $notifikasi = [];

        if (auth()->check()) {
            $orders = Order::with(['items.product', 'vendor', 'payment'])
                ->where('buyer_id', auth()->id())
                ->latest('updated_at')
                ->get();

            $namaTokoMap = DB::table('toko')->pluck('nama_toko', 'user_id');

            foreach ($orders as $order) {
                $tokoAsli    = $namaTokoMap[$order->vendor_id] ?? ($order->vendor->name ?? 'Toko Mitra');
                $toko        = preg_replace('/^(Toko\s+)+/i', 'Toko ', trim($tokoAsli));
                $produkUtama = $order->product_summary;
                $isCod       = str_contains($order->payment?->payment_method ?? '', 'COD');

                $info = match (true) {
                    $order->order_status === 'cancelled' => [
                        'badge' => 'Dibatalkan',
                        'judul' => 'Pesanan Dibatalkan',
                        'pesan' => "Pesanan ({$produkUtama}) telah dibatalkan.",
                        'warna' => '#b91c1c',
                        'bg'    => '#fee2e2',
                    ],
                    $order->order_status === 'completed' => [
                        'badge' => 'Selesai',
                        'judul' => 'Pesanan Selesai',
                        'pesan' => "Transaksi untuk {$produkUtama} telah selesai. Terima kasih telah berbelanja!",
                        'warna' => '#166534',
                        'bg'    => '#dcfce7',
                    ],
                    $order->order_status === 'shipped' => [
                        'badge' => 'Dalam Pengiriman',
                        'judul' => 'Pesanan Sedang Dikirim',
                        'pesan' => "Paket ({$produkUtama}) sedang dalam perjalanan" . ($order->tracking_number ? " dengan No. Resi: {$order->tracking_number}." : '.'),
                        'warna' => '#075985',
                        'bg'    => '#e0f2fe',
                    ],
                    $order->order_status === 'processing' && $isCod => [
                        'badge' => 'Sedang Diproses (COD)',
                        'judul' => 'Pesanan COD Diteruskan ke Penjual',
                        'pesan' => "Penjual sedang menyiapkan {$produkUtama}. Siapkan uang tunai sebesar Rp " . number_format((float) $order->grand_total, 0, ',', '.') . " saat kurir tiba.",
                        'warna' => '#164e2c',
                        'bg'    => '#e1f3e7',
                    ],
                    $order->order_status === 'processing' => [
                        'badge' => 'Sedang Diproses',
                        'judul' => 'Pembayaran Valid & Pesanan Diproses',
                        'pesan' => "Pembayaran telah diverifikasi. Penjual sedang menyiapkan {$produkUtama}.",
                        'warna' => '#1d4ed8',
                        'bg'    => '#dbeafe',
                    ],
                    $order->payment_status === 'rejected' => [
                        'badge' => 'Bukti Ditolak',
                        'judul' => 'Bukti Pembayaran Ditolak',
                        'pesan' => "Bukti transfer untuk {$produkUtama} ditolak. Silakan unggah ulang bukti pembayaran Anda.",
                        'warna' => '#b91c1c',
                        'bg'    => '#fee2e2',
                    ],
                    $order->payment_status === 'waiting' => [
                        'badge' => 'Menunggu Verifikasi',
                        'judul' => 'Bukti Pembayaran Diterima',
                        'pesan' => "Bukti pembayaran untuk {$produkUtama} sedang menunggu verifikasi penjual/admin.",
                        'warna' => '#92400e',
                        'bg'    => '#fef3c7',
                    ],
                    default => [
                        'badge' => 'Menunggu Pembayaran',
                        'judul' => 'Pesanan Berhasil Dibuat',
                        'pesan' => "Segera selesaikan pembayaran sebesar Rp " . number_format((float) $order->grand_total, 0, ',', '.') . " untuk {$produkUtama}.",
                        'warna' => '#854d0e',
                        'bg'    => '#fef9c3',
                    ],
                };

                $notifikasi[] = array_merge($info, [
                    'invoice' => $order->order_number,
                    'toko'    => $toko,
                    'waktu'   => $order->updated_at->locale('id')->diffForHumans(),
                ]);
            }

            session(['notif_terakhir_dibaca' => now()]);
        }

        return view('buyer.notifikasi', [
            'umum'       => $this->umum(),
            'kategori'   => self::KATEGORI,
            'notifikasi' => $notifikasi,
        ]);
    }

    private function aturanTransaksi(): array
    {
        $p = Pengaturan::semua();

        $metode = [];
        if (($p['bayar_va'] ?? '1') === '1') {
            $metode['Transfer Bank'] = 'Transfer Bank (Virtual Account)';
        }
        if (($p['bayar_ewallet'] ?? '1') === '1') {
            $metode['QRIS'] = 'QRIS / E-Wallet (Scan Instan)';
        }
        if (($p['bayar_transfer'] ?? '1') === '1') {
            $metode['COD / Bayar di Tempat'] = 'COD / Transfer Manual di Tempat';
        }

        return [
            'min_transaksi'     => (float) ($p['min_transaksi'] ?? 10000),
            'persen_biaya'      => (float) ($p['biaya_penanganan'] ?? 2),
            'batas_konfirmasi'  => (int) ($p['batas_konfirmasi'] ?? 24),
            'metode_pembayaran' => $metode,
        ];
    }

    private function umum(): array
    {
        $p = [];
        try {
            $p = Pengaturan::semua();
        } catch (\Throwable $e) {
        }

        return [
            'platform'     => ($p['nama_platform'] ?? '') ?: 'SawitSupply',
            'email'        => $p['email_dukungan'] ?? '',
            'telepon'      => $p['telepon'] ?? '',
            'alamat'       => $p['alamat'] ?? '',
            'kalkulator'   => ($p['fitur_kalkulator'] ?? '1') === '1',
            'pemeliharaan' => ($p['mode_pemeliharaan'] ?? '0') === '1',
        ];
    }

    public function simpanUlasan(Request $request, $orderId)
    {
        $order = Order::where('id', $orderId)
            ->where('buyer_id', auth()->id())
            ->where('order_status', 'completed')
            ->firstOrFail();

        $validated = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'rating'     => ['required', 'integer', 'min:1', 'max:5'],
            'komentar'   => ['nullable', 'string', 'max:500'],
        ], [
            'rating.required' => 'Pilih jumlah bintang (1–5) terlebih dahulu.',
        ]);

        Review::updateOrCreate(
            [
                'order_id'   => $order->id,
                'product_id' => $validated['product_id'],
                'user_id'    => auth()->id(),
            ],
            [
                'rating'   => $validated['rating'],
                'komentar' => $validated['komentar'] ?? null,
            ]
        );

        return back()->with('success', 'Terima kasih! Ulasan produk Anda berhasil disimpan.');
    }
}