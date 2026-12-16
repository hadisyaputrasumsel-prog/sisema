@extends('layouts.app')
@section('title', 'Jadwal ujian')
@section('content')
@if (! empty($tanggalPenting))
<div class="card" style="border-left:4px solid var(--aksen)">
    <h2 style="margin-bottom:8px">Informasi &amp; Tanggal Penting</h2>
    <table>
        <tr><th style="width:190px">Tanggal</th><th>Kegiatan / Informasi</th><th>Keterangan</th></tr>
        @foreach ($tanggalPenting as $tp)
            <tr>
                <td><b>{{ $tp['tanggal'] }}</b></td>
                <td>{{ $tp['judul'] }}</td>
                <td class="muted">{{ $tp['keterangan'] ?: '-' }}</td>
            </tr>
        @endforeach
    </table>
</div>
@endif
<div class="card">
    <div class="baris antara">
        <h1 style="margin:0">Penjadwalan ujian seminar @if(auth()->user()->prodi)<span class="muted">· {{ auth()->user()->prodi->nama }}</span>@endif</h1>
        <div class="baris">
            <form method="GET" class="baris">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <select name="periode" onchange="this.form.submit()" style="width:auto">
                    <option value="">Semua periode</option>
                    @foreach ($periodes as $pr)<option value="{{ $pr }}" @selected($periode === $pr)>{{ $pr }}</option>@endforeach
                </select>
            </form>
            @if ($nJadwal)<a class="btn sek kecil" target="_blank" href="{{ route('kaprodi.cetak.jadwal', ['periode' => $periode]) }}">Cetak rekap jadwal</a>@endif
        </div>
    </div>
    <div class="tabs" style="margin-top:14px">
        <a href="{{ route('kaprodi.index', ['periode' => $periode]) }}" @class(['aktif' => $tab !== 'terjadwal'])>Perlu dijadwalkan ({{ $nPerlu }})</a>
        <a href="{{ route('kaprodi.index', ['tab' => 'terjadwal', 'periode' => $periode]) }}" @class(['aktif' => $tab === 'terjadwal'])>Sudah terjadwal ({{ $nJadwal }})</a>
    </div>
    @if ($list->isEmpty())
        <p class="muted">Belum ada data.</p>
    @elseif ($tab === 'terjadwal')
        <table>
            <tr><th>Hari/Tanggal</th><th>Waktu</th><th>Ruang</th><th>Mahasiswa</th><th>Ketua Penguji</th><th>Penguji</th><th></th></tr>
            @foreach ($list as $p)
            <tr><td>{{ $p->tanggal_ujian->translatedFormat('l, j M Y') }}</td><td style="white-space:nowrap">{{ $p->waktuUjian() }}</td><td>{{ $p->ruang }}</td>
                <td>{{ $p->nama }}<br><span class="muted">{{ $p->nim }} · {{ $p->jenis }}</span></td><td>{{ $p->namaKetuaPenguji() }}</td><td>{{ $p->penguji?->nama }}</td>
                <td style="white-space:nowrap"><a class="btn sek kecil" href="{{ route('kaprodi.jadwal', $p) }}">Ubah</a></td></tr>
            @endforeach
        </table>
    @else
        <table>
            <tr><th>NIM</th><th>Nama</th><th>Jenis</th><th>Judul</th><th>Pembimbing</th><th>Diverifikasi</th><th></th></tr>
            @foreach ($list as $p)
            <tr><td>{{ $p->nim }}</td><td>{{ $p->nama }}<br><span class="muted">{{ $p->prodi->nama }}</span></td><td>{{ $p->jenis }}<br><span class="muted">{{ $p->periode }}</span></td><td style="max-width:260px">{{ $p->judul }}</td>
                <td>{{ $p->pembimbing->nama }}</td><td>{{ $p->diverifikasi_pada?->translatedFormat('j M Y') }}</td>
                <td><a class="btn kecil" href="{{ route('kaprodi.jadwal', $p) }}">Atur jadwal</a></td></tr>
            @endforeach
        </table>
    @endif
</div>
@endsection
