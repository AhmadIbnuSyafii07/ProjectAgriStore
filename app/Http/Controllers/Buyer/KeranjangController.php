<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Pengaturan;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class KeranjangController extends Controller
{
    private const KATEGORI = [
        'Pupuk'             => 'sack',
        'Alat Panen'        => 'egrek',
        'Alat Semprot'      => 'sprayer',
        'Keselamatan Kerja' => 'helmet',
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
        $total = 0;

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
            $total += $subtotal;

            $namaKategori = $p->category->category_name ?? 'Pupuk';
            $items[] = [
                'product'  => $p,
                'toko'     => $namaTokoMap[$p->vendor_id] ?? ($p->vendor->name ?? 'Toko Mitra'),
                'ikon'     => self::KATEGORI[$namaKategori] ?? 'sack',
                'qty'      => $jumlah,
                'subtotal' => $subtotal,
            ];
        }

        return view('buyer.keranjang', [
            'umum'     => $this->umum(),
            'kategori' => self::KATEGORI,
            'items'    => $items,
            'total'    => $total,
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

        return back()->with('success', $product->product_name . ' ditambahkan ke keranjang.');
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

    public function checkout(Request $request)
    {
        $data = $request->validate([
            'shipping_address' => 'required|string|max:500',
            'payment_method'   => 'required|string|max:50',
            'proof_file'       => 'nullable|image|max:2048',
        ]);

        $cart = session('keranjang', []);
        if (empty($cart)) {
            return redirect()->route('buyer.keranjang')->with('error', 'Keranjang belanja masih kosong.');
        }

        $products = Product::whereIn('id', array_keys($cart))
            ->where('is_active', true)
            ->get()
            ->keyBy('id');

        if ($products->isEmpty()) {
            return redirect()->route('buyer.keranjang')->with('error', 'Produk tidak tersedia.');
        }

        $proofPath = $request->hasFile('proof_file')
            ? $request->file('proof_file')->store('payments', 'public')
            : null;

        DB::transaction(function () use ($cart, $products, $data, $proofPath) {
            // Kelompokkan item per penjual (vendor_id) karena 1 order = 1 penjual
            $perVendor = [];
            foreach ($cart as $productId => $qty) {
                if (! isset($products[$productId])) {
                    continue;
                }
                $p = $products[$productId];
                $jumlah = min((int) $qty, (int) $p->stock);
                if ($jumlah <= 0) {
                    continue;
                }
                $perVendor[$p->vendor_id][] = ['product' => $p, 'qty' => $jumlah];
            }

            foreach ($perVendor as $vendorId => $items) {
                $grandTotal = 0;
                foreach ($items as $row) {
                    $grandTotal += (float) $row['product']->price * $row['qty'];
                }

                $order = Order::create([
                    'order_number'     => 'INV-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5)),
                    'buyer_id'         => auth()->id(),
                    'vendor_id'        => $vendorId,
                    'grand_total'      => $grandTotal,
                    'shipping_address' => $data['shipping_address'],
                    'shipping_cost'    => 0,
                    'order_status'     => 'pending_payment',
                    'payment_status'   => $proofPath ? 'waiting' : 'unpaid',
                ]);

                foreach ($items as $row) {
                    OrderItem::create([
                        'order_id'          => $order->id,
                        'product_id'        => $row['product']->id,
                        'quantity'          => $row['qty'],
                        'price_at_purchase' => $row['product']->price,
                    ]);

                    // Kurangi stok produk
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

        session()->forget('keranjang');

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
        ]);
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
}