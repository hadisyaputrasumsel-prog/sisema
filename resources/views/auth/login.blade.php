@extends('layouts.app')
@section('title', 'Masuk')
@section('content')
<div class="card sempit">
    <div class="auth-head">
        @if (file_exists(public_path('img/logo.png')))
            <img src="{{ asset('img/logo.png') }}" alt="Logo {{ config('sipsem.universitas') }}">
        @endif
        <div>
            <div class="auth-title">{{ config('app.name') }}</div>
            <div class="auth-sub">Sistem Seminar Mahasiswa · {{ config('sipsem.universitas') }}</div>
        </div>
    </div>
    <h1>Masuk</h1>
    <form method="POST" action="{{ route('login') }}">
        @csrf
        <label for="email">Email</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus>
        <label for="password">Kata sandi</label>
        <input id="password" name="password" type="password" required>
        <label style="display:flex;gap:8px;font-weight:400"><input type="checkbox" name="remember" style="width:auto"> Ingat saya</label>
        <div class="baris antara" style="margin-top:14px">
            <button>Masuk</button>
            <a href="{{ route('password.request') }}">Lupa kata sandi?</a>
        </div>
    </form>
    <p class="muted" style="margin-top:18px">Mahasiswa belum punya akun? <a href="{{ route('register') }}">Buat akun dengan email</a></p>
</div>
@endsection
