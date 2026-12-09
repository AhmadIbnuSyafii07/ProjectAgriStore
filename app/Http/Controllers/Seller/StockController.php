<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class StockController extends Controller
{
    public function index(Request $request)
    {
        $vid = auth()->id();

        $products = Product::with('category')
            ->where('vendor_id', $vid)
            ->when($request->q, fn ($q, $v) => $q->where('product_name', 'like', "%{$v}%"))
            ->when($request->low, fn ($q) => $q->where('stock', '<=', Product::LOW_STOCK))
            ->orderBy('stock')
            ->paginate(12)
            ->withQueryString();

        $totalProduk = Product::where('vendor_id', $vid)->count();
        $kritisCount = Product::where('vendor_id', $vid)->where('stock', '<=', Product::LOW_STOCK)->count();
        $amanCount   = max(0, $totalProduk - $kritisCount);

        return view('seller.stock.index', compact('products', 'totalProduk', 'kritisCount', 'amanCount'));
    }

    public function update(Request $request, Product $product)
    {
        abort_unless($product->vendor_id === auth()->id(), 403);
        $data = $request->validate(['stock' => 'required|integer|min:0']);

        $product->update($data);

        return back()->with('success', "Stok {$product->product_name} diperbarui.");
    }
}