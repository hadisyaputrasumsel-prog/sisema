@extends('layouts.app')
@section('title', 'Ubah Email')
@section('content')
<div class="card" style="max-width:560px">
    <h1 style="margin:0 0 6px">Ubah Email Akun</h1>
    <p class="muted" style="margin:0 0 16px">Setelah email diubah, tautan verifikasi akan dikirim ke email baru Anda.</p>

    <form method="POST" action="{{ route('mahasiswa.email.simpan') }}">
        @csrf
        <div style="margin-bottom:12px">
            <label>Email saat ini</label>
            <input type="text" value="{{ $user->email }}" disabled>
        </div>
        <div style="margin-bottom:12px">
            <label>Email baru</label>
            <input type="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" required>
        </div>
        <div style="margin-bottom:16px">
            <label>Kata sandi saat ini</label>
            <input type="password" name="password" placeholder="Masukkan kata sandi akun Anda" required>
        </div>
        <div class="baris">
            <button>Simpan &amp; Kirim Verifikasi</button>
            <a class="btn sek" href="{{ route('mahasiswa.index') }}">Kembali</a>
        </div>
    </form>
</div>
@endsection
