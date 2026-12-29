@extends('cetak.layout')
@section('title', 'Jadwal Ujian Seminar')
@section('isi')
<style>
    @page{size:A4 landscape;margin:12mm 15mm}
    .kertas{width:297mm;min-height:210mm;padding:12mm 15mm}
    .judul-jadwal{text-align:center;font-weight:bold;font-size:11pt;line-height:1.35;margin:14px 0 12px}
    .bagian-jadwal + .bagian-jadwal{margin-top:24px;page-break-before:always}
    .grup-jadwal{margin-top:14px;page-break-inside:avoid}
    .grup-header{display:flex;justify-content:space-between;font-weight:bold;font-size:10.5pt;margin-bottom:4px}
    table.garis-jadwal{width:100%;border-collapse:collapse}
    table.garis-jadwal th,table.garis-jadwal td{border:1px solid #000;padding:3px 6px;font-size:10pt;vertical-align:middle}
    table.garis-jadwal th{text-align:center;font-weight:bold}
    table.garis-jadwal.skripsi th,table.garis-jadwal.skripsi td{font-size:9.5pt;padding:2.5px 6px}
    table.garis-jadwal.skripsi td.label-penguji{width:104px;white-space:nowrap}
    table.garis-jadwal.skripsi td.nama-penguji{width:195px}
    .ttd-kaprodi{margin-top:24px;margin-left:auto;width:240px;font-size:10.5pt;line-height:1.35;page-break-inside:avoid}
</style>

@php
    $jenisFilter = $jenis ?? request('jenis', '');
    $isDrafFlag = ! empty($isDraf);
    $judulUntuk = function (?string $jenisNama, bool $isSkripsi) use ($isDrafFlag): string {
        $prefix = $isDrafFlag ? 'DRAF ' : '';
        if (! $isSkripsi) {
            return $prefix.'JADWAL UJIAN SEMINAR KULIAH KERJA LAPANGAN (KKL) / MAGANG';
        }
        $lower = mb_strtolower((string) $jenisNama);
        if (str_contains($lower, 'proposal')) {
            return $prefix.'JADWAL UJIAN SEMINAR PROPOSAL SKRIPSI';
        }

        return $prefix.'JADWAL UJIAN KOMPREHENSIF (HASIL) SKRIPSI';
    };

    $bagians = collect();
    if ($list->isEmpty()) {
        $isSkripsiEmpty = $jenisFilter !== '' && \App\Models\Pendaftaran::butuhDuaPenguji($jenisFilter);
        $bagians->push([
            'is_skripsi' => $isSkripsiEmpty,
            'judul' => $judulUntuk($jenisFilter, $isSkripsiEmpty),
            'sub_periode' => ($isSkripsiEmpty ? 'TAHUN AKADEMIK ' : 'PERIODE ').strtoupper($periode ?? config('sipsem.periode')),
            'items' => $list,
        ]);
    } else {
        $nonSkripsi = $list->filter(fn ($p) => ! \App\Models\Pendaftaran::butuhDuaPenguji($p->jenis))->values();
        if ($nonSkripsi->isNotEmpty()) {
            $bagians->push([
                'is_skripsi' => false,
                'judul' => $judulUntuk(null, false),
                'sub_periode' => 'PERIODE '.strtoupper($periode ?? config('sipsem.periode')),
                'items' => $nonSkripsi,
            ]);
        }

        $skripsiGroups = $list->filter(fn ($p) => \App\Models\Pendaftaran::butuhDuaPenguji($p->jenis))
            ->groupBy('jenis');
        foreach ($skripsiGroups as $jenisNama => $itemsJenis) {
            $bagians->push([
                'is_skripsi' => true,
                'judul' => $judulUntuk($jenisNama, true),
                'sub_periode' => 'TAHUN AKADEMIK '.strtoupper($periode ?? config('sipsem.periode')),
                'items' => $itemsJenis->values(),
            ]);
        }
    }
@endphp

@foreach ($bagians as $bagian)
<div class="bagian-jadwal">
    <div class="judul-jadwal">
        {{ $bagian['judul'] }}<br>
        @if($prodi)PROGRAM STUDI {{ strtoupper($prodi->nama) }} @endif{{ strtoupper($prodi?->fakultas ?? config('sipsem.fakultas')) }}<br>
        {{ strtoupper(config('sipsem.universitas')) }}<br>
        {{ $bagian['sub_periode'] }}
    </div>

    @php
        $groups = $bagian['items']->groupBy(fn ($p) => $p->tanggal_ujian->format('Y-m-d').'|'.mb_strtolower(trim($p->ruang)));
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
            @if ($bagian['is_skripsi'])
                <table class="garis-jadwal skripsi">
                    <thead>
                        <tr>
                            <th style="width:28px">NO</th>
                            <th style="width:88px">Waktu</th>
                            <th style="width:140px">Nama Mahasiswa</th>
                            <th style="width:92px">NIM</th>
                            <th>Judul</th>
                            <th colspan="2">Dewan Penguji</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($items->values() as $i => $p)
                            <tr>
                                <td class="c" rowspan="3">{{ $i + 1 }}</td>
                                <td class="c" rowspan="3" style="white-space:nowrap">{{ $p->waktuUjian() }}</td>
                                <td rowspan="3">{{ $p->nama }}</td>
                                <td class="c" rowspan="3">{{ $p->nim }}</td>
                                <td rowspan="3">{{ $p->judul }}</td>
                                <td class="label-penguji">Ketua Penguji</td>
                                <td class="nama-penguji">{{ $p->namaKetuaPenguji() }}</td>
                            </tr>
                            <tr>
                                <td class="label-penguji">Dosen Penguji 1</td>
                                <td class="nama-penguji">{{ $p->penguji?->nama ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td class="label-penguji">Dosen Penguji 2</td>
                                <td class="nama-penguji">{{ $p->penguji2?->nama ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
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
            @endif
        </div>
    @endforeach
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
    $tglTtdValue = ! empty($tanggalTtd) ? $tanggalTtd : request('tanggal_ttd');
    $tglTtd = $tglTtdValue ? \Illuminate\Support\Carbon::parse($tglTtdValue) : now();
@endphp

<div class="ttd-kaprodi">
    {{ config('sipsem.kota') }}, {{ $tglTtd->translatedFormat('j F Y') }}<br>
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
@endsection
