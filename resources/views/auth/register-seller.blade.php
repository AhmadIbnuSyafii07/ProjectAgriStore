@extends('layouts.auth')
@section('title', 'Daftar Penjual')

@section('content')
    <h1>Daftar Akun Penjual</h1>

    @if ($errors->any())
        <div class="error">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('penjual.register') }}">
        @csrf
        <label>Nama Pemilik</label>
        <input type="text" name="name" value="{{ old('name') }}" placeholder="Nama lengkap Anda" required>

        <label>Nama Toko</label>
        <input type="text" name="nama_toko" value="{{ old('nama_toko') }}" placeholder="Contoh: Toko Tani Makmur" required>

        <label>Wilayah / Kota (Opsional)</label>
        <input type="text" name="wilayah" value="{{ old('wilayah') }}" placeholder="Contoh: Pekanbaru, Riau">

        <label>Email</label>
        <input type="email" name="email" value="{{ old('email') }}" placeholder="email@contoh.com" required>

        <label>Password</label>
        <input type="password" name="password" placeholder="Minimal 8 karakter" required>

        <label>Konfirmasi Password</label>
        <input type="password" name="password_confirmation" placeholder="Ulangi password" required>

        <button type="submit">Daftar sebagai Penjual</button>
    </form>

    <div class="link">Sudah punya akun? <a href="{{ route('login') }}">Login</a></div>
@endsection