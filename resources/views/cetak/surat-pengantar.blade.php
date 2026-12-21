@extends('cetak.layout')
@section('title', \App\Models\SuratPengantar::JENIS[$s->jenis] ?? 'Surat Pengantar')
@section('isi')
@php
    $tglSurat = $s->tanggal_surat ?? now();
    $fakultas = $s->prodi?->fakultas ?? config('sipsem.fakultas');
    $hal = $s->jenis === 'Penelitian'
        ? 'Permohonan Izin Penelitian'
        : 'Permohonan Izin Magang / Kuliah Kerja Lapangan (KKL)';
@endphp
<style>
    .meta-surat{margin-top:16px;width:100%;border-collapse:collapse;font-size:11.5pt}
    .meta-surat td{padding:2px 4px;vertical-align:top}
    .tujuan-surat{margin:16px 0;font-size:11.5pt;line-height:1.45}
    .isi-surat{font-size:11.5pt;line-height:1.55;text-align:justify}
    .isi-surat p{margin:10px 0}
    .ttd-dekan{margin-top:28px;margin-left:auto;width:270px;font-size:11.5pt;line-height:1.35;page-break-inside:avoid}
</style>

<table class="meta-surat">
    <tr>
        <td style="width:85px">Nomor</td>
        <td style="width:12px">:</td>
        <td>{{ $s->nomor_surat ?: '..... / ..... / ..... / '.date('Y') }}</td>
        <td style="text-align:right">{{ config('sipsem.kota') }}, {{ $tglSurat->translatedFormat('j F Y') }}</td>
    </tr>
    <tr>
        <td>Lampiran</td>
        <td>:</td>
        <td colspan="2">-</td>
    </tr>
    <tr>
        <td>Perihal</td>
        <td>:</td>
        <td colspan="2"><b>{{ $hal }}</b></td>
    </tr>
</table>

<div class="tujuan-surat">
    Kepada Yth.<br>
    <b>{{ $s->kepada }}</b><br>
    <b>{{ $s->instansi }}</b><br>
    {{ $s->alamat_instansi }}
</div>

<div class="isi-surat">
    <p>Dengan hormat,</p>
    <p>
        Dalam rangka memenuhi persyaratan akademik pada Program Studi {{ $s->prodi?->nama }} {{ $fakultas }} {{ config('sipsem.universitas') }}, dengan ini kami mohon kesediaan Bapak/Ibu untuk dapat memberikan izin
        @if ($s->jenis === 'Penelitian')
            pelaksanaan penelitian / pengambilan data
        @else
            pelaksanaan kegiatan Magang / Kuliah Kerja Lapangan (KKL)
        @endif
        di instansi/perusahaan yang Bapak/Ibu pimpin kepada mahasiswa berikut:
    </p>
    <table class="data" style="margin:10px 0 10px 18px">
        <tr><td style="width:165px">Nama Mahasiswa</td><td>: <b>{{ $s->nama }}</b></td></tr>
        <tr><td>NIM</td><td>: {{ $s->nim }}</td></tr>
        <tr><td>Program Studi</td><td>: {{ $s->prodi?->nama }}</td></tr>
        <tr><td>Semester</td><td>: {{ $s->semester }}</td></tr>
        <tr><td>{{ $s->jenis === 'Penelitian' ? 'Judul Penelitian' : 'Topik / Rencana Kegiatan' }}</td><td>: {{ $s->judul }}</td></tr>
        @if ($s->tanggal_mulai)
            <tr><td>Waktu Pelaksanaan</td><td>: {{ $s->tanggal_mulai->translatedFormat('j F Y') }}@if($s->tanggal_selesai) s.d. {{ $s->tanggal_selesai->translatedFormat('j F Y') }}@endif</td></tr>
        @endif
    </table>
    <p>
        Demikian surat permohonan ini kami sampaikan. Atas perhatian dan kerja sama Bapak/Ibu, kami ucapkan terima kasih.
    </p>
</div>

<div class="ttd-dekan">
    Dekan {{ $fakultas }},<br><br><br><br><br>
    <b>{{ $s->nama_dekan ?: '........................................' }}</b>
    @if ($s->nidn_dekan)
        <br><b>NUPTK/NIDN. {{ $s->nidn_dekan }}</b>
    @endif
</div>
@endsection
