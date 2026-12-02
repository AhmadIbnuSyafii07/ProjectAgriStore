@extends('layouts.auth')
@section('title', 'Daftar Seller')

@section('content')
    <h1>Daftar Akun Seller</h1>

    @if ($errors->any())
        <div class="error">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('seller.register') }}">
        @csrf
        <label>Nama</label>
        <input type="text" name="name" value="{{ old('name') }}" required>

        <label>Email</label>
        <input type="email" name="email" value="{{ old('email') }}" required>

        <label>Password</label>
        <input type="password" name="password" required>

        <label>Konfirmasi Password</label>
        <input type="password" name="password_confirmation" required>

        <button type="submit">Daftar sebagai Seller</button>
    </form>

    <div class="link">Sudah punya akun? <a href="{{ route('login') }}">Login</a></div>
@endsection