@extends('layouts.app')
@section('title', 'Buat akun')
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
    <h1>Buat akun mahasiswa</h1>
    <p class="muted">Setelah mendaftar, kami mengirim link verifikasi ke email Anda.</p>
    <form method="POST" action="{{ route('register') }}">
        @csrf
        <label for="name">Nama lengkap</label>
        <input id="name" name="name" value="{{ old('name') }}" required>
        <label for="nim">NIM</label>
        <input id="nim" name="nim" value="{{ old('nim') }}" required>
        <label for="no_hp">No. HP / WhatsApp</label>
        <input id="no_hp" name="no_hp" value="{{ old('no_hp') }}" placeholder="mis. 081234567890" required>
        <label for="prodi_id">Program studi</label>
        <select id="prodi_id" name="prodi_id" required>
            <option value="">-- pilih --</option>
            @foreach ($prodis as $pr)<option value="{{ $pr->id }}" @selected(old('prodi_id') == $pr->id)>{{ $pr->nama }}</option>@endforeach
        </select>
        <label for="email">Email</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required>
        <label for="password">Kata sandi (min. 8 karakter)</label>
        <input id="password" name="password" type="password" required>
        <label for="password_confirmation">Ulangi kata sandi</label>
        <input id="password_confirmation" name="password_confirmation" type="password" required>
        <div style="margin-top:16px"><button>Buat akun</button></div>
    </form>
    <p class="muted" style="margin-top:18px">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
</div>
@endsection
