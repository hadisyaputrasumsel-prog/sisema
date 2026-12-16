@extends('cetak.layout')
@section('title', 'Checklist '.$p->nim.' - '.$p->nama)
@section('isi')
<div class="judul">Formulir Pendaftaran Seminar {{ in_array($p->jenis, ['Proposal Skripsi', 'Skripsi']) ? $p->jenis : 'Kuliah Kerja Lapangan (KKL) / Magang' }}</div>
<table class="data">
    <tr><td style="width:160px">Nama</td><td style="width:12px">:</td><td>{{ $p->nama }}</td></tr>
    <tr><td>NIM</td><td>:</td><td>{{ $p->nim }}</td></tr>
    <tr><td>Semester / Periode</td><td>:</td><td>{{ $p->semester }} / {{ $p->periode }}</td></tr>
    <tr><td>{{ $p->pembimbing2 ? 'Dosen Pembimbing 1' : 'Dosen Pembimbing' }}</td><td>:</td><td>{{ $p->pembimbing->nama }}</td></tr>
    @if ($p->pembimbing2)
        <tr><td>Dosen Pembimbing 2</td><td>:</td><td>{{ $p->pembimbing2->nama }}</td></tr>
    @endif
    <tr><td>Judul Laporan</td><td>:</td><td>{{ $p->judul }}</td></tr>
</table>
<table class="garis">
    <tr><th style="width:40px">No</th><th>Kelengkapan Berkas</th><th style="width:85px">Checklist</th></tr>
    @foreach (\App\Models\Pendaftaran::berkasUntuk($p->jenis) as $i => $b)
        <tr><td class="c">{{ $i + 1 }}</td><td>{{ $b }}</td><td class="c" style="font-size:15pt">{{ ($p->ceklist[$i] ?? false) ? '✓' : '' }}</td></tr>
    @endforeach
</table>
<p style="margin-top:24px"><b>Dosen Penguji {{ $p->jenis }}</b>
    @if ($p->penguji) : <b>{{ $p->penguji->nama }}</b> @else ..........................................................(diisi oleh Kaprodi) @endif</p>
@if ($p->tanggal_ujian)
    <p>Jadwal ujian: {{ $p->tanggal_ujian->translatedFormat('l, j F Y') }}, pukul {{ $p->jamUjianSingkat() }} WIB, ruang {{ $p->ruang }}</p>
@endif
<div class="ttd">
    {{ config('sipsem.kota') }}, {{ ($p->diverifikasi_pada ?? now())->translatedFormat('j F Y') }}<br>
    <b>Verifikator</b><br><br><br><br><br>
    @if ($p->verifikator)
        <u>{{ $p->verifikator->name }}</u>
    @else
        ..........................................
    @endif
</div>
@endsection
