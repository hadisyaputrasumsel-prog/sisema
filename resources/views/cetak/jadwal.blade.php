@extends('cetak.layout')
@section('title', 'Jadwal Ujian Seminar KKL/Magang')
@section('aksi_ekstra')
    <label style="font-size:13px;margin-right:10px">
        Tanggal TTD:
        <input type="date" id="input-tgl-ttd" value="{{ request('tanggal_ttd', now()->format('Y-m-d')) }}" onchange="ubahTanggalTtd(this.value)" style="padding:5px 8px;font-size:13px;border:1px solid #cbd5e1;border-radius:6px">
    </label>
@endsection
@section('isi')
<style>
    @page{size:A4 landscape;margin:12mm 15mm}
    .kertas{width:297mm;min-height:210mm;padding:12mm 15mm}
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

@php
    $penandatangan = $kaprodi ?? auth()->user();
    $ttdDataUri = null;
    $ttdPath = $penandatangan?->ttd_path;
    if ($ttdPath && \Illuminate\Support\Facades\Storage::disk('local')->exists($ttdPath)) {
        $ttdMime = \Illuminate\Support\Facades\Storage::disk('local')->mimeType($ttdPath) ?: 'image/png';
        $ttdDataUri = 'data:'.$ttdMime.';base64,'.base64_encode(\Illuminate\Support\Facades\Storage::disk('local')->get($ttdPath));
    }
@endphp

@php
    $tglTtd = request('tanggal_ttd') ? \Illuminate\Support\Carbon::parse(request('tanggal_ttd')) : now();
@endphp

<div class="ttd-kaprodi">
    {{ config('sipsem.kota') }}, <span id="teks-tgl-ttd">{{ $tglTtd->translatedFormat('j F Y') }}</span><br>
    <b>Ketua Program Studi</b><br>
    @if ($ttdDataUri)
        <img src="{{ $ttdDataUri }}" alt="Tanda Tangan Kaprodi" style="display:block;max-height:70px;max-width:180px;object-fit:contain;margin:6px 0">
    @else
        <br><br><br>
    @endif
    <b>{{ $penandatangan?->name }}</b>
    @if ($penandatangan?->nidn)
        <br><b>NUPTK. {{ $penandatangan->nidn }}</b>
    @endif
</div>
<script>
    function ubahTanggalTtd(val) {
        if (!val) return;
        const bagian = val.split('-');
        if (bagian.length !== 3) return;
        const bulan = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
        const tgl = parseInt(bagian[2], 10);
        const bln = bulan[parseInt(bagian[1], 10) - 1] || '';
        const thn = bagian[0];
        const el = document.getElementById('teks-tgl-ttd');
        if (el && bln) el.textContent = tgl + ' ' + bln + ' ' + thn;
    }
</script>
@endsection
