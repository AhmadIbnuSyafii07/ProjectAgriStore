<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class LaporanController extends Controller
{
    public function index(Request $request)
    {
        $dari = $request->filled('dari')
            ? Carbon::parse($request->dari)->startOfDay()
            : Carbon::now()->startOfYear();

        $sampai = $request->filled('sampai')
            ? Carbon::parse($request->sampai)->endOfDay()
            : Carbon::now()->endOfDay();

        $kategoriDipilih = $request->input('kategori');

        // Deteksi otomatis nama kolom di tabel categories
        $catCol = collect(['category_name', 'name', 'nama_kategori', 'title'])
            ->first(fn ($col) => Schema::hasColumn('categories', $col));

        $kategori = $catCol
            ? Category::pluck($catCol)->filter()->values()->all()
            : [];

        if (empty($kategori)) {
            $kategori = ['Pupuk', 'Alat Panen', 'Alat Semprot', 'Keselamatan Kerja'];
        }

        // Base query transaksi yang valid (paid / completed)
        $baseOrders = Order::whereBetween('created_at', [$dari, $sampai])
            ->where(function ($q) {
                $q->where('payment_status', 'paid')
                  ->orWhere('order_status', 'completed');
            });

        if ($kategoriDipilih && $catCol) {
            $baseOrders->whereHas('items.product.category', function ($q) use ($catCol, $kategoriDipilih) {
                $q->where($catCol, $kategoriDipilih);
            });
        }

        $pendapatan = (float) (clone $baseOrders)->sum('grand_total');
        $transaksi  = (int) (clone $baseOrders)->count();

        // Hitung pertumbuhan dibanding bulan sebelumnya
        $awalBulanIni   = Carbon::now()->startOfMonth();
        $awalBulanLalu  = Carbon::now()->subMonthNoOverflow()->startOfMonth();
        $akhirBulanLalu = Carbon::now()->subMonthNoOverflow()->endOfMonth();

        $omzetBulanIni = (float) Order::where('created_at', '>=', $awalBulanIni)
            ->where(fn ($q) => $q->where('payment_status', 'paid')->orWhere('order_status', 'completed'))
            ->sum('grand_total');

        $omzetBulanLalu = (float) Order::whereBetween('created_at', [$awalBulanLalu, $akhirBulanLalu])
            ->where(fn ($q) => $q->where('payment_status', 'paid')->orWhere('order_status', 'completed'))
            ->sum('grand_total');

        $pertumbuhan = $omzetBulanLalu > 0
            ? round((($omzetBulanIni - $omzetBulanLalu) / $omzetBulanLalu) * 100)
            : ($omzetBulanIni > 0 ? 100 : 0);

        // Produk terlaris pada periode terpilih
        $topItem = OrderItem::select('product_id', DB::raw('SUM(quantity) as total_qty'))
            ->whereHas('order', function ($q) use ($dari, $sampai) {
                $q->whereBetween('created_at', [$dari, $sampai])
                  ->where(function ($sub) {
                      $sub->where('payment_status', 'paid')
                          ->orWhere('order_status', 'completed');
                  });
            })
            ->when($kategoriDipilih && $catCol, function ($q) use ($catCol, $kategoriDipilih) {
                $q->whereHas('product.category', fn ($sub) => $sub->where($catCol, $kategoriDipilih));
            })
            ->with('product')
            ->groupBy('product_id')
            ->orderByDesc('total_qty')
            ->first();

        // Hitung jumlah vendor/toko tanpa bergantung pada model Store
        $storeTable = collect(['stores', 'shops', 'vendors'])
            ->first(fn ($tbl) => Schema::hasTable($tbl));

        if ($storeTable) {
            $totalToko   = DB::table($storeTable)->count();
            $vendorAktif = Schema::hasColumn($storeTable, 'status')
                ? DB::table($storeTable)->whereIn('status', ['approved', 'aktif', 'active'])->count()
                : $totalToko;
            if ($vendorAktif === 0 && $totalToko > 0) {
                $vendorAktif = $totalToko;
            }
        } else {
            $totalToko   = User::where('role', 'vendor')->count();
            $vendorAktif = $totalToko;
        }

        $ringkasan = [
            'pendapatan'   => $pendapatan,
            'pertumbuhan'  => $pertumbuhan,
            'transaksi'    => $transaksi,
            'terlaris'     => $topItem?->product?->product_name ?? '-',
            'terjual'      => (int) ($topItem?->total_qty ?? 0),
            'vendor_aktif' => $vendorAktif,
            'total_toko'   => $totalToko,
        ];

        // Data grafik garis Jan - Des
        $tahunGrafik     = $sampai->year;
        $pendapatanBulan = array_fill(0, 12, 0.0);
        $transaksiBulan  = array_fill(0, 12, 0);

        $ordersTahun = Order::whereYear('created_at', $tahunGrafik)
            ->where(function ($q) {
                $q->where('payment_status', 'paid')
                  ->orWhere('order_status', 'completed');
            })
            ->when($kategoriDipilih && $catCol, function ($q) use ($catCol, $kategoriDipilih) {
                $q->whereHas('items.product.category', fn ($sub) => $sub->where($catCol, $kategoriDipilih));
            })
            ->get();

        foreach ($ordersTahun as $ord) {
            $idx = (int) $ord->created_at->format('n') - 1;
            $pendapatanBulan[$idx] += (float) $ord->grand_total;
            $transaksiBulan[$idx]  += 1;
        }

        $grafik = [
            'bulan'      => ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
            'pendapatan' => $pendapatanBulan,
            'transaksi'  => $transaksiBulan,
        ];

        // Distribusi penjualan per kategori (donut chart)
        $distribusi = collect($kategori)->map(function ($namaKat) use ($dari, $sampai, $catCol) {
            $nilai = 0.0;
            if ($catCol) {
                $nilai = (float) OrderItem::whereHas('order', function ($q) use ($dari, $sampai) {
                        $q->whereBetween('created_at', [$dari, $sampai])
                          ->where(function ($sub) {
                              $sub->where('payment_status', 'paid')
                                  ->orWhere('order_status', 'completed');
                          });
                    })
                    ->whereHas('product.category', fn ($q) => $q->where($catCol, $namaKat))
                    ->selectRaw('COALESCE(SUM(price_at_purchase * quantity), 0) as total')
                    ->value('total');
            }

            return [
                'kategori' => $namaKat,
                'nilai'    => $nilai,
            ];
        })->values()->all();

        // Rekapitulasi Performa Vendor
        $totalOmzet = $pendapatan;

        $vendor = User::where('role', 'vendor')
            ->paginate(10)
            ->withQueryString();

        $vendor->getCollection()->transform(function ($u) use ($dari, $sampai, $kategoriDipilih, $catCol, $storeTable) {
            $vOrders = Order::where('vendor_id', $u->id)
                ->whereBetween('created_at', [$dari, $sampai])
                ->where(function ($q) {
                    $q->where('payment_status', 'paid')
                      ->orWhere('order_status', 'completed');
                })
                ->when($kategoriDipilih && $catCol, function ($q) use ($catCol, $kategoriDipilih) {
                    $q->whereHas('items.product.category', fn ($sub) => $sub->where($catCol, $kategoriDipilih));
                })
                ->get();

            $storeRow = null;
            if ($storeTable && Schema::hasColumn($storeTable, 'user_id')) {
                $storeRow = DB::table($storeTable)->where('user_id', $u->id)->first();
            }

            $namaToko = $storeRow->store_name
                ?? $storeRow->shop_name
                ?? $storeRow->name
                ?? $u->shop_name
                ?? $u->store_name
                ?? $u->name;

            $wilayah = $storeRow->city
                ?? $storeRow->kabupaten
                ?? $storeRow->address
                ?? $u->city
                ?? '-';

            $rawStatus = strtolower($storeRow->status ?? $u->status ?? 'aktif');
            $statusPill = in_array($rawStatus, ['approved', 'aktif', 'active'], true) ? 'aktif' : $rawStatus;

            return (object) [
                'nama'    => $namaToko,
                'wilayah' => $wilayah,
                'produk'  => Product::where('vendor_id', $u->id)->count(),
                'pesanan' => $vOrders->count(),
                'omzet'   => (float) $vOrders->sum('grand_total'),
                'status'  => $statusPill,
            ];
        });

        return view('admin.laporan.index', compact(
            'ringkasan',
            'dari',
            'sampai',
            'kategori',
            'grafik',
            'distribusi',
            'vendor',
            'totalOmzet'
        ));
    }
}