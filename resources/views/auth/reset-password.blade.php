@extends('layouts.app')
@section('title', 'Atur ulang kata sandi')
@section('content')
<div class="card sempit">
    <h1>Buat kata sandi baru</h1>
    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <label for="email">Email</label>
        <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required>
        <label for="password">Kata sandi baru (min. 8 karakter)</label>
        <input id="password" name="password" type="password" required>
        <label for="password_confirmation">Ulangi kata sandi</label>
        <input id="password_confirmation" name="password_confirmation" type="password" required>
        <div style="margin-top:14px"><button>Simpan</button></div>
    </form>
</div>
@endsection
