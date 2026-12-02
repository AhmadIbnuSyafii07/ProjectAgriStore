<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function edit()
    {
        $user = auth()->user();
        $toko = DB::table('toko')->where('user_id', $user->id)->first();

        return view('seller.profile.edit', [
            'user' => $user,
            'toko' => $toko,
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name'      => 'required|string|max:100',
            'nama_toko' => 'required|string|max:100',
            'wilayah'   => 'nullable|string|max:100',
            'email'     => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'password'  => 'nullable|string|min:8|confirmed',
        ]);

        DB::transaction(function () use ($user, $data) {
            $user->name  = $data['name'];
            $user->email = $data['email'];
            if (! empty($data['password'])) {
                $user->password = Hash::make($data['password']);
            }
            $user->save();

            // Sinkronkan juga ke tabel 'toko' agar Admin dan Pembeli selalu sama
            DB::table('toko')->updateOrInsert(
                ['user_id' => $user->id],
                [
                    'nama_toko'    => $data['nama_toko'],
                    'nama_pemilik' => $data['name'],
                    'email'        => $data['email'],
                    'wilayah'      => $data['wilayah'] ?? '-',
                    'updated_at'   => now(),
                ]
            );
        });

        return back()->with('success', 'Profil toko berhasil diperbarui.');
    }
}