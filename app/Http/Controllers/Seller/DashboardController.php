<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Message;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $vid  = auth()->id();
        $base = fn () => Order::where('vendor_id',$vid);

        // Statistik rating toko & chat belum dibaca
        $reviewQuery  = Review::whereHas('product', fn ($q) =>$q->where('vendor_id', $vid));$totalReviews = (clone $reviewQuery)->count();$avgRating    = $totalReviews > 0 ? round((clone $reviewQuery)->avg('rating'), 1) : 0;
        $unreadChats  = Message::where('vendor_id',$vid)
            ->where('sender_role', 'buyer')
            ->where('is_read', false)
            ->count();

        $stats = [
            'new_orders'      => $base()->whereIn('order_status', ['pending_payment', 'processing'])->count(),
            'active_products' => Product::where('vendor_id', $vid)->where('is_active', true)->count(),
            'low_stock'       => Product::where('vendor_id', $vid)->where('is_active', true)
                                    ->where('stock', '<=', Product::LOW_STOCK)->count(),
            'month_revenue'   => $base()->where('payment_status', 'paid')
                                    ->whereYear('created_at', now()->year)
                                    ->whereMonth('created_at', now()->month)
                                    ->sum('grand_total'),
            'avg_rating'      => $avgRating,
            'total_reviews'   => $totalReviews,
            'unread_chats'    => $unreadChats,
        ];

        // Penjualan 7 hari terakhir (jumlah pesanan per hari)
        $dayNames = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];$start    = now()->subDays(6)->startOfDay();
        $recent   =$base()->where('created_at', '>=', $start)->get(['id', 'created_at']);$weekly   = [];
        for ($i = 6; $i >= 0; $i--) {$day = now()->subDays($i);$weekly[$dayNames[$day->dayOfWeek]] = $recent->filter(fn ($o) => $o->created_at->isSameDay($day))->count();
        }

        // Status pesanan lengkap (donut)
        $counts = $base()->selectRaw('order_status, count(*) as total')->groupBy('order_status')->pluck('total', 'order_status');$status = [
            'completed' => (int) ($counts['completed'] ?? 0), 'processed' => (int) ($counts['processing'] ?? 0),
            'shipped'   => (int) ($counts['shipped'] ?? 0), 'pending'   => (int) ($counts['pending_payment'] ?? 0),
        ];

        // Pendapatan per bulan tahun ini (pembayaran lunas / paid)
        $paid = $base()->where('payment_status', 'paid')->whereYear('created_at', now()->year)->get(['grand_total', 'created_at']);$monthNames = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $monthly    = [];$monthlyRaw = [];
        foreach ($monthNames as $n =>$label) {
            $sum = (float)$paid->filter(fn ($o) =>$o->created_at->month === $n)->sum('grand_total');$monthlyRaw[$label] =$sum;
            $monthly[$label]    = round($sum / 1000000, 2);
        }

        $orders =$base()->with(['buyer', 'items.product'])->latest()->take(5)->get();

        $lowStockItems = Product::where('vendor_id',$vid)->where('is_active', true)
            ->where('stock', '<=', Product::LOW_STOCK)->orderBy('stock')->take(4)->get();

        // Produk terlaris berdasarkan jumlah terjual pada pesanan non-batal
        $topProducts = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->where('orders.vendor_id', $vid)
            ->where('orders.order_status', '!=', 'cancelled')
            ->selectRaw('products.id, products.product_name, SUM(order_items.quantity) as total_terjual, SUM(order_items.price_at_purchase * order_items.quantity) as total_omzet')
            ->groupBy('products.id', 'products.product_name')
            ->orderByDesc('total_terjual')
            ->take(4)
            ->get();

        // 3 ulasan pembeli terbaru
        $recentReviews = (clone$reviewQuery)
            ->with(['user', 'product'])
            ->latest()
            ->take(3)
            ->get();

        return view('seller.dashboard', compact(
            'stats',
            'weekly',
            'status',
            'monthly',
            'monthlyRaw',
            'orders',
            'lowStockItems',
            'topProducts',
            'recentReviews'
        ));
    }
}