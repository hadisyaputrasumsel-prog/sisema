@extends('layouts.app')
@section('title', 'Dashboard Pembimbing')
@section('content')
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

<div class="card">
    <div class="baris antara">
        <div>
            <h1 style="margin:0">Dashboard Pembimbing &amp; Penguji</h1>
            <div class="muted">
                {{ $dosen?->nama ?? $user->name }}
                @if ($dosen?->prodi) · {{ $dosen->prodi->nama }} @endif
            </div>
        </div>
        <form method="GET" class="baris">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <select name="periode" onchange="this.form.submit()" style="width:auto">
                <option value="">Semua periode</option>
                @foreach ($periodes as $pr)<option value="{{ $pr }}" @selected($periode === $pr)>{{ $pr }}</option>@endforeach
            </select>
        </form>
    </div>

    @if (! $dosenId)
        <div class="alert err" style="margin-top:14px">Akun ini belum dihubungkan ke data dosen. Hubungi Admin untuk menghubungkan akun ke data dosen pada menu Akun.</div>
    @else
        <div class="tabs" style="margin-top:14px">
            <a href="{{ route('dosen.index', ['tab' => 'bimbingan', 'periode' => $periode]) }}" @class(['aktif' => $tab !== 'menguji'])>Mahasiswa Bimbingan ({{ $bimbingan->count() }})</a>
            <a href="{{ route('dosen.index', ['tab' => 'menguji', 'periode' => $periode]) }}" @class(['aktif' => $tab === 'menguji'])>Jadwal Menguji ({{ $menguji->count() }})</a>
        </div>

        @if ($list->isEmpty())
            <p class="muted">Belum ada data.</p>
        @elseif ($tab === 'menguji')
            <div class="table-wrap">
            <table>
                <tr>
                    <th>Hari/Tanggal &amp; Waktu</th>
                    <th>Ruang</th>
                    <th>Mahasiswa</th>
                    <th>Peran Anda</th>
                    <th>Judul</th>
                    <th>Berkas</th>
                    <th>Berita Acara</th>
                </tr>
                @foreach ($list as $p)
                <tr>
                    <td><b>{{ $p->tanggal_ujian->translatedFormat('l, j M Y') }}</b><br><span class="muted">{{ $p->waktuUjian() }} WIB</span></td>
                    <td>{{ $p->ruang }}</td>
                    <td><b>{{ $p->nama }}</b><br><span class="muted">{{ $p->nim }} · {{ $p->jenis }}</span></td>
                    <td>
                        @if ($p->ketua_penguji_id === $dosenId || ($p->ketua_penguji_id === null && $p->dosen_pembimbing_id === $dosenId))
                            <span class="badge b-biru">Ketua Penguji</span>
                        @elseif ($p->dosen_penguji_2_id === $dosenId)
                            <span class="badge b-hijau">Dosen Penguji 2</span>
                        @elseif ($p->dosen_penguji_2_id)
                            <span class="badge b-hijau">Dosen Penguji 1</span>
                        @else
                            <span class="badge b-hijau">Penguji</span>
                        @endif
                    </td>
                    <td style="max-width:260px;white-space:normal">{{ $p->judul }}</td>
                    <td>
                        @php $files = array_filter($p->berkas ?? []); @endphp
                        @if ($files)
                            <div class="baris" style="gap:4px">
                                @foreach ($files as $idx => $path)
                                    <a class="btn sek kecil" target="_blank" href="{{ route('berkas.lihat', [$p, $idx]) }}">Berkas {{ $idx + 1 }}</a>
                                @endforeach
                            </div>
                        @else
                            <span class="muted">-</span>
                        @endif
                    </td>
                    <td style="white-space:nowrap">
                        @if ($p->hasil_status)
                            <span class="badge b-hijau">Nilai {{ $p->hasil_nilai }}@if($p->nilai_angka) ({{ $p->nilai_angka }})@endif</span>
                            <div class="muted" style="margin-top:4px">{{ $p->hasil_status }}</div>
                            @if (! empty($p->daftarScanBeritaAcara()))
                                <div class="baris" style="gap:6px;margin-top:4px">
                                    @foreach ($p->daftarScanBeritaAcara() as $idx => $scan)
                                        <a class="btn sek kecil" target="_blank" href="{{ route('berita_acara.scan', [$p, $idx]) }}">{{ $scan['keterangan'] }}</a>
                                    @endforeach
                                </div>
                            @endif
                        @else
                            <span class="badge b-kuning">Belum diisi</span>
                        @endif
                        <div style="margin-top:6px;display:flex;flex-wrap:wrap;gap:6px">
                            <a class="btn sek kecil" target="_blank" href="{{ route('cetak.berita_acara', $p) }}">Cetak BA</a>
                            <a class="btn sek kecil" href="{{ route('pasca_seminar.index', $p) }}">Dokumen / Perbaikan ({{ $p->dokumenPascaSeminars->count() }})</a>
                        </div>
                    </td>
                </tr>
                @endforeach
            </table>
            </div>
        @else
            <div class="table-wrap">
            <table>
                <tr>
                    <th>Mahasiswa</th>
                    <th>Jenis &amp; Judul</th>
                    <th>Peran</th>
                    <th>Status &amp; Jadwal</th>
                    <th>Berkas</th>
                    <th>Berita Acara</th>
                </tr>
                @foreach ($list as $p)
                <tr>
                    <td>
                        <b>{{ $p->nama }}</b>
                        <div class="muted">NIM: {{ $p->nim }} · {{ $p->prodi->nama }}</div>
                        <div class="muted">WA: {{ $p->no_hp }}</div>
                    </td>
                    <td style="max-width:280px;white-space:normal">
                        <b>{{ $p->jenis }}</b> <span class="muted">· {{ $p->periode }}</span>
                        <div class="muted" style="margin-top:2px">{{ $p->judul }}</div>
                    </td>
                    <td>
                        @if ($p->dosen_pembimbing_2_id === $dosenId)
                            <span class="badge b-abu">Pembimbing 2</span>
                        @elseif ($p->dosen_pembimbing_2_id)
                            <span class="badge b-biru">Pembimbing 1</span>
                        @else
                            <span class="badge b-biru">Pembimbing</span>
                        @endif
                    </td>
                    <td>
                        @php $statusDosen = ($p->status === 'terjadwal' && ! $p->dokumen_jadwal) ? 'terverifikasi' : $p->status; @endphp
                        @include('partials.status', ['statusOverride' => $statusDosen])
                        @if ($p->status === 'terjadwal' && $p->dokumen_jadwal)
                            <div class="muted" style="margin-top:4px">{{ $p->tanggal_ujian->translatedFormat('j M Y') }} · {{ $p->waktuUjian() }}<br>{{ $p->ruang }} · @if($p->penguji2)Penguji 1: {{ $p->penguji?->nama }} · Penguji 2: {{ $p->penguji2->nama }}@else Penguji: {{ $p->penguji?->nama }}@endif</div>
                        @endif
                    </td>
                    <td>
                        @php $files = array_filter($p->berkas ?? []); @endphp
                        @if ($files)
                            <div class="baris" style="gap:4px">
                                @foreach ($files as $idx => $path)
                                    <a class="btn sek kecil" target="_blank" href="{{ route('berkas.lihat', [$p, $idx]) }}">Berkas {{ $idx + 1 }}</a>
                                @endforeach
                            </div>
                        @else
                            <span class="muted">Belum ada</span>
                        @endif
                    </td>
                    <td style="white-space:nowrap">
                        @if ($p->status === 'terjadwal')
                            @if ($p->hasil_status)
                                <span class="badge b-hijau">Nilai {{ $p->hasil_nilai }}</span>
                                <div class="muted" style="margin-top:4px">{{ $p->hasil_status }}</div>
                            @endif
                            <div class="baris" style="gap:6px;margin-top:4px">
                                <a class="btn {{ $p->hasil_status ? 'sek' : '' }} kecil" href="{{ route('dosen.berita_acara', $p) }}">{{ $p->hasil_status ? 'Ubah' : 'Input Berita Acara' }}</a>
                                @if ($p->berita_acara_file)
                                    <a class="btn sek kecil" target="_blank" href="{{ route('berita_acara.scan', $p) }}">Scan</a>
                                @endif
                                <a class="btn sek kecil" target="_blank" href="{{ route('cetak.berita_acara', $p) }}">Cetak BA</a>
                                <a class="btn sek kecil" href="{{ route('pasca_seminar.index', $p) }}">Dokumen / Perbaikan ({{ $p->dokumenPascaSeminars->count() }})</a>
                            </div>
                        @else
                            <span class="muted">Menunggu ujian terjadwal</span>
                        @endif
                    </td>
                </tr>
                @endforeach
            </table>
            </div>
        @endif
    @endif
</div>
@endsection
