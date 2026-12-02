<?php

use App\Http\Controllers\Seller\DashboardController;
use App\Http\Controllers\Seller\OrderController;
use App\Http\Controllers\Seller\ProductController;
use App\Http\Controllers\Seller\ProfileController;
use App\Http\Controllers\Seller\ReportController;
use App\Http\Controllers\Seller\StockController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
 * Semua route modul Penjual. Dimuat dari routes/web.php dengan:
 *     require __DIR__.'/seller.php';
 */

/*
 * Middleware khusus penjual (sementara ditaruh di sini).
 * Nanti bisa dipindah ke app/Http/Middleware/.
 */
if (! class_exists('EnsureUserIsVendor')) {
    class EnsureUserIsVendor
    {
        public function handle(Request $request, \Closure $next)
        {
            abort_unless(
                $request->user() && $request->user()->role === 'vendor',
                403,
                'Halaman ini khusus akun penjual.'
            );

            return $next($request);
        }
    }
}

Route::redirect('/seller', '/seller/dashboard');

Route::middleware(['auth', EnsureUserIsVendor::class])
    ->prefix('seller')
    ->name('seller.')
    ->group(function () {

        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::resource('products', ProductController::class)->except('show');
        Route::patch('products/{product}/toggle', [ProductController::class, 'toggle'])->name('products.toggle');

        Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::patch('orders/{order}/payment', [OrderController::class, 'payment'])->name('orders.payment');
        Route::patch('orders/{order}/ship', [OrderController::class, 'ship'])->name('orders.ship');

        Route::get('stock', [StockController::class, 'index'])->name('stock.index');
        Route::patch('stock/{product}', [StockController::class, 'update'])->name('stock.update');

        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');

        Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
    });