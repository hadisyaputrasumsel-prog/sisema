@extends('cetak.layout')
@section('title', (\App\Models\SuratPengantar::daftarJenis()[$s->jenis] ?? $s->jenis).' - '.$s->nim.' - '.$s->nama)
@section('isi')
@php
    $tglSurat = $s->tanggal_surat ?? now();
    $fakultas = $s->prodi?->fakultas ?? config('sipsem.fakultas');
    $periodeAktif = $s->periode ?: \App\Models\Setting::periodeAktif();
    $ttdDekanDataUri = null;
    $ttdDekanPath = \App\Models\Setting::getValue('dekan_ttd_'.md5((string) $fakultas));
    if ($ttdDekanPath && \Illuminate\Support\Facades\Storage::disk('local')->exists($ttdDekanPath)) {
        $ttdDekanMime = \Illuminate\Support\Facades\Storage::disk('local')->mimeType($ttdDekanPath) ?: 'image/png';
        $ttdDekanDataUri = 'data:'.$ttdDekanMime.';base64,'.base64_encode(\Illuminate\Support\Facades\Storage::disk('local')->get($ttdDekanPath));
    }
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

@if ($s->jenis === 'Penelitian')
    <div style="text-align:right;margin-top:14px;font-size:11.5pt">
        {{ config('sipsem.kota') }}, {{ $tglSurat->translatedFormat('j F Y') }}
    </div>

    <table class="meta-surat" style="margin-top:8px">
        <tr><td style="width:85px">Nomor</td><td style="width:12px">:</td><td>{{ $s->nomor_surat ?: '..... / ..... / ..... / '.date('Y') }}</td></tr>
        <tr><td>Lampiran</td><td>:</td><td>{{ $s->lampiran ?: '-' }}</td></tr>
        <tr><td>Perihal</td><td>:</td><td>Permohonan Izin Penelitian</td></tr>
    </table>

    <div class="tujuan-surat" style="margin-left:0">
        Kepada Yth,<br>
        <b>{{ $s->kepada }}</b><br>
        <b>{{ $s->instansi }}</b><br>
        Di<br>
        <span style="display:inline-block;margin-left:36px">{{ $s->alamat_instansi ?: 'Tempat' }}</span>
    </div>

    <div class="isi-surat" style="margin-left:0">
        <p>Dengan Hormat,</p>
        <p>Bersama ini kami mengajukan permohonan kepada bapak/ibu untuk dapat memberikan izin kepada mahasiswa/i kami dengan identitas sebagai berikut :</p>

        <table class="data" style="margin:12px 0 12px 36px;font-size:11.5pt">
            <tr><td style="width:140px;padding:4px">Nama</td><td style="padding:4px">: {{ $s->nama }}</td></tr>
            <tr><td style="padding:4px">NIM</td><td style="padding:4px">: {{ $s->nim }}</td></tr>
            <tr><td style="padding:4px">Fakultas / Prodi</td><td style="padding:4px">: {{ $fakultas }} / {{ $s->prodi?->nama }}</td></tr>
            <tr><td style="padding:4px;vertical-align:top">Judul</td><td style="padding:4px">: &ldquo; {{ $s->judul }} &rdquo;</td></tr>
        </table>

        <p>
            Untuk melaksanakan pengambilan data penelitian skripsi pada <b>{{ $s->instansi }}</b>. Pelaksanaan penelitian skripsi mahasiswa/i Universitas Sumatera Selatan disesuaikan dengan jadwal Instansi/Perusahaan.
        </p>

        <p>Demikian surat ini disampaikan, atas perhatian dan bantuan bapak/ibu diucapkan terima kasih.</p>
    </div>

    <div class="ttd-dekan">
        Mengetahui<br>
        Dekan,<br>
        @if ($ttdDekanDataUri)
            <img src="{{ $ttdDekanDataUri }}" alt="Tanda Tangan Dekan" style="display:block;max-height:70px;max-width:190px;object-fit:contain;margin:6px 0">
        @else
            <br><br><br><br>
        @endif
        <u>{{ $s->nama_dekan ?: '........................................' }}</u>
        @if ($s->nidn_dekan)
            <br>NIDN. {{ $s->nidn_dekan }}
        @endif
    </div>
@else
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
            <td colspan="2">{{ $s->lampiran ?: '-' }}</td>
        </tr>
        <tr>
            <td>Perihal</td>
            <td>:</td>
            <td colspan="2">{{ $s->jenis === 'Magang / KKL' ? 'Permohonan Kuliah Kerja Lapangan (KKL) / Magang' : (\App\Models\SuratPengantar::daftarJenis()[$s->jenis] ?? $s->jenis) }}</td>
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

        @if ($s->jenis === 'Magang / KKL')
            <p>Untuk mengadakan Kuliah Kerja Lapangan (KKL)/Magang pada Perusahaan/Instansi yang Bapak/Ibu pimpin.</p>
        @else
            <p>Untuk melaksanakan kegiatan <b>{{ \App\Models\SuratPengantar::daftarJenis()[$s->jenis] ?? $s->jenis }}</b>@if($s->judul) dengan topik/judul <b>&ldquo;{{ $s->judul }}&rdquo;</b>@endif pada Perusahaan/Instansi yang Bapak/Ibu pimpin.</p>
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
        <b>Dekan {{ $fakultas }}</b><br>
        @if ($ttdDekanDataUri)
            <img src="{{ $ttdDekanDataUri }}" alt="Tanda Tangan Dekan" style="display:block;max-height:70px;max-width:190px;object-fit:contain;margin:6px 0">
        @else
            <br><br><br><br>
        @endif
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
@endif
@endsection
