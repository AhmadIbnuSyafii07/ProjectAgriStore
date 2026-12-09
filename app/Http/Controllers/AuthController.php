<?php

namespace App\Http\Controllers;

use App\Models\Pengaturan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    private function captchaAktif(): bool
    {
        return (string) Pengaturan::ambil('aman_captcha', '0') === '1';
    }

    public function showLogin()
    {
        $a = rand(1, 9);
        $b = rand(1, 9);
        session(['captcha_jawaban' => $a + $b]);

        return view('auth.login', [
            'captchaAktif' => $this->captchaAktif(),
            'captchaSoal'  => "$a + $b",
        ]);
    }

    public function login(Request $request)
    {
        $rules = [
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ];

        $messages = [];

        if ($this->captchaAktif()) {
            $rules['captcha'] = ['required', 'numeric'];
            $messages['captcha.required'] = 'Harap isi jawaban verifikasi keamanan.';
            $messages['captcha.numeric']  = 'Jawaban keamanan harus berupa angka.';
        }

        $validated = $request->validate($rules, $messages);

        if ($this->captchaAktif() && (int) $request->input('captcha') !== (int) session('captcha_jawaban')) {
            return back()
                ->withErrors(['captcha' => 'Jawaban verifikasi keamanan salah, silakan hitung ulang.'])
                ->onlyInput('email');
        }

        $credentials = [
            'email'    => $validated['email'],
            'password' => $validated['password'],
        ];

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Email atau password salah.'])->onlyInput('email');
        }

        $user = Auth::user();

        // Cek jika akun ditangguhkan (suspend) oleh admin
        if (isset($user->is_active) && ! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors(['email' => 'Akun Anda sedang ditangguhkan oleh admin.'])->onlyInput('email');
        }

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