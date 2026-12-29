@extends('layouts.app')
@section('title', 'Data dosen')
@section('content')
<div class="card">
    <div class="baris antara">
        <div>
            <h1 style="margin:0">Data Dosen @if(auth()->user()->prodi)<span class="muted">· {{ auth()->user()->prodi->nama }}</span>@endif</h1>
            <p class="muted" style="margin:4px 0 0">Dipakai sebagai pilihan dosen pembimbing (oleh mahasiswa) dan dosen penguji (oleh Kaprodi).</p>
        </div>
        <span class="badge b-biru">{{ $dosens->count() }} dosen</span>
    </div>
    <form method="POST" action="{{ route('kaprodi.dosen.tambah') }}" class="baris" style="margin:14px 0;padding:10px 12px;background:#f8fafc;border:1px solid var(--garis);border-radius:10px;gap:8px">
        @csrf
        <input name="nama" placeholder="Nama dosen beserta gelar" required style="flex:2;min-width:220px">
        <input name="nidn" placeholder="NUPTK (opsional)" style="flex:1;min-width:140px">
        <button class="kecil">+ Tambah Dosen</button>
    </form>
    <div class="table-wrap">
    <table>
        <tr><th>Nama</th><th>NUPTK</th><th>Prodi</th><th>Status</th><th style="width:120px">Aksi</th></tr>
        @foreach ($dosens as $d)
        <tr>
            <td><b>{{ $d->nama }}</b></td>
            <td>{{ $d->nidn ?? '-' }}</td>
            <td>{{ $d->prodi?->nama ?? '-' }}</td>
            <td>@if($d->aktif)<span class="badge b-hijau">Aktif</span>@else<span class="badge b-abu">Nonaktif</span>@endif</td>
            <td><form method="POST" action="{{ route('kaprodi.dosen.toggle', $d) }}">@csrf @method('PATCH')<button class="sek kecil">{{ $d->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button></form></td>
        </tr>
        @endforeach
    </table>
    </div>
</div>
@endsection
