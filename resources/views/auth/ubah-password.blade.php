@extends('layouts.app')
@section('title', 'Profil & Ubah Password')
@section('content')
@include('partials.foto-profil', ['user' => $user])

<div class="card" style="max-width:560px">
    <h1 style="margin:0 0 6px">Ubah Password Akun</h1>
    <p class="muted" style="margin:0 0 16px">{{ $user->name }} · {{ \App\Models\User::ROLES[$user->role] ?? ucfirst($user->role) }}. Gunakan kata sandi minimal 8 karakter.</p>

    <form method="POST" action="{{ route('akun.password.simpan') }}">
        @csrf
        <div style="margin-bottom:12px">
            <label for="current_password">Kata sandi saat ini</label>
            <input id="current_password" type="password" name="current_password" placeholder="Masukkan kata sandi saat ini" required>
        </div>
        <div style="margin-bottom:12px">
            <label for="password">Kata sandi baru</label>
            <input id="password" type="password" name="password" placeholder="Minimal 8 karakter" required>
        </div>
        <div style="margin-bottom:16px">
            <label for="password_confirmation">Ulangi kata sandi baru</label>
            <input id="password_confirmation" type="password" name="password_confirmation" placeholder="Ulangi kata sandi baru" required>
        </div>
        <div class="baris">
            <button>Simpan Password</button>
            <a class="btn sek" href="{{ route($user->homeRoute()) }}">Kembali</a>
        </div>
    </form>
</div>
@endsection
