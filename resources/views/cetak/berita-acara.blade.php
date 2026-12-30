@extends('cetak.layout')
@section('title', 'Berita Acara & Penilaian - '.$p->nama)
@section('isi')
@php
    $butuhDuaPenguji = \App\Models\Pendaftaran::butuhDuaPenguji($p->jenis);
    $tglUjian = $p->tanggal_berita_acara ?? $p->tanggal_ujian ?? now();
@endphp
<style>
    .ba-halaman-2{page-break-before:always}
    .ba-kotak{border:1px solid #000;padding:8px 12px;margin-top:10px}
    .ba-opsi{margin:6px 0 6px 14px;line-height:1.55}
    .ba-ttd-grid{display:grid;grid-template-columns:repeat({{ $butuhDuaPenguji ? 3 : 2 }}, 1fr);gap:16px;margin-top:26px;text-align:center;page-break-inside:avoid}
    .ba-ttd-kolom{font-size:11pt;line-height:1.35}
    .ba-ttd-ruang{height:58px}
</style>

<div class="judul" style="margin-bottom:14px">
    BERITA ACARA UJIAN {{ strtoupper($p->jenis) }}<br>
    <span style="font-weight:normal;font-size:11pt;text-decoration:none">Periode {{ $p->periode }}</span>
</div>

<p style="margin:0 0 10px;text-align:justify;line-height:1.55">
    Pada hari ini <b>{{ $tglUjian->translatedFormat('l') }}</b> tanggal <b>{{ $tglUjian->translatedFormat('j F Y') }}</b>
    @if($p->waktuUjian()) pukul <b>{{ $p->waktuUjian() }} WIB</b>@endif
    @if($p->ruang) bertempat di <b>{{ $p->ruang }}</b>@endif,
    telah dilaksanakan Ujian <b>{{ $p->jenis }}</b> Fakultas {{ $p->prodi?->fakultas ?? config('sipsem.fakultas') }} {{ config('sipsem.universitas') }} terhadap mahasiswa:
</p>

<table class="data" style="width:100%;margin-bottom:10px">
    <tr><td style="width:170px">Nama Mahasiswa</td><td style="width:14px">:</td><td><b>{{ $p->nama }}</b></td></tr>
    <tr><td>NIM</td><td>:</td><td>{{ $p->nim }}</td></tr>
    <tr><td>Program Studi</td><td>:</td><td>{{ $p->prodi?->nama }}</td></tr>
    <tr><td>Judul Laporan</td><td>:</td><td><b>{{ $p->judul }}</b></td></tr>
    <tr><td>{{ $p->pembimbing2 ? 'Dosen Pembimbing 1' : 'Dosen Pembimbing' }}</td><td>:</td><td>{{ $p->pembimbing?->nama ?? '-' }}</td></tr>
    @if ($p->pembimbing2)
        <tr><td>Dosen Pembimbing 2</td><td>:</td><td>{{ $p->pembimbing2->nama }}</td></tr>
    @endif
</table>

<div class="ba-kotak">
    <b>Hasil Keputusan Dewan Penguji:</b>
    <div class="ba-opsi">
        @foreach (\App\Models\Pendaftaran::HASIL_STATUS as $st)
            @php $terpilih = $p->hasil_status === $st; @endphp
            <div>[ {{ $terpilih ? '✓' : ' ' }} ] {{ $st }}</div>
        @endforeach
    </div>
    <div style="margin-top:8px">
        <b>Nilai Akhir:</b>
        @foreach (\App\Models\Pendaftaran::HASIL_NILAI as $n)
            <span style="margin-right:12px">[ {{ $p->hasil_nilai === $n ? '✓' : ' ' }} ] <b>{{ $n }}</b></span>
        @endforeach
        <span style="margin-left:8px">Nilai Angka: <b>{{ $p->nilai_angka ? $p->nilai_angka : '________' }}</b></span>
    </div>
</div>

<div class="ba-ttd-grid">
    <div class="ba-ttd-kolom">
        Ketua Penguji,
        <div class="ba-ttd-ruang"></div>
        <b><u>{{ $p->namaKetuaPenguji() }}</u></b>
    </div>
    <div class="ba-ttd-kolom">
        {{ $butuhDuaPenguji ? 'Dosen Penguji 1,' : 'Dosen Penguji,' }}
        <div class="ba-ttd-ruang"></div>
        <b><u>{{ $p->penguji?->nama ?? '........................................' }}</u></b>
    </div>
    @if ($butuhDuaPenguji)
    <div class="ba-ttd-kolom">
        Dosen Penguji 2,
        <div class="ba-ttd-ruang"></div>
        <b><u>{{ $p->penguji2?->nama ?? '........................................' }}</u></b>
    </div>
    @endif
</div>

<div class="ba-halaman-2">
    @include('cetak.kop')
    <div class="judul" style="margin-bottom:12px">
        LEMBAR PENILAIAN UJIAN {{ strtoupper($p->jenis) }}
    </div>
    <table class="data" style="width:100%;margin-bottom:10px">
        <tr><td style="width:160px">Nama / NIM</td><td style="width:14px">:</td><td><b>{{ $p->nama }}</b> ({{ $p->nim }})</td></tr>
        <tr><td>Program Studi</td><td>:</td><td>{{ $p->prodi?->nama }} · Periode {{ $p->periode }}</td></tr>
        <tr><td>Judul</td><td>:</td><td>{{ $p->judul }}</td></tr>
        <tr><td>Tanggal / Ruang</td><td>:</td><td>{{ $tglUjian->translatedFormat('l, j F Y') }}@if($p->waktuUjian()) · {{ $p->waktuUjian() }} WIB@endif @if($p->ruang)· {{ $p->ruang }}@endif</td></tr>
    </table>

    <table class="garis">
        <thead>
            <tr>
                <th style="width:36px">No</th>
                <th>Aspek Penilaian</th>
                <th style="width:90px">Bobot (%)</th>
                <th style="width:110px">Nilai (0–100)</th>
                <th style="width:110px">Bobot × Nilai</th>
            </tr>
        </thead>
        <tbody>
            <tr><td class="c">1</td><td>Sistematika Penulisan &amp; Tata Bahasa</td><td class="c">20%</td><td></td><td></td></tr>
            <tr><td class="c">2</td><td>Penguasaan Materi &amp; Landasan Teori</td><td class="c">30%</td><td></td><td></td></tr>
            <tr><td class="c">3</td><td>Metodologi / Analisis &amp; Pembahasan</td><td class="c">30%</td><td></td><td></td></tr>
            <tr><td class="c">4</td><td>Sikap, Presentasi &amp; Kemampuan Menjawab</td><td class="c">20%</td><td></td><td></td></tr>
            <tr><td colspan="2" style="text-align:right"><b>Total Nilai Akhir</b></td><td class="c"><b>100%</b></td><td></td><td></td></tr>
        </tbody>
    </table>

    <div style="margin-top:12px;font-size:10.5pt">
        <b>Catatan / Saran Perbaikan:</b>
        <div style="border:1px solid #000;height:78px;margin-top:4px"></div>
    </div>

    <div class="ba-ttd-grid">
        <div class="ba-ttd-kolom">
            Ketua Penguji,
            <div class="ba-ttd-ruang"></div>
            <b><u>{{ $p->namaKetuaPenguji() }}</u></b>
        </div>
        <div class="ba-ttd-kolom">
            {{ $butuhDuaPenguji ? 'Dosen Penguji 1,' : 'Dosen Penguji,' }}
            <div class="ba-ttd-ruang"></div>
            <b><u>{{ $p->penguji?->nama ?? '........................................' }}</u></b>
        </div>
        @if ($butuhDuaPenguji)
        <div class="ba-ttd-kolom">
            Dosen Penguji 2,
            <div class="ba-ttd-ruang"></div>
            <b><u>{{ $p->penguji2?->nama ?? '........................................' }}</u></b>
        </div>
        @endif
    </div>
</div>
@endsection
