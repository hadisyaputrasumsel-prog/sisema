@extends('layouts.app')
@section('title', 'Verifikasi berkas')
@section('content')
<div class="card">
    <div class="baris antara">
        <div>
            <b>Konfigurasi Periode Aktif:</b> <span class="badge b-biru">{{ $periodeAktif }}</span>
            <div class="muted">Semua pendaftaran baru mahasiswa otomatis tercatat pada periode ini.</div>
        </div>
        <form method="POST" action="{{ route('admin.periode.simpan') }}" class="baris">
            @csrf
            @php
                $opsiPeriode = collect([
                    '2025/2026 Ganjil',
                    '2025/2026 Genap',
                    '2026/2027 Ganjil',
                    '2026/2027 Genap',
                    '2027/2028 Ganjil',
                    '2027/2028 Genap',
                    '2028/2029 Ganjil',
                    '2028/2029 Genap',
                ]);
                if (! $opsiPeriode->contains($periodeAktif)) {
                    $opsiPeriode = $opsiPeriode->prepend($periodeAktif);
                }
            @endphp
            <select name="periode_aktif" style="width:210px" required>
                @foreach ($opsiPeriode as $opsi)
                    <option value="{{ $opsi }}" @selected(old('periode_aktif', $periodeAktif) === $opsi)>{{ $opsi }}</option>
                @endforeach
            </select>
            <button class="kecil">Simpan periode</button>
        </form>
    </div>
</div>
<div class="card">
    <div class="baris antara">
        <h1 style="margin:0">Verifikasi berkas pendaftaran</h1>
        <form method="GET" class="baris">
            <input type="hidden" name="status" value="{{ $status }}">
            <select name="prodi_id" onchange="this.form.submit()" style="width:auto">
                <option value="">Semua prodi</option>
                @foreach ($prodis as $pr)<option value="{{ $pr->id }}" @selected((string) $prodiId === (string) $pr->id)>{{ $pr->nama }}</option>@endforeach
            </select>
            <select name="periode" onchange="this.form.submit()" style="width:auto">
                <option value="">Semua periode</option>
                @foreach ($periodes as $pr)<option value="{{ $pr }}" @selected($periode === $pr)>{{ $pr }}</option>@endforeach
            </select>
            <input name="cari" value="{{ request('cari') }}" placeholder="Cari nama / NIM" style="width:200px">
            <button class="sek kecil">Cari</button>
        </form>
    </div>
    <div class="tabs" style="margin-top:14px">
        @foreach (['menunggu' => 'Menunggu', 'dikembalikan' => 'Dikembalikan', 'terverifikasi' => 'Terverifikasi', 'terjadwal' => 'Terjadwal', 'semua' => 'Semua'] as $k => $t)
            <a href="{{ route('admin.index', ['status' => $k, 'periode' => $periode, 'prodi_id' => $prodiId]) }}" @class(['aktif' => $status === $k])>{{ $t }} ({{ $k === 'semua' ? $jumlah->sum() : ($jumlah[$k] ?? 0) }})</a>
        @endforeach
    </div>
    @if ($status === 'terjadwal')
        <div class="baris" style="margin-bottom:12px">
            <a href="{{ route('admin.index', ['status' => 'terjadwal', 'periode' => $periode, 'prodi_id' => $prodiId]) }}" class="btn {{ $ba === '' ? '' : 'sek' }} kecil">Semua</a>
            <a href="{{ route('admin.index', ['status' => 'terjadwal', 'periode' => $periode, 'prodi_id' => $prodiId, 'ba' => 'sudah']) }}" class="btn {{ $ba === 'sudah' ? '' : 'sek' }} kecil">Sudah Berita Acara</a>
            <a href="{{ route('admin.index', ['status' => 'terjadwal', 'periode' => $periode, 'prodi_id' => $prodiId, 'ba' => 'belum']) }}" class="btn {{ $ba === 'belum' ? '' : 'sek' }} kecil">Belum Berita Acara</a>
        </div>
    @endif
    @if ($list->isEmpty())
        <p class="muted">Belum ada data.</p>
    @else
    <div class="table-wrap">
    <table>
        <tr><th>NIM</th><th>Nama</th><th>Jenis</th><th>Judul</th><th>Berkas</th><th>Status</th><th>Berita Acara</th><th></th></tr>
        @foreach ($list as $p)
        <tr>
            <td>{{ $p->nim }}</td>
            <td>{{ $p->nama }}<br><span class="muted">{{ $p->prodi->nama }} · smt {{ $p->semester }}</span></td>
            <td>{{ $p->jenis }}<br><span class="muted">{{ $p->periode }}</span></td>
            <td style="max-width:300px">{{ $p->judul }}</td>
            <td style="white-space:nowrap">{{ count(array_filter($p->berkas ?? [])) }}/{{ count(\App\Models\Pendaftaran::berkasUnggahUntuk($p->jenis)) }} file</td>
            <td>@include('partials.status')</td>
            <td>
                @if ($p->hasil_status)
                    <span class="badge b-hijau">Sudah · Nilai {{ $p->hasil_nilai }}</span>
                    <div class="muted" style="margin-top:4px">{{ $p->hasil_status }}<br>Oleh: {{ $p->beritaAcaraOleh?->name ?? '-' }}</div>
                    @php $scans = $p->daftarScanBeritaAcara(); @endphp
                    @if (! empty($scans))
                        <div class="baris" style="gap:4px;margin-top:4px">
                            @foreach ($scans as $idx => $scan)
                                <a class="btn sek kecil" target="_blank" href="{{ route('berita_acara.scan', [$p, $idx]) }}">{{ $scan['keterangan'] }}</a>
                            @endforeach
                        </div>
                    @endif
                @elseif ($p->status === 'terjadwal')
                    <span class="badge b-kuning">Belum diisi</span>
                @else
                    <span class="muted">-</span>
                @endif
            </td>
            <td style="white-space:nowrap">
                <a class="btn kecil" href="{{ route('admin.show', $p) }}">{{ in_array($p->status, ['menunggu','dikembalikan']) ? 'Checklist' : 'Lihat' }}</a>
                <a class="btn sek kecil" target="_blank" href="{{ route('cetak.checklist', $p) }}">Cetak formulir</a>
            </td>
        </tr>
        @endforeach
    </table>
    </div>
    <div class="pagination baris">@if ($list->previousPageUrl())<a class="btn sek kecil" href="{{ $list->previousPageUrl() }}">&laquo; Sebelumnya</a>@endif @if ($list->nextPageUrl())<a class="btn sek kecil" href="{{ $list->nextPageUrl() }}">Berikutnya &raquo;</a>@endif</div>
    @endif
</div>
@endsection
