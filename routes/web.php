<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Admin\TokoController;
use App\Http\Controllers\Admin\ProdukController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\PenggunaController;
use App\Http\Controllers\Admin\KonfigurasiController;
use App\Http\Controllers\Admin\LaporanController;
use App\Http\Controllers\Admin\TransaksiController;
use App\Http\Controllers\Buyer\KeranjangController;
use App\Http\Controllers\Buyer\PembeliController;
use App\Http\Controllers\Buyer\ChatController;
use App\Http\Controllers\Admin\ProfilController;

// Halaman utama (beranda pembeli, bisa diakses siapa saja)
Route::get('/', [PembeliController::class, 'beranda'])->name('buyer.beranda');

// ---- Autentikasi (hanya untuk yang belum login) ----
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.process');

    Route::view('/register', 'auth.register')->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.process');
});

// Pendaftaran Penjual (bisa diakses oleh pengunjung maupun pembeli yang sudah login)
Route::view('/penjual/register', 'auth.register-seller')->name('penjual.register');
Route::post('/penjual/register', [AuthController::class, 'registerPenjual'])->name('penjual.register.process');

// Kompatibilitas sementara untuk view lama
Route::redirect('/seller/register', '/penjual/register')->name('seller.register');
Route::post('/seller/register', [AuthController::class, 'registerPenjual'])->name('seller.register.process');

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
    Route::get('/produk/{product}', [PembeliController::class, 'detail'])->name('produk.detail');
    Route::get('/kalkulator-pupuk', [PembeliController::class, 'kalkulator'])->name('kalkulator');

    Route::get('/keranjang', [KeranjangController::class, 'index'])->name('keranjang');
    Route::post('/keranjang/tambah/{product}', [KeranjangController::class, 'tambah'])->name('keranjang.tambah');
    Route::patch('/keranjang/ubah/{product}', [KeranjangController::class, 'ubah'])->name('keranjang.ubah');
    Route::delete('/keranjang/hapus/{product}', [KeranjangController::class, 'hapus'])->name('keranjang.hapus');
    Route::get('/notifikasi', [KeranjangController::class, 'notifikasi'])->name('notifikasi');

    Route::middleware('auth')->group(function () {
        Route::post('/beli-langsung/{product}', [KeranjangController::class, 'beliLangsung'])->name('beli.langsung');
        Route::post('/checkout', [KeranjangController::class, 'checkout'])->name('checkout');
        Route::get('/pesanan-saya', [KeranjangController::class, 'pesanan'])->name('pesanan');
        Route::post('/pesanan-saya/{order}/bayar', [KeranjangController::class, 'bayar'])->name('pesanan.bayar');
        Route::get('/chat', [ChatController::class, 'index'])->name('chat');
        Route::post('/chat/{vendor}', [ChatController::class, 'kirim'])->name('chat.kirim');
        Route::patch('/pesanan-saya/{order}/selesai', [KeranjangController::class, 'selesai'])->name('pesanan.selesai');
        Route::get('/profil', [PembeliController::class, 'profil'])->name('profil');
        Route::put('/profil', [PembeliController::class, 'updateProfil'])->name('profil.update');
        Route::put('/profil/password', [PembeliController::class, 'updatePassword'])->name('profil.password');
        Route::post('/pesanan-saya/{order}/ulasan', [KeranjangController::class, 'simpanUlasan'])->name('pesanan.ulasan');
        Route::post('/beli-langsung/{product}', [KeranjangController::class, 'beliLangsung'])->name('beli.langsung');
        Route::get('/checkout-langsung', [KeranjangController::class, 'halamanCheckoutLangsung'])->name('checkout.langsung.form');
        Route::post('/checkout-langsung', [KeranjangController::class, 'prosesCheckoutLangsung'])->name('checkout.langsung.proses');
    });
});

// ---- Admin (wajib login + role admin) ----
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:admin'])
    ->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        // ---- Profil Super Admin ----
        Route::get('/profil', [ProfilController::class, 'edit'])->name('profil');
        Route::put('/profil', [ProfilController::class, 'update'])->name('profil.update');

        // ---- Kelola Toko ----
        Route::get('/toko', [TokoController::class, 'index'])->name('toko');
        Route::post('/toko', [TokoController::class, 'store'])->name('toko.store');
        Route::put('/toko/{toko}', [TokoController::class, 'update'])->name('toko.update');
        Route::patch('/toko/{toko}/setujui', [TokoController::class, 'setujui'])->name('toko.setujui');
        Route::patch('/toko/{toko}/tolak', [TokoController::class, 'tolak'])->name('toko.tolak');
        Route::delete('/toko/{toko}', [TokoController::class, 'destroy'])->name('toko.destroy');

        // ---- Kelola Produk ----
        Route::get('/produk', [ProdukController::class, 'index'])->name('produk');

        // ---- Kelola Pengguna ----
        Route::get('/pengguna', [PenggunaController::class, 'index'])->name('pengguna');
        Route::post('/pengguna', [PenggunaController::class, 'store'])->name('pengguna.store');
        Route::put('/pengguna/{pengguna}', [PenggunaController::class, 'update'])->name('pengguna.update');
        Route::patch('/pengguna/{pengguna}/status', [PenggunaController::class, 'status'])->name('pengguna.status');
        Route::delete('/pengguna/{pengguna}', [PenggunaController::class, 'destroy'])->name('pengguna.destroy');

        // ---- Konfigurasi & Laporan ----
        Route::get('/konfigurasi', [KonfigurasiController::class, 'index'])->name('konfigurasi');
        Route::put('/konfigurasi', [KonfigurasiController::class, 'update'])->name('konfigurasi.update');
        Route::get('/konfigurasi/backup', [KonfigurasiController::class, 'backup'])->name('konfigurasi.backup');

        // Master Data: Kategori & Satuan
        Route::post('/konfigurasi/kategori', [KonfigurasiController::class, 'storeKategori'])->name('konfigurasi.kategori.store');
        Route::put('/konfigurasi/kategori/{category}', [KonfigurasiController::class, 'updateKategori'])->name('konfigurasi.kategori.update');
        Route::delete('/konfigurasi/kategori/{category}', [KonfigurasiController::class, 'destroyKategori'])->name('konfigurasi.kategori.destroy');

        Route::post('/konfigurasi/satuan', [KonfigurasiController::class, 'storeSatuan'])->name('konfigurasi.satuan.store');
        Route::put('/konfigurasi/satuan/{index}', [KonfigurasiController::class, 'updateSatuan'])->name('konfigurasi.satuan.update');
        Route::delete('/konfigurasi/satuan/{index}', [KonfigurasiController::class, 'destroySatuan'])->name('konfigurasi.satuan.destroy');

        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan');
        Route::get('/laporan/export-excel', [LaporanController::class, 'exportExcel'])->name('laporan.export.excel');
        Route::get('/laporan/export-pdf', [LaporanController::class, 'exportPdf'])->name('laporan.export.pdf');

        // ---- Kelola Transaksi ----
        Route::get('/transaksi', [TransaksiController::class, 'index'])->name('transaksi');
        Route::get('/transaksi/export', [TransaksiController::class, 'export'])->name('transaksi.export');
        Route::patch('/transaksi/{id}/setujui', [TransaksiController::class, 'setujui'])->whereNumber('id')->name('transaksi.setujui');
        Route::patch('/transaksi/{id}/tolak', [TransaksiController::class, 'tolak'])->whereNumber('id')->name('transaksi.tolak');
        Route::patch('/transaksi/{id}/batal', [TransaksiController::class, 'batalkan'])->whereNumber('id')->name('transaksi.batal');
    });

require __DIR__ . '/seller.php';