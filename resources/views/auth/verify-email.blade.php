@extends('layouts.app')
@section('title', 'Verifikasi email')
@section('content')
<div class="card sempit">
    <h1>Cek email Anda</h1>
    <p>Kami sudah mengirim link verifikasi ke <b>{{ auth()->user()->email }}</b>. Klik link tersebut untuk mengaktifkan akun, lalu Anda bisa mengisi formulir pendaftaran seminar.</p>
    <p class="muted">Tidak menerima email? Periksa folder spam, atau kirim ulang.</p>
    <form method="POST" action="{{ route('verification.send') }}">@csrf<button>Kirim ulang link verifikasi</button></form>
</div>
@endsection
