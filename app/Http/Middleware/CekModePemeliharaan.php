<?php

namespace App\Http\Middleware;

use App\Models\Pengaturan;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class CekModePemeliharaan
{
    public function handle(Request $request, Closure $next): Response
    {
        // Lewati jika tabel pengaturan belum siap (misal saat migrasi awal)
        if (! Schema::hasTable('pengaturan')) {
            return $next($request);
        }

        // Lewati jika mode pemeliharaan sedang nonaktif ('0')
        if (Pengaturan::ambil('mode_pemeliharaan', '0') !== '1') {
            return $next($request);
        }

        // Izinkan rute login/logout dan seluruh area admin agar Super Admin tidak terkunci keluar
        if ($request->is('login', 'logout', 'admin', 'admin/*', 'up')) {
            return $next($request);
        }

        // Izinkan pengguna yang login sebagai admin
        if ($request->user()?->role === 'admin') {
            return $next($request);
        }

        $p = Pengaturan::semua();

        return response()->view('errors.maintenance', compact('p'), 503);
    }
}