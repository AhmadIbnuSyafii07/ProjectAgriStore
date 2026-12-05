<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProdukController extends Controller
{
    public function index(Request $request)
    {
        $q        = trim((string) $request->input('q', ''));
        $katInput = $request->input('kategori');

        // Deteksi otomatis nama kolom kategori di tabel categories
        $catCol = collect(['category_name', 'name', 'nama_kategori', 'title'])
            ->first(fn ($col) => Schema::hasColumn('categories', $col));

        $kategori = $catCol
            ? Category::pluck($catCol)->filter()->values()->all()
            : [];

        if (empty($kategori)) {
            $kategori = ['Pupuk', 'Alat Panen', 'Alat Semprot', 'Keselamatan Kerja'];
        }

        // Hitung 4 kartu ringkasan dari seluruh produk di database
        $ringkasan = [
            'total'   => Product::count(),
            'aktif'   => Product::where('is_active', true)->count(),
            'menipis' => Product::where('stock', '<=', Product::LOW_STOCK)->count(),
            'draft'   => Product::where('is_active', false)->count(),
        ];

        // Deteksi tabel toko jika ada untuk menampilkan nama toko vendor
        $storeTable = collect(['stores', 'shops', 'vendors'])
            ->first(fn ($tbl) => Schema::hasTable($tbl));

        // Query produk beserta filter pencarian & kategori
        $query = Product::with(['category', 'vendor'])->latest();

        if ($q !== '') {
            $query->where('product_name', 'like', "%{$q}%");
        }

        if ($katInput && $catCol) {
            $query->whereHas('category', fn ($sub) => $sub->where($catCol, $katInput));
        }

        $produk = $query->get()->map(function ($item) use ($catCol, $storeTable) {
            $namaKategori = ($catCol && $item->category)
                ? ($item->category->{$catCol} ?? '-')
                : '-';

            $storeRow = null;
            if ($storeTable && Schema::hasColumn($storeTable, 'user_id') && $item->vendor_id) {
                $storeRow = DB::table($storeTable)->where('user_id', $item->vendor_id)->first();
            }

            $namaVendor = $storeRow->store_name
                ?? $storeRow->shop_name
                ?? $storeRow->name
                ?? $item->vendor?->shop_name
                ?? $item->vendor?->store_name
                ?? $item->vendor?->name
                ?? '-';

            return (object) [
                'id'          => $item->id,
                'gambar_url'  => $item->image_url ?? 'https://via.placeholder.com/80?text=Produk',
                'nama_produk' => $item->product_name,
                'kode'        => 'PRD-' . str_pad((string) $item->id, 4, '0', STR_PAD_LEFT),
                'kategori'    => $namaKategori,
                'vendor'      => $namaVendor,
                'harga'       => (float) $item->price,
                'stok'        => (int) $item->stock,
                'satuan'      => 'pcs',
                'status'      => $item->is_active ? 'aktif' : 'nonaktif',
            ];
        });

        return view('admin.produk.index', compact('produk', 'ringkasan', 'kategori'));
    }
}