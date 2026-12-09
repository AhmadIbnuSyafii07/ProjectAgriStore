@extends('layouts.layouts_buyer.buyer')

@section('title', 'Profil Akun')

@section('content')
<div class="bz-wrap" style="padding-top: 32px; padding-bottom: 56px; max-width: 960px;">
    <div style="margin-bottom: 24px;">
        <h1 style="font-family: 'Fraunces', serif; font-size: 28px; color: #1a2e22; margin: 0 0 6px;">Profil Akun Saya</h1>
        <p style="color: #5f6b63; font-size: 14.5px; margin: 0;">Kelola informasi akun dan keamanan kata sandi Anda.</p>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 24px; align-items: start;">
        {{-- KARTU 1: INFORMASI PROFIL --}}
        <div style="background: #ffffff; border: 1px solid #e4e6dc; border-radius: 16px; padding: 24px;">
            <div style="display: flex; align-items: center; gap: 14px; padding-bottom: 18px; margin-bottom: 20px; border-bottom: 1px solid #eef0e8;">
                <div style="width: 48px; height: 48px; border-radius: 12px; background: #143624; color: #ffffff; display: grid; place-items: center; font-weight: 700; font-size: 18px;">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </div>
                <div>
                    <strong style="display: block; font-size: 16px; color: #16211b;">{{ $user->name }}</strong>
                    <span style="display: inline-block; margin-top: 2px; font-size: 12px; padding: 2px 10px; border-radius: 99px; background: #e9f5ed; color: #1d6a3a; font-weight: 600;">
                        Pembeli Terdaftar
                    </span>
                </div>
            </div>

            @if (session('success'))
                <div style="background: #e9f5ed; color: #1d6a3a; border: 1px solid #c4e3cd; border-radius: 10px; padding: 10px 14px; font-size: 13.5px; margin-bottom: 16px;">
                    {{ session('success') }}
                </div>
            @endif

            <form method="POST" action="{{ route('buyer.profil.update') }}">
                @csrf
                @method('PUT')

                <div style="margin-bottom: 16px;">
                    <label for="name" style="display: block; font-size: 13.5px; font-weight: 600; color: #16211b; margin-bottom: 6px;">Nama Lengkap</label>
                    <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required
                           style="width: 100%; height: 42px; padding: 0 12px; border: 1px solid #cfd5cb; border-radius: 10px; font-size: 14.5px;">
                    @error('name') <p style="color: #a8281f; font-size: 12.5px; margin-top: 5px;">{{ $message }}</p> @enderror
                </div>

                <div style="margin-bottom: 16px;">
                    <label for="email" style="display: block; font-size: 13.5px; font-weight: 600; color: #16211b; margin-bottom: 6px;">Alamat Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required
                           style="width: 100%; height: 42px; padding: 0 12px; border: 1px solid #cfd5cb; border-radius: 10px; font-size: 14.5px;">
                    @error('email') <p style="color: #a8281f; font-size: 12.5px; margin-top: 5px;">{{ $message }}</p> @enderror
                </div>

                <div style="margin-bottom: 20px;">
                    <label style="display: block; font-size: 13.5px; font-weight: 600; color: #16211b; margin-bottom: 6px;">Bergabung Sejak</label>
                    <input type="text" value="{{ $user->created_at ? $user->created_at->format('d M Y') : '-' }}" disabled
                           style="width: 100%; height: 42px; padding: 0 12px; border: 1px solid #e4e6dc; background: #f6f7f2; color: #6c7770; border-radius: 10px; font-size: 14px;">
                </div>

                <button type="submit" style="width: 100%; height: 44px; background: #143624; color: #ffffff; border: 0; border-radius: 10px; font-weight: 600; font-size: 14.5px; cursor: pointer;">
                    Simpan Perubahan Profil
                </button>
            </form>
        </div>

        {{-- KARTU 2: UBAH KATA SANDI --}}
        <div style="background: #ffffff; border: 1px solid #e4e6dc; border-radius: 16px; padding: 24px;">
            <h2 style="font-size: 17px; font-weight: 700; color: #16211b; margin: 0 0 4px;">Keamanan Kata Sandi</h2>
            <p style="font-size: 13.5px; color: #5f6b63; margin: 0 0 20px;">Gunakan minimal 8 karakter untuk menjaga keamanan akun.</p>

            @if (session('success_password'))
                <div style="background: #e9f5ed; color: #1d6a3a; border: 1px solid #c4e3cd; border-radius: 10px; padding: 10px 14px; font-size: 13.5px; margin-bottom: 16px;">
                    {{ session('success_password') }}
                </div>
            @endif

            <form method="POST" action="{{ route('buyer.profil.password') }}">
                @csrf
                @method('PUT')

                <div style="margin-bottom: 16px;">
                    <label for="current_password" style="display: block; font-size: 13.5px; font-weight: 600; color: #16211b; margin-bottom: 6px;">Kata Sandi Saat Ini</label>
                    <input id="current_password" type="password" name="current_password" required
                           style="width: 100%; height: 42px; padding: 0 12px; border: 1px solid #cfd5cb; border-radius: 10px; font-size: 14.5px;">
                    @error('current_password') <p style="color: #a8281f; font-size: 12.5px; margin-top: 5px;">{{ $message }}</p> @enderror
                </div>

                <div style="margin-bottom: 16px;">
                    <label for="password" style="display: block; font-size: 13.5px; font-weight: 600; color: #16211b; margin-bottom: 6px;">Kata Sandi Baru</label>
                    <input id="password" type="password" name="password" required
                           style="width: 100%; height: 42px; padding: 0 12px; border: 1px solid #cfd5cb; border-radius: 10px; font-size: 14.5px;">
                    @error('password') <p style="color: #a8281f; font-size: 12.5px; margin-top: 5px;">{{ $message }}</p> @enderror
                </div>

                <div style="margin-bottom: 20px;">
                    <label for="password_confirmation" style="display: block; font-size: 13.5px; font-weight: 600; color: #16211b; margin-bottom: 6px;">Konfirmasi Kata Sandi Baru</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required
                           style="width: 100%; height: 42px; padding: 0 12px; border: 1px solid #cfd5cb; border-radius: 10px; font-size: 14.5px;">
                </div>

                <button type="submit" style="width: 100%; height: 44px; background: #3b2412; color: #ffffff; border: 0; border-radius: 10px; font-weight: 600; font-size: 14.5px; cursor: pointer;">
                    Perbarui Kata Sandi
                </button>
            </form>
        </div>
    </div>
</div>
@endsection