@extends('layouts.app')
@section('title', 'Dashboard Mahasiswa')
@section('content')
@php
    $terakhir = $riwayat->first();
    $jenisDipakai = $riwayat->where('periode', $periodeAktif)->pluck('jenis')->all();
    $daftarJenisSeminar = \App\Models\Pendaftaran::daftarJenis();
    $jenisDefault = collect($daftarJenisSeminar)->first(fn ($j) => ! in_array($j, $jenisDipakai, true)) ?? ($daftarJenisSeminar[0] ?? 'KKL');
    $v = $p ?? new \App\Models\Pendaftaran([
        'nama' => $terakhir?->nama ?? $user->name,
        'nim' => $terakhir?->nim ?? $user->nim,
        'no_hp' => $terakhir?->no_hp ?? $user->no_hp,
        'semester' => $terakhir?->semester,
        'prodi_id' => $user->prodi_id,
        'jenis' => $jenisDefault,
    ]);

    $riwayatAktif = $riwayat->filter(fn ($item) => empty($item->hasil_status))->values();
    $riwayatSelesai = $riwayat->filter(fn ($item) => ! empty($item->hasil_status))->values();
@endphp

<style>
    .mhs-hero {
        background: linear-gradient(135deg, #073b5c 0%, #0b5a8a 60%, #0e7490 100%);
        color: #fff;
        border-radius: var(--radius);
        padding: 20px 24px;
        margin-bottom: 16px;
        box-shadow: 0 8px 24px rgba(7, 59, 92, 0.16);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 18px;
        flex-wrap: wrap;
        position: relative;
        overflow: hidden;
    }
    .mhs-hero::after {
        content: "";
        position: absolute;
        right: -40px;
        top: -40px;
        width: 180px;
        height: 180px;
        border-radius: 999px;
        background: radial-gradient(circle, rgba(255, 255, 255, 0.14), transparent 70%);
        pointer-events: none;
    }
    .mhs-hero-info h1 {
        margin: 0;
        font-size: 20px;
        font-weight: 800;
        color: #fff;
        letter-spacing: -0.02em;
    }
    .mhs-hero-meta {
        margin-top: 4px;
        font-size: 13.5px;
        color: rgba(255, 255, 255, 0.88);
    }
    .mhs-hero-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        margin-top: 10px;
        padding: 4px 11px;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.16);
        border: 1px solid rgba(255, 255, 255, 0.24);
        font-size: 12px;
        font-weight: 600;
        color: #fff;
    }
    .mhs-stats {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        position: relative;
        z-index: 1;
    }
    .mhs-stat {
        background: rgba(255, 255, 255, 0.14);
        border: 1px solid rgba(255, 255, 255, 0.2);
        border-radius: 12px;
        padding: 10px 14px;
        min-width: 92px;
        text-align: center;
        backdrop-filter: blur(4px);
    }
    .mhs-stat b {
        display: block;
        font-size: 20px;
        line-height: 1.1;
        font-weight: 800;
        color: #fff;
    }
    .mhs-stat span {
        display: block;
        margin-top: 3px;
        font-size: 11.5px;
        color: rgba(255, 255, 255, 0.85);
        font-weight: 500;
    }
    .mhs-section-heading {
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: var(--abu);
        margin: 18px 0 8px 2px;
    }
    .mhs-accordion {
        background: #fff;
        border: 1px solid var(--garis);
        border-radius: var(--radius);
        margin-bottom: 12px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }
    .mhs-accordion summary {
        list-style: none;
        cursor: pointer;
        padding: 15px 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        transition: background 0.15s ease;
    }
    .mhs-accordion summary::-webkit-details-marker {
        display: none;
    }
    .mhs-accordion summary:hover {
        background: #f8fafc;
    }
    .mhs-accordion[open] summary {
        border-bottom: 1px solid var(--garis);
        background: #f8fafc;
    }
    .mhs-accordion-body {
        padding: 16px 20px 20px;
    }
    .mhs-chevron {
        font-size: 12.5px;
        font-weight: 600;
        color: var(--biru);
        white-space: nowrap;
    }
    .mhs-accordion[open] .mhs-chevron-label::after {
        content: " ▲";
    }
    .mhs-accordion:not([open]) .mhs-chevron-label::after {
        content: " ▼";
    }
    .mhs-form-step {
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: var(--biru);
        margin: 18px 0 8px;
        padding-bottom: 6px;
        border-bottom: 1px solid var(--garis);
    }
    .mhs-form-step:first-child {
        margin-top: 6px;
    }
    .mhs-readonly-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 10px 18px;
        margin-top: 4px;
    }
    .mhs-readonly-item {
        padding: 10px 12px;
        border-radius: 10px;
        background: #f8fafc;
        border: 1px solid var(--garis);
    }
    .mhs-readonly-item small {
        display: block;
        font-size: 11.5px;
        font-weight: 600;
        color: var(--abu);
        margin-bottom: 2px;
    }
    .mhs-readonly-item div {
        font-size: 14px;
        font-weight: 600;
        color: var(--teks);
    }
    .mhs-doc-item {
        padding: 11px 14px;
        border: 1px solid var(--garis);
        border-radius: 10px;
        margin-bottom: 8px;
        background: #fff;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
    }
</style>

{{-- Hero Sambutan Personal --}}
<div class="mhs-hero">
    <div class="mhs-hero-info">
        <h1>Halo, {{ $user->name }}</h1>
        <div class="mhs-hero-meta">
            NIM {{ $v->nim ?: '-' }} · {{ $user->prodi?->nama ?? '-' }}
        </div>
        <div class="mhs-hero-pill">
            <span>Periode Aktif: {{ $periodeAktif }}</span>
        </div>
    </div>
    <div class="mhs-stats">
        <div class="mhs-stat">
            <b>{{ $riwayat->count() }}</b>
            <span>Total Seminar</span>
        </div>
        <div class="mhs-stat">
            <b>{{ $riwayatAktif->count() }}</b>
            <span>Berjalan</span>
        </div>
        <div class="mhs-stat">
            <b>{{ $riwayatSelesai->count() }}</b>
            <span>Selesai</span>
        </div>
    </div>
</div>

@if (! empty($tanggalPenting))
<div class="card" style="border-left:4px solid var(--aksen)">
    <h2 style="margin-bottom:8px">Informasi &amp; Tanggal Penting</h2>
    <div class="table-wrap">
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
</div>
@endif

@if (isset($pedomans) && $pedomans->isNotEmpty())
<div class="card" style="border-left:4px solid var(--biru)">
    <h2 style="margin-bottom:8px">Pedoman &amp; Panduan Seminar</h2>
    <div class="table-wrap">
    <table>
        <tr><th>Judul &amp; Keterangan</th><th>File</th><th style="width:110px"></th></tr>
        @foreach ($pedomans as $pd)
            <tr>
                <td style="white-space:normal">
                    <b>{{ $pd->judul }}</b>
                    @if ($pd->keterangan)<div class="muted" style="margin-top:2px">{{ $pd->keterangan }}</div>@endif
                </td>
                <td class="muted">{{ $pd->nama_file }}</td>
                <td><a class="btn sek kecil" href="{{ route('pedoman.unduh', $pd) }}">Download</a></td>
            </tr>
        @endforeach
    </table>
    </div>
</div>
@endif

{{-- Pendaftaran Sedang Berjalan (Terbuka Penuh) --}}
@if ($riwayatAktif->isNotEmpty())
    <div class="mhs-section-heading">Pendaftaran Sedang Berjalan</div>
    @foreach ($riwayatAktif as $item)
    @php
        $jadwalFinal = $item->status === 'terjadwal' && $item->dokumen_jadwal !== null;
        $statusTampil = ($item->status === 'terjadwal' && ! $jadwalFinal) ? 'terverifikasi' : $item->status;
        $tahap = ['menunggu' => 1, 'dikembalikan' => 1, 'terverifikasi' => 2, 'terjadwal' => 3][$statusTampil ?? ''] ?? 0;
        $borderColor = match ($statusTampil) {
            'dikembalikan' => 'var(--merah)',
            'terjadwal' => 'var(--hijau)',
            default => 'var(--biru)',
        };
    @endphp
    <div class="card" style="border-left:4px solid {{ $borderColor }}">
        <div class="baris antara">
            <div>
                <h2 style="margin:0">{{ $item->jenis }}</h2>
                <div class="muted" style="margin-top:2px">{{ $item->judul }} · Periode {{ $item->periode }}</div>
            </div>
            @include('partials.status', ['p' => $item, 'statusOverride' => $statusTampil])
        </div>
        <div class="langkah">
            <span @class(['ok' => $tahap >= 1])>1. Formulir dikirim</span>
            <span @class(['ok' => $tahap >= 2])>2. Berkas diverifikasi admin</span>
            <span @class(['ok' => $tahap >= 3])>3. Jadwal ditetapkan Kaprodi</span>
        </div>
        @if ($statusTampil === 'menunggu')
            <div class="alert info" style="margin-bottom:0">Pendaftaran sedang menunggu verifikasi admin. Pastikan semua berkas sudah diunggah (atau dibawa ke admin bila perlu).</div>
        @elseif ($statusTampil === 'dikembalikan')
            <div class="alert err" style="margin-bottom:0"><b>Catatan admin:</b> {{ $item->catatan }}<br>Lengkapi berkas, perbaiki formulir bila perlu, lalu kirim ulang di bawah.</div>
        @elseif ($statusTampil === 'terverifikasi')
            <div class="alert info" style="margin-bottom:0">Berkas sudah lengkap. Tunggu Ketua Program Studi menetapkan jadwal ujian final. Anda juga akan diberi tahu lewat email.</div>
        @elseif ($jadwalFinal)
            <div class="table-wrap">
            <table>
                <tr>
                    <th>Hari/Tanggal</th>
                    <th>Waktu</th>
                    <th>Ruang</th>
                    <th>Ketua Penguji</th>
                    @if ($item->penguji2 || \App\Models\Pendaftaran::butuhDuaPenguji($item->jenis))
                        <th>Dosen Penguji 1</th>
                        <th>Dosen Penguji 2</th>
                    @else
                        <th>Dosen Penguji</th>
                    @endif
                </tr>
                <tr>
                    <td>{{ $item->tanggal_ujian->translatedFormat('l, j F Y') }}</td>
                    <td>{{ $item->waktuUjian() }} WIB</td>
                    <td>{{ $item->ruang }}</td>
                    <td>{{ $item->namaKetuaPenguji() }}</td>
                    @if ($item->penguji2 || \App\Models\Pendaftaran::butuhDuaPenguji($item->jenis))
                        <td>{{ $item->penguji?->nama ?? '-' }}</td>
                        <td>{{ $item->penguji2?->nama ?? '-' }}</td>
                    @else
                        <td>{{ $item->penguji?->nama }}</td>
                    @endif
                </tr>
            </table>
            </div>
            @php
                $jmlPascaPetugas = $item->dokumenPascaSeminars->where('kategori', 'dari_petugas')->count();
                $jmlPascaMhs = $item->dokumenPascaSeminars->where('kategori', 'kelengkapan_mahasiswa')->count();
            @endphp
            <div class="baris antara" style="margin-top:12px;padding:10px 14px;border:1px solid var(--garis);border-radius:10px;background:#f8fafc">
                <div>
                    <b>Dokumen Pasca-Seminar &amp; Kelengkapan</b>
                    <div class="muted" style="font-size:13px">
                        Dari Kaprodi/Pembimbing: <b>{{ $jmlPascaPetugas }}</b> file · Kelengkapan Anda: <b>{{ $jmlPascaMhs }}</b> file
                    </div>
                </div>
                <a class="btn kecil" href="{{ route('pasca_seminar.index', $item) }}">Buka / Upload Kelengkapan</a>
            </div>
        @endif
    </div>
    @endforeach
@endif

{{-- Riwayat Seminar Selesai (Ringkas & Collapsible) --}}
@if ($riwayatSelesai->isNotEmpty())
    <div class="mhs-section-heading">Riwayat Seminar Selesai ({{ $riwayatSelesai->count() }})</div>
    @foreach ($riwayatSelesai as $item)
    @php
        $jadwalFinal = $item->status === 'terjadwal' && $item->dokumen_jadwal !== null;
        $bukaDefault = $riwayatAktif->isEmpty() && $loop->first;
        $jmlPascaPetugas = $item->dokumenPascaSeminars->where('kategori', 'dari_petugas')->count();
        $jmlPascaMhs = $item->dokumenPascaSeminars->where('kategori', 'kelengkapan_mahasiswa')->count();
    @endphp
    <details class="mhs-accordion" @if($bukaDefault) open @endif>
        <summary>
            <div style="min-width:0;flex:1">
                <div class="baris" style="gap:8px;flex-wrap:wrap">
                    <b style="font-size:15.5px">{{ $item->jenis }}</b>
                    <span class="badge b-hijau">Nilai {{ $item->hasil_nilai }}@if($item->nilai_angka) ({{ $item->nilai_angka }})@endif</span>
                    <span class="muted" style="font-size:12.5px">· Periode {{ $item->periode }}</span>
                </div>
                <div class="muted" style="font-size:13px;margin-top:3px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:580px">
                    {{ $item->hasil_status }} · {{ $item->judul }}
                </div>
            </div>
            <div class="baris" style="gap:10px">
                @include('partials.status', ['p' => $item, 'statusOverride' => 'terjadwal'])
                <span class="mhs-chevron mhs-chevron-label">Detail</span>
            </div>
        </summary>
        <div class="mhs-accordion-body">
            <div class="langkah" style="margin-top:0">
                <span class="ok">1. Formulir dikirim</span>
                <span class="ok">2. Berkas diverifikasi admin</span>
                <span class="ok">3. Jadwal ditetapkan Kaprodi</span>
            </div>
            @if ($jadwalFinal)
                <div class="table-wrap">
                <table>
                    <tr>
                        <th>Hari/Tanggal</th>
                        <th>Waktu</th>
                        <th>Ruang</th>
                        <th>Ketua Penguji</th>
                        @if ($item->penguji2 || \App\Models\Pendaftaran::butuhDuaPenguji($item->jenis))
                            <th>Dosen Penguji 1</th>
                            <th>Dosen Penguji 2</th>
                        @else
                            <th>Dosen Penguji</th>
                        @endif
                    </tr>
                    <tr>
                        <td>{{ $item->tanggal_ujian->translatedFormat('l, j F Y') }}</td>
                        <td>{{ $item->waktuUjian() }} WIB</td>
                        <td>{{ $item->ruang }}</td>
                        <td>{{ $item->namaKetuaPenguji() }}</td>
                        @if ($item->penguji2 || \App\Models\Pendaftaran::butuhDuaPenguji($item->jenis))
                            <td>{{ $item->penguji?->nama ?? '-' }}</td>
                            <td>{{ $item->penguji2?->nama ?? '-' }}</td>
                        @else
                            <td>{{ $item->penguji?->nama }}</td>
                        @endif
                    </tr>
                </table>
                </div>
            @endif
            <div class="alert ok" style="margin-top:12px;margin-bottom:0">
                <b>Hasil Ujian Seminar ({{ $item->tanggal_berita_acara?->translatedFormat('j F Y') }}):</b>
                {{ $item->hasil_status }} · <b>Nilai: {{ $item->hasil_nilai }}</b>@if($item->nilai_angka) ({{ $item->nilai_angka }})@endif
                @php $scans = $item->daftarScanBeritaAcara(); @endphp
                @if (! empty($scans))
                    <div class="baris" style="margin-top:6px;gap:6px">
                        @foreach ($scans as $idx => $scan)
                            <a class="btn sek kecil" target="_blank" href="{{ route('berita_acara.scan', [$item, $idx]) }}">{{ $scan['keterangan'] }}</a>
                        @endforeach
                    </div>
                @endif
            </div>
            <div class="baris antara" style="margin-top:12px;padding:10px 14px;border:1px solid var(--garis);border-radius:10px;background:#f8fafc">
                <div>
                    <b>Dokumen Pasca-Seminar &amp; Kelengkapan</b>
                    <div class="muted" style="font-size:13px">
                        Dari Kaprodi/Pembimbing: <b>{{ $jmlPascaPetugas }}</b> file · Kelengkapan Anda: <b>{{ $jmlPascaMhs }}</b> file
                    </div>
                </div>
                <a class="btn kecil" href="{{ route('pasca_seminar.index', $item) }}">Buka / Upload Kelengkapan</a>
            </div>
        </div>
    </details>
    @endforeach
@endif

{{-- Formulir Pendaftaran Seminar --}}
@if ($kunci && $p)
    <div class="mhs-section-heading">Detail Formulir Terkirim</div>
    <details class="mhs-accordion">
        <summary>
            <div>
                <div class="baris" style="gap:8px;flex-wrap:wrap">
                    <b style="font-size:15.5px">Formulir Pendaftaran · {{ $p->jenis }}</b>
                    <span class="badge b-biru">Periode {{ $p->periode }}</span>
                </div>
                <div class="muted" style="font-size:13px;margin-top:3px">
                    Formulir sudah diverifikasi admin dan terkunci sementara menunggu jadwal dari Kaprodi.
                </div>
            </div>
            <span class="mhs-chevron mhs-chevron-label">Lihat formulir</span>
        </summary>
        <div class="mhs-accordion-body">
            <div class="mhs-readonly-grid">
                <div class="mhs-readonly-item"><small>Nama</small><div>{{ $p->nama }}</div></div>
                <div class="mhs-readonly-item"><small>NIM</small><div>{{ $p->nim }}</div></div>
                <div class="mhs-readonly-item"><small>Program Studi</small><div>{{ $p->prodi?->nama ?? '-' }}</div></div>
                <div class="mhs-readonly-item"><small>Semester</small><div>Semester {{ $p->semester }}</div></div>
                <div class="mhs-readonly-item"><small>Jenis Seminar</small><div>{{ $p->jenis }}</div></div>
                <div class="mhs-readonly-item"><small>No. HP / WhatsApp</small><div>{{ $p->no_hp }}</div></div>
                <div class="mhs-readonly-item">
                    <small>{{ $p->pembimbing2 ? 'Dosen Pembimbing 1' : 'Dosen Pembimbing' }}</small>
                    <div>{{ $p->pembimbing?->nama ?? '-' }}</div>
                </div>
                @if ($p->pembimbing2)
                <div class="mhs-readonly-item">
                    <small>Dosen Pembimbing 2</small>
                    <div>{{ $p->pembimbing2->nama }}</div>
                </div>
                @endif
            </div>
            <div class="mhs-readonly-item" style="margin-top:10px">
                <small>Judul Laporan</small>
                <div style="font-weight:500">{{ $p->judul }}</div>
            </div>

            @php $daftarBerkasKunci = \App\Models\Pendaftaran::berkasUnggahUntuk($p->jenis); @endphp
            <div class="mhs-form-step">Dokumen Persyaratan</div>
            @foreach ($daftarBerkasKunci as $i => $labelBerkas)
                <div class="mhs-doc-item">
                    <div><b>{{ $i + 1 }}.</b> {{ $labelBerkas }}</div>
                    @if (! empty($p->berkas[$i]))
                        <div class="baris" style="gap:6px">
                            <span class="badge b-hijau">Terunggah</span>
                            <a class="btn sek kecil" target="_blank" href="{{ route('berkas.lihat', [$p, $i]) }}">Lihat file</a>
                        </div>
                    @else
                        <span class="badge b-abu">Diverifikasi admin</span>
                    @endif
                </div>
            @endforeach
        </div>
    </details>
@else
    <div class="mhs-section-heading">Formulir Pendaftaran</div>
    <div class="card">
        <div class="baris antara">
            <div>
                <h2 style="margin:0">
                    @if ($p && $p->bisaDiubahMahasiswa())
                        Perbaiki Formulir Pendaftaran · {{ $p->jenis }}
                    @elseif ($riwayat->isNotEmpty())
                        Daftar Seminar Baru
                    @else
                        Formulir Pendaftaran Seminar
                    @endif
                </h2>
                @if ($riwayat->isNotEmpty() && ! $p)
                    <p class="muted" style="margin:4px 0 0;font-size:13.5px">Pendaftaran sebelumnya sudah terjadwal. Anda dapat mendaftar untuk tahap seminar berikutnya.</p>
                @endif
            </div>
            <span class="badge b-biru">Periode {{ $p->periode ?? $periodeAktif }}</span>
        </div>

        <form method="POST" action="{{ route('mahasiswa.simpan') }}" enctype="multipart/form-data">
            @csrf
            <div class="mhs-form-step">1. Data Mahasiswa &amp; Jenis Seminar</div>
            <div class="grid2">
                <div><label>Nama</label><input name="nama" value="{{ old('nama', $v->nama) }}" required></div>
                <div><label>NIM</label><input name="nim" value="{{ old('nim', $v->nim) }}" required></div>
                <div><label>Program studi</label>
                    <input value="{{ $user->prodi?->nama ?? $v->prodi?->nama ?? '-' }}" disabled>
                    <input type="hidden" name="prodi_id" value="{{ $user->prodi_id ?? $v->prodi_id }}"></div>
                <div><label>Semester</label><input name="semester" type="number" min="1" max="14" value="{{ old('semester', $v->semester) }}" required></div>
                <div><label>Jenis</label>
                    <select name="jenis" id="jenis-seminar" onchange="toggleJenisSeminar()">
                        @foreach (\App\Models\Pendaftaran::konfigJenis() as $j => $cfg)
                            <option value="{{ $j }}" data-dua-pembimbing="{{ $cfg['dua_pembimbing'] ? '1' : '0' }}" @selected(old('jenis', $v->jenis) === $j)>{{ $j }}</option>
                        @endforeach
                    </select></div>
                <div><label>No. HP / WhatsApp</label><input name="no_hp" value="{{ old('no_hp', $v->no_hp) }}" required></div>
            </div>

            <div class="mhs-form-step">2. Dosen Pembimbing &amp; Judul Laporan</div>
            <label id="label-pembimbing-1">Dosen pembimbing</label>
            <select name="dosen_pembimbing_id" id="dosen_pembimbing_id" onchange="sinkronPembimbing2()" required>
                <option value="">-- pilih --</option>
                @foreach ($dosens->groupBy(fn ($d) => $d->prodi?->nama ?? 'Lainnya') as $prodiNama => $items)
                    <optgroup label="{{ $prodiNama }}">
                        @foreach ($items as $d)
                            <option value="{{ $d->id }}" @selected(old('dosen_pembimbing_id', $v->dosen_pembimbing_id) == $d->id)>{{ $d->nama }}@if($d->prodi) — {{ $d->prodi->nama }}@endif</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>

            <div id="wrap-pembimbing-2" style="display:none">
                <label>Dosen pembimbing 2</label>
                <select name="dosen_pembimbing_2_id" id="dosen_pembimbing_2_id">
                    <option value="">-- pilih --</option>
                    @foreach ($dosens->groupBy(fn ($d) => $d->prodi?->nama ?? 'Lainnya') as $prodiNama => $items)
                        <optgroup label="{{ $prodiNama }}">
                            @foreach ($items as $d)
                                <option value="{{ $d->id }}" @selected(old('dosen_pembimbing_2_id', $v->dosen_pembimbing_2_id) == $d->id)>{{ $d->nama }}@if($d->prodi) — {{ $d->prodi->nama }}@endif</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
            </div>
            <label>Judul laporan</label>
            <textarea name="judul" required>{{ old('judul', $v->judul) }}</textarea>

            @php
                $petaBerkasUnggah = collect(\App\Models\Pendaftaran::daftarJenis())
                    ->mapWithKeys(fn ($j) => [$j => \App\Models\Pendaftaran::berkasUnggahUntuk($j)]);
                $maksBerkas = max(1, $petaBerkasUnggah->map(fn ($arr) => count($arr))->max() ?? 3);
            @endphp
            <div class="mhs-form-step">3. Unggah Dokumen Persyaratan (PDF, JPG, atau PNG · maks. 5 MB per file)</div>
            <div class="ceklist" style="margin-top:8px">
                @for ($i = 0; $i < $maksBerkas; $i++)
                    <div id="berkas-slot-{{ $i }}" style="padding:11px 14px;border:1px solid var(--garis);border-radius:10px;margin-bottom:8px;background:#f8fafc">
                        <div class="baris antara" style="margin-bottom:6px">
                            <div><b>{{ $i + 1 }}.</b> <span id="berkas-label-{{ $i }}">Dokumen {{ $i + 1 }}</span></div>
                            @if ($p && !empty($p->berkas[$i]))
                                <a class="btn sek kecil" target="_blank" href="{{ route('berkas.lihat', [$p, $i]) }}">Lihat file terunggah</a>
                            @endif
                        </div>
                        <input type="file" id="berkas-input-{{ $i }}" name="berkas[{{ $i }}]" accept=".pdf,.jpg,.jpeg,.png" style="margin-bottom:0;background:#fff">
                    </div>
                @endfor
            </div>
            <div style="margin-top:16px">
                <button>{{ $p ? 'Simpan & kirim ulang' : ($riwayat->isNotEmpty() ? 'Kirim pendaftaran baru' : 'Kirim pendaftaran') }}</button>
            </div>
        </form>
    </div>
    <script>
        const petaBerkasUnggah = @json($petaBerkasUnggah);
        const maksBerkas = {{ $maksBerkas }};

        function toggleJenisSeminar() {
            const sel = document.getElementById('jenis-seminar');
            const opt = sel?.options[sel.selectedIndex];
            const jenis = sel?.value || 'KKL';
            const isSkripsi = opt ? opt.dataset.duaPembimbing === '1' : (jenis === 'Proposal Skripsi' || jenis === 'Skripsi');
            const wrap = document.getElementById('wrap-pembimbing-2');
            const sel2 = document.getElementById('dosen_pembimbing_2_id');
            const lbl1 = document.getElementById('label-pembimbing-1');
            if (wrap) wrap.style.display = isSkripsi ? 'block' : 'none';
            if (sel2) sel2.required = isSkripsi;
            if (lbl1) lbl1.textContent = isSkripsi ? 'Dosen pembimbing 1' : 'Dosen pembimbing';

            const daftar = petaBerkasUnggah[jenis] || Object.values(petaBerkasUnggah)[0] || [];
            for (let i = 0; i < maksBerkas; i++) {
                const slot = document.getElementById('berkas-slot-' + i);
                const lbl = document.getElementById('berkas-label-' + i);
                const inp = document.getElementById('berkas-input-' + i);
                if (!slot) continue;
                if (i < daftar.length) {
                    slot.style.display = 'block';
                    if (lbl) lbl.textContent = daftar[i];
                    if (inp) inp.disabled = false;
                } else {
                    slot.style.display = 'none';
                    if (inp) {
                        inp.value = '';
                        inp.disabled = true;
                    }
                }
            }
        }

        const selPembimbing1 = document.getElementById('dosen_pembimbing_id');
        const selPembimbing2 = document.getElementById('dosen_pembimbing_2_id');
        const templatePembimbing2 = selPembimbing2
            ? Array.from(selPembimbing2.children).map((node) => {
                const clone = node.cloneNode(true);
                if (clone.tagName === 'OPTION') {
                    clone.removeAttribute('selected');
                } else {
                    clone.querySelectorAll('option').forEach((opt) => opt.removeAttribute('selected'));
                }
                return clone;
            })
            : [];

        function sinkronPembimbing2() {
            if (!selPembimbing1 || !selPembimbing2) return;
            const p1 = selPembimbing1.value;
            const p2Sebelumnya = selPembimbing2.value;
            const targetP2 = (p1 !== '' && p2Sebelumnya === p1) ? '' : p2Sebelumnya;

            selPembimbing2.innerHTML = '';
            for (const node of templatePembimbing2) {
                if (node.tagName === 'OPTGROUP') {
                    const group = node.cloneNode(false);
                    for (const opt of node.children) {
                        if (p1 !== '' && opt.value === p1) continue;
                        group.appendChild(opt.cloneNode(true));
                    }
                    if (group.children.length > 0) {
                        selPembimbing2.appendChild(group);
                    }
                } else if (node.tagName === 'OPTION') {
                    if (p1 !== '' && node.value === p1) continue;
                    selPembimbing2.appendChild(node.cloneNode(true));
                }
            }
            selPembimbing2.value = targetP2;
        }

        toggleJenisSeminar();
        sinkronPembimbing2();
    </script>
@endif
@endsection
