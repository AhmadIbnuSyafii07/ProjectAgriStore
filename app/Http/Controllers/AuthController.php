<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Email atau password salah.'])->onlyInput('email');
        }

        $user = Auth::user();

        // Penjual yang tokonya belum disetujui admin tidak boleh masuk
        if ($user->role === 'vendor') {
            $toko = DB::table('toko')->where('user_id', $user->id)->first();

            if ($toko && $toko->status !== 'aktif') {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                $pesan = $toko->status === 'ditolak'
                    ? 'Pendaftaran toko Anda ditolak oleh admin.'
                    : 'Toko Anda masih menunggu verifikasi admin.';

                return back()->withErrors(['email' => $pesan])->onlyInput('email');
            }
        }

        $request->session()->regenerate();

        return redirect(match ($user->role) {
            'admin'  => '/admin',
            'vendor' => '/seller/dashboard',
            default  => '/',
        });
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
        ]);

        User::create([
            'name'     => $validated['name'],
            'email'    => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()->route('login')->with('success', 'Registrasi berhasil, silakan login.');
    }

    // Method yang sebelumnya tidak ada dan menyebabkan error
    public function registerPenjual(Request $request)
    {
        $validated = $request->validate([
            'name'      => 'required|string|max:255',
            'email'     => 'required|string|email|max:255|unique:users',
            'password'  => 'required|string|min:8|confirmed',
            'nama_toko' => 'required|string|max:100',
            'wilayah'   => 'nullable|string|max:100',
        ]);

        DB::transaction(function () use ($validated) {
            $user = User::create([
                'name'     => $validated['name'],
                'email'    => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role'     => 'vendor',
            ]);

            // Masuk ke daftar toko di halaman admin dengan status "menunggu"
            DB::table('toko')->insert([
                'user_id'      => $user->id,
                'nama_toko'    => $validated['nama_toko'],
                'nama_pemilik' => $validated['name'],
                'email'        => $validated['email'],
                'wilayah'      => $validated['wilayah'] ?? '-',
                'status'       => 'menunggu',
                'created_at'   => now(),
                'updated_at'   => now(),
            ]);
        });

        return redirect()->route('login')
            ->with('success', 'Pendaftaran berhasil! Toko Anda akan aktif setelah diverifikasi admin.');
    }
}