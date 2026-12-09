<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProfilController extends Controller
{
    public function edit()
    {
        $user = auth()->user();

        return view('admin.profil', [
            'user'    => $user,
            'fotoUrl' => $this->resolvePhotoUrl($user),
        ]);
    }

    public function update(Request $request)
    {
        $user =$request->user();

        $data =$request->validate([
            'name'        => ['required', 'string', 'max:100'],
            'email'       => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'foto_profil' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'password'    => ['nullable', 'string', 'min:8', 'confirmed'],
        ], [
            'foto_profil.image' => 'File foto profil harus berupa gambar.',
            'foto_profil.max'   => 'Ukuran foto profil maksimal 2 MB.',
        ]);

        if ($request->hasFile('foto_profil')) {$oldPath = $this->findRawPhotoPath($user);
            if ($oldPath && Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }

            $newPath =$request->file('foto_profil')->store('avatars', 'public');
            foreach (['profile_photo_path', 'avatar', 'foto', 'photo'] as $col) {
                if (Schema::hasColumn('users', $col)) {$user->{$col} =$newPath;
                }
            }
            session(['user_avatar_' . $user->id =>$newPath]);
        }

        $user->name  =$data['name'];
        $user->email =$data['email'];

        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }

        $user->save();

        return back()->with('success', 'Profil Super Admin berhasil diperbarui.');
    }

    private function findRawPhotoPath($user): ?string
    {
        foreach (['profile_photo_path', 'avatar', 'foto', 'photo'] as $col) {
            if (! empty($user->{$col})) {
                return ltrim((string) $user->{$col}, '/');
            }
        }
        $sess = session('user_avatar_' .$user->id);
        return $sess ? ltrim((string) $sess, '/') : null;
    }

    private function resolvePhotoUrl($user): ?string
    {
        $raw = $this->findRawPhotoPath($user);
        return $raw ? asset('storage/' . $raw) : null;
    }
}