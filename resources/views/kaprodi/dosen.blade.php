@extends('layouts.app')
@section('title', 'Data dosen')
@section('content')
<div class="card">
    <h1>Data dosen @if(auth()->user()->prodi)<span class="muted">· {{ auth()->user()->prodi->nama }}</span>@endif</h1>
    <p class="muted">Dipakai sebagai pilihan dosen pembimbing (oleh mahasiswa) dan dosen penguji (oleh Kaprodi).</p>
    <form method="POST" action="{{ route('kaprodi.dosen.tambah') }}" class="baris" style="margin-bottom:16px">
        @csrf
        <input name="nama" placeholder="Nama dosen beserta gelar" required style="flex:2;min-width:220px">
        <input name="nidn" placeholder="NUPTK (opsional)" style="flex:1;min-width:140px">
        <button>Tambah</button>
    </form>
    <table>
        <tr><th>Nama</th><th>NUPTK</th><th>Prodi</th><th>Status</th><th></th></tr>
        @foreach ($dosens as $d)
        <tr><td>{{ $d->nama }}</td><td>{{ $d->nidn ?? '-' }}</td><td>{{ $d->prodi?->nama ?? '-' }}</td>
            <td>@if($d->aktif)<span class="badge b-hijau">Aktif</span>@else<span class="badge b-abu">Nonaktif</span>@endif</td>
            <td><form method="POST" action="{{ route('kaprodi.dosen.toggle', $d) }}">@csrf @method('PATCH')<button class="sek kecil">{{ $d->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button></form></td></tr>
        @endforeach
    </table>
</div>
@endsection
