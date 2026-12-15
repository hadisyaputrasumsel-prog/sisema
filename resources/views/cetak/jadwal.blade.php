@extends('cetak.layout')
@section('title', 'Jadwal Ujian Seminar KKL/Magang')
@section('isi')
<style>
    .judul-jadwal{text-align:center;font-weight:bold;font-size:11pt;line-height:1.35;margin:14px 0 12px}
    .grup-jadwal{margin-top:14px;page-break-inside:avoid}
    .grup-header{display:flex;justify-content:space-between;font-weight:bold;font-size:10.5pt;margin-bottom:4px}
    table.garis-jadwal{width:100%;border-collapse:collapse}
    table.garis-jadwal th,table.garis-jadwal td{border:1px solid #000;padding:3px 6px;font-size:10pt}
    table.garis-jadwal th{text-align:center;font-weight:bold}
    .ttd-kaprodi{margin-top:24px;margin-left:auto;width:240px;font-size:10.5pt;line-height:1.35;page-break-inside:avoid}
</style>

<div class="judul-jadwal">
    JADWAL UJIAN SEMINAR KULIAH KERJA LAPANGAN (KKL) / MAGANG<br>
    @if($prodi)PROGRAM STUDI {{ strtoupper($prodi->nama) }} @endif{{ strtoupper($prodi?->fakultas ?? config('sipsem.fakultas')) }}<br>
    {{ strtoupper(config('sipsem.universitas')) }}<br>
    PERIODE {{ strtoupper($periode ?? config('sipsem.periode')) }}
</div>

@php
    $groups = $list->groupBy(fn ($p) => $p->tanggal_ujian->format('Y-m-d').'|'.mb_strtolower(trim($p->ruang)));
@endphp

@foreach ($groups as $items)
    @php
        $first = $items->first();
        $ruangLabel = preg_replace('/^Ruang\s+/i', '', trim($first->ruang));
    @endphp
    <div class="grup-jadwal">
        <div class="grup-header">
            <span>Ruang {{ $ruangLabel }}</span>
            <span>{{ $first->tanggal_ujian->translatedFormat('l, j F Y') }}</span>
        </div>
        <table class="garis-jadwal">
            <thead>
                <tr>
                    <th style="width:28px">NO</th>
                    <th style="width:92px">Waktu</th>
                    <th>Nama Mahasiswa</th>
                    <th style="width:96px">NIM</th>
                    <th>Ketua Penguji</th>
                    <th>Penguji</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($items->values() as $i => $p)
                    <tr>
                        <td class="c">{{ $i + 1 }}</td>
                        <td class="c" style="white-space:nowrap">{{ $p->waktuUjian() }}</td>
                        <td>{{ $p->nama }}</td>
                        <td class="c">{{ $p->nim }}</td>
                        <td>{{ $p->namaKetuaPenguji() }}</td>
                        <td>{{ $p->penguji?->nama }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endforeach

<div class="ttd-kaprodi">
    {{ config('sipsem.kota') }}, {{ now()->translatedFormat('j F Y') }}<br>
    <b>Ketua Program Studi</b><br><br><br><br>
    <b>{{ auth()->user()->name }}</b>
    @if (auth()->user()->nidn)
        <br><b>NUPTK. {{ auth()->user()->nidn }}</b>
    @endif
</div>
@endsection
