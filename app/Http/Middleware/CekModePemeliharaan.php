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
        // Lewati jika tabel pengaturan belum siap
        if (! Schema::hasTable('pengaturan')) {
            return $next($request);
        }

        // Lewati jika mode pemeliharaan sedang nonaktif ('0')
        if (Pengaturan::ambil('mode_pemeliharaan', '0') !== '1') {
            return $next($request);
        }

        // Izinkan rute login, logout, area admin, aset storage, dan health-check
        if ($request->is('login', 'login/*', 'logout', 'admin', 'admin/*', 'storage/*', 'up')) {
            return $next($request);
        }

        // Izinkan pengguna yang login sebagai Super Admin
        if ($request->user()?->role === 'admin') {
            return $next($request);
        }

        $p = Pengaturan::semua();

        return response()->view('errors.maintenance', compact('p'), 503);
    }
}