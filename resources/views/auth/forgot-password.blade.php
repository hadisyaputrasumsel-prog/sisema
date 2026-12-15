@extends('layouts.app')
@section('title', 'Lupa kata sandi')
@section('content')
<div class="card sempit">
    <h1>Lupa kata sandi</h1>
    <p class="muted">Masukkan email akun Anda. Kami kirimkan link untuk membuat kata sandi baru.</p>
    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <label for="email">Email</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required>
        <div style="margin-top:14px"><button>Kirim link</button> <a href="{{ route('login') }}" style="margin-left:10px">Kembali</a></div>
    </form>
</div>
@endsection
