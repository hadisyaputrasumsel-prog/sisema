@extends('layouts.app')
@section('title', 'Ubah Email')
@section('content')
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:16px;align-items:start">
    <div class="card" style="margin-bottom:0">
        <h1 style="margin:0 0 6px">Ubah Email Akun</h1>
        <p class="muted" style="margin:0 0 16px">Setelah email diubah, tautan verifikasi akan dikirim ke email baru Anda.</p>

        <form method="POST" action="{{ route('mahasiswa.email.simpan') }}">
            @csrf
            <div style="margin-bottom:12px">
                <label style="margin-top:0">Email saat ini</label>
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

    <div class="card" style="margin-bottom:0;border-left:4px solid var(--biru);background:#f8fafc">
        <h2 style="margin:0 0 8px;font-size:16px">Informasi Verifikasi Email</h2>
        <div style="margin-bottom:12px">
            <span class="badge {{ $user->hasVerifiedEmail() ? 'b-hijau' : 'b-kuning' }}">
                {{ $user->hasVerifiedEmail() ? 'Email saat ini terverifikasi' : 'Menunggu verifikasi' }}
            </span>
        </div>
        <ul style="margin:0;padding-left:18px;color:#475569;font-size:13.5px;line-height:1.65">
            <li>Pastikan menggunakan alamat email aktif yang dapat Anda buka untuk menerima notifikasi jadwal ujian dan hasil seminar.</li>
            <li>Setelah menyimpan perubahan, cek kotak masuk atau folder <b>Spam</b> pada email baru Anda untuk klik tautan verifikasi.</li>
            <li>Demi keamanan, Anda wajib memasukkan kata sandi akun saat ini sebelum mengganti email.</li>
        </ul>
    </div>
</div>
@endsection
