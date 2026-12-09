<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function edit()
    {
        $user = auth()->user();
        $toko = Schema::hasTable('toko')
            ? DB::table('toko')->where('user_id', $user->id)->first()
            : null;

        $fotoUrl = $this->resolvePhotoUrl($user, $toko);

        return view('seller.profile.edit', [
            'user'    => $user,
            'toko'    => $toko,
            'fotoUrl' => $fotoUrl,
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name'        => 'required|string|max:100',
            'nama_toko'   => 'required|string|max:100',
            'wilayah'     => 'nullable|string|max:100',
            'email'       => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'foto_profil' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'password'    => 'nullable|string|min:8|confirmed',
        ], [
            'foto_profil.image' => 'File foto profil harus berupa gambar.',
            'foto_profil.max'   => 'Ukuran foto profil maksimal 2 MB.',
        ]);

        $newPhotoPath = null;
        if ($request->hasFile('foto_profil')) {
            $oldPath = $this->findRawPhotoPath($user);
            if ($oldPath && Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }
            $newPhotoPath = $request->file('foto_profil')->store('avatars', 'public');
        }

        DB::transaction(function () use ($user, $data, $newPhotoPath) {
            $user->name  = $data['name'];
            $user->email = $data['email'];
            if (! empty($data['password'])) {
                $user->password = Hash::make($data['password']);
            }

            if ($newPhotoPath) {
                foreach (['profile_photo_path', 'avatar', 'foto', 'photo'] as $col) {
                    if (Schema::hasColumn('users', $col)) {
                        $user->{$col} = $newPhotoPath;
                    }
                }
                session(['user_avatar_' . $user->id => $newPhotoPath]);
            }

            $user->save();

            if (Schema::hasTable('toko')) {
                $tokoPayload = [
                    'nama_toko'    => $data['nama_toko'],
                    'nama_pemilik' => $data['name'],
                    'email'        => $data['email'],
                    'wilayah'      => $data['wilayah'] ?? '-',
                    'updated_at'   => now(),
                ];

                if ($newPhotoPath) {
                    foreach (['logo', 'foto', 'avatar'] as $tCol) {
                        if (Schema::hasColumn('toko', $tCol)) {
                            $tokoPayload[$tCol] = $newPhotoPath;
                        }
                    }
                }

                DB::table('toko')->updateOrInsert(
                    ['user_id' => $user->id],
                    $tokoPayload
                );
            }
        });

        return back()->with('success', 'Profil toko dan foto berhasil diperbarui.');
    }

    private function findRawPhotoPath($user, $toko = null): ?string
    {
        foreach (['profile_photo_path', 'avatar', 'foto', 'photo'] as $col) {
            if (! empty($user->{$col})) {
                return ltrim((string) $user->{$col}, '/');
            }
        }
        if ($toko) {
            foreach (['logo', 'foto', 'avatar'] as $tCol) {
                if (! empty($toko->{$tCol})) {
                    return ltrim((string) $toko->{$tCol}, '/');
                }
            }
        }
        $sess = session('user_avatar_' . $user->id);
        return $sess ? ltrim((string) $sess, '/') : null;
    }

    private function resolvePhotoUrl($user, $toko = null): ?string
    {
        $raw = $this->findRawPhotoPath($user, $toko);
        return $raw ? asset('storage/' . $raw) : null;
    }
}