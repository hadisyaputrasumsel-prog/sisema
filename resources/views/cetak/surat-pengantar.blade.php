@extends('cetak.layout')
@section('title', \App\Models\SuratPengantar::JENIS[$s->jenis] ?? 'Surat Pengantar')
@section('isi')
@php
    $tglSurat = $s->tanggal_surat ?? now();
    $fakultas = $s->prodi?->fakultas ?? config('sipsem.fakultas');
    $hal = $s->jenis === 'Penelitian'
        ? 'Permohonan Izin Penelitian'
        : 'Permohonan Kuliah Kerja Lapangan (KKL) / Magang';
    $periodeAktif = \App\Models\Setting::periodeAktif();
@endphp
<style>
    .meta-surat{margin-top:16px;width:100%;border-collapse:collapse;font-size:11.5pt}
    .meta-surat td{padding:2px 4px;vertical-align:top}
    .tujuan-surat{margin:16px 0 14px 48px;font-size:11.5pt;line-height:1.4}
    .isi-surat{margin-left:48px;font-size:11.5pt;line-height:1.5;text-align:justify}
    .isi-surat p{margin:10px 0}
    table.tbl-mhs{width:100%;border-collapse:collapse;margin:10px 0}
    table.tbl-mhs th,table.tbl-mhs td{border:1px solid #000;padding:4px 8px;font-size:11pt}
    table.tbl-mhs th{text-align:center;font-weight:bold}
    .ttd-dekan{margin-top:26px;margin-left:auto;width:270px;font-size:11.5pt;line-height:1.35;page-break-inside:avoid}
    .tembusan{margin-top:34px;margin-left:48px;font-size:9.5pt;line-height:1.4;page-break-inside:avoid}
</style>

<table class="meta-surat">
    <tr>
        <td style="width:85px">Nomor</td>
        <td style="width:12px">:</td>
        <td>{{ $s->nomor_surat ?: '..... / ..... / ..... / '.date('Y') }}</td>
        <td style="text-align:right;white-space:nowrap">{{ config('sipsem.kota') }}, {{ $tglSurat->translatedFormat('j F Y') }}</td>
    </tr>
    <tr>
        <td>Lampiran</td>
        <td>:</td>
        <td colspan="2">-</td>
    </tr>
    <tr>
        <td>Perihal</td>
        <td>:</td>
        <td colspan="2">{{ $hal }}</td>
    </tr>
</table>

<div class="tujuan-surat">
    Kepada Yth.<br>
    <b>{{ $s->kepada }}</b><br>
    <b>{{ $s->instansi }}</b><br>
    <div style="margin-top:8px">
        Di –<br>
        <span style="display:inline-block;margin-left:24px">{{ $s->alamat_instansi ?: 'Tempat.' }}</span>
    </div>
</div>

<div class="isi-surat">
    <p>Dengan Hormat,</p>
    <p>
        Dalam rangka memenuhi salah satu persyaratan akademik pada Program Studi {{ $s->prodi?->nama }} {{ $fakultas }} {{ config('sipsem.universitas') }} Tahun Akademik {{ $periodeAktif }}, maka dari itu kami mengharapkan kesediaan Bapak/Ibu untuk dapat memberikan izin kepada mahasiswa di bawah ini :
    </p>

    <table class="tbl-mhs">
        <thead>
            <tr>
                <th style="width:36px">No</th>
                <th>Nama</th>
                <th style="width:130px">NIM</th>
                <th style="width:170px">Program Studi</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="c">1.</td>
                <td>{{ $s->nama }}</td>
                <td class="c">{{ $s->nim }}</td>
                <td class="c">{{ $s->prodi?->nama }}</td>
            </tr>
        </tbody>
    </table>

    @if ($s->jenis === 'Penelitian')
        <p>Untuk mengadakan penelitian / pengambilan data pada Perusahaan/Instansi yang Bapak/Ibu pimpin dengan judul: <i>"{{ $s->judul }}"</i>.</p>
    @else
        <p>Untuk mengadakan Kuliah Kerja Lapangan (KKL)/Magang pada Perusahaan/Instansi yang Bapak/Ibu pimpin.</p>
    @endif

    <p>
        @if ($s->tanggal_mulai)
            Kegiatan tersebut dilaksanakan terhitung mulai tanggal {{ $s->tanggal_mulai->translatedFormat('j F Y') }}@if($s->tanggal_selesai) – {{ $s->tanggal_selesai->translatedFormat('j F Y') }}@endif. Adapun jadwal di luar tanggal tersebut dapat menyesuaikan jika dibutuhkan.
        @endif
        Perlu diketahui bahwa data dan/atau laporan yang diperoleh hanya digunakan untuk kepentingan Akademik semata.
    </p>

    <p>Demikianlah permohonan ini kami sampaikan. Atas perhatian dan bantuan yang diberikan, sebelumnya kami ucapkan terima kasih.</p>
</div>

<div class="ttd-dekan">
    Mengetahui,<br>
    <b>Dekan {{ $fakultas }}</b><br><br><br><br><br>
    <u><b>{{ $s->nama_dekan ?: '........................................' }}</b></u>
    @if ($s->nidn_dekan)
        <br>NIDN. {{ $s->nidn_dekan }}
    @endif
</div>

<div class="tembusan">
    Tembusan :<br>
    - Wakil Rektor I;<br>
    - Yang Bersangkutan;
</div>
@endsection
