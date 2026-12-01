<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Admin\TokoController;
use App\Http\Controllers\Admin\ProdukController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\PenggunaController;
use App\Http\Controllers\Admin\KonfigurasiController;
use App\Http\Controllers\Admin\LaporanController;
use App\Http\Controllers\Buyer\PembeliController;

// Halaman utama (beranda pembeli, bisa diakses siapa saja)
Route::get('/', [PembeliController::class, 'beranda'])->name('buyer.beranda');

// ---- Autentikasi (hanya untuk yang belum login) ----
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.process');

    Route::view('/register', 'auth.register')->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.process');

    Route::view('/penjual/register', 'auth.register-seller')->name('penjual.register');
    Route::post('/penjual/register', [AuthController::class, 'registerPenjual'])->name('penjual.register.process');

    // Kompatibilitas sementara untuk view lama
    Route::redirect('/seller/register', '/penjual/register')->name('seller.register');
    Route::post('/seller/register', [AuthController::class, 'registerPenjual'])->name('seller.register.process');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Arahkan user yang sudah login ke halaman sesuai role
Route::get('/dashboard', function () {
    $user = auth()->user();

    return match ($user->role) {
        'admin'  => redirect()->route('admin.dashboard'),
        'vendor' => redirect()->route('seller.dashboard'),
        default  => redirect()->route('buyer.beranda'),
    };
})->middleware('auth')->name('dashboard');

// ---- Pembeli ----
Route::name('buyer.')->group(function () {
    Route::get('/katalog', [PembeliController::class, 'katalog'])->name('katalog');
    Route::get('/kalkulator-pupuk', [PembeliController::class, 'kalkulator'])->name('kalkulator');
});

// ---- Admin (wajib login + role admin) ----
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:admin'])
    ->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/toko', [TokoController::class, 'index'])->name('toko');
        Route::post('/toko', [TokoController::class, 'store'])->name('toko.store');
        Route::put('/toko/{toko}', [TokoController::class, 'update'])->name('toko.update');
        Route::patch('/toko/{toko}/setujui', [TokoController::class, 'setujui'])->name('toko.setujui');
        Route::patch('/toko/{toko}/tolak', [TokoController::class, 'tolak'])->name('toko.tolak');
        Route::delete('/toko/{toko}', [TokoController::class, 'destroy'])->name('toko.destroy');

        Route::get('/produk', [ProdukController::class, 'index'])->name('produk');
        Route::get('/pengguna', [PenggunaController::class, 'index'])->name('pengguna');

        Route::get('/konfigurasi', [KonfigurasiController::class, 'index'])->name('konfigurasi');
        Route::put('/konfigurasi', [KonfigurasiController::class, 'update'])->name('konfigurasi.update');

        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan');

        Route::get('/transaksi', fn () => redirect()->route('admin.dashboard'))->name('transaksi');
    });

require __DIR__.'/seller.php';