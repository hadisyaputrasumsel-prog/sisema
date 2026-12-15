@extends('layouts.app')
@section('title', 'Pendaftaran seminar')
@section('content')
@php
    $v = $p ?? new \App\Models\Pendaftaran(['nama' => $user->name, 'nim' => $user->nim, 'no_hp' => $user->no_hp, 'prodi_id' => $user->prodi_id, 'jenis' => 'KKL']);
    $kunci = $p && ! $p->bisaDiubahMahasiswa();
    $tahap = ['menunggu' => 1, 'dikembalikan' => 1, 'terverifikasi' => 2, 'terjadwal' => 3][$p->status ?? ''] ?? 0;
@endphp

@if ($p)
<div class="card">
    <div class="baris antara"><h2 style="margin:0">Status pendaftaran</h2>@include('partials.status')</div>
    <div class="langkah">
        <span @class(['ok' => $tahap >= 1])>1. Formulir dikirim</span>
        <span @class(['ok' => $tahap >= 2])>2. Berkas diverifikasi admin</span>
        <span @class(['ok' => $tahap >= 3])>3. Jadwal ditetapkan Kaprodi</span>
    </div>
    @if ($p->status === 'menunggu')
        <div class="alert info">Pendaftaran sedang menunggu verifikasi admin. Pastikan semua berkas sudah diunggah (atau dibawa ke admin bila perlu).</div>
    @elseif ($p->status === 'dikembalikan')
        <div class="alert err"><b>Catatan admin:</b> {{ $p->catatan }}<br>Lengkapi berkas, perbaiki formulir bila perlu, lalu kirim ulang.</div>
    @elseif ($p->status === 'terverifikasi')
        <div class="alert info">Berkas sudah lengkap. Tunggu Ketua Program Studi menetapkan jadwal ujian. Anda juga akan diberi tahu lewat email.</div>
    @elseif ($p->status === 'terjadwal')
        <table>
            <tr><th>Hari/Tanggal</th><th>Waktu</th><th>Ruang</th><th>Ketua Penguji</th><th>Dosen Penguji</th></tr>
            <tr><td>{{ $p->tanggal_ujian->translatedFormat('l, j F Y') }}</td><td>{{ $p->waktuUjian() }} WIB</td><td>{{ $p->ruang }}</td><td>{{ $p->namaKetuaPenguji() }}</td><td>{{ $p->penguji?->nama }}</td></tr>
        </table>
    @endif
</div>
@endif

<div class="card">
    <div class="baris antara">
        <h2 style="margin:0">Formulir Pendaftaran Seminar KKL / Magang / Proposal Skripsi / Skripsi</h2>
        <span class="badge b-biru">Periode {{ $p->periode ?? $periodeAktif }}</span>
    </div>
    @if ($kunci)<p class="muted">Formulir sudah diverifikasi sehingga tidak bisa diubah lagi.</p>@endif
    <form method="POST" action="{{ route('mahasiswa.simpan') }}" enctype="multipart/form-data">
        @csrf
        <fieldset @disabled($kunci) style="border:0;padding:0;margin:0">
        <div class="grid2">
            <div><label>Nama</label><input name="nama" value="{{ old('nama', $v->nama) }}" required></div>
            <div><label>NIM</label><input name="nim" value="{{ old('nim', $v->nim) }}" required></div>
            <div><label>Program studi</label>
                <input value="{{ $user->prodi?->nama ?? $v->prodi?->nama ?? '-' }}" disabled>
                <input type="hidden" name="prodi_id" value="{{ $user->prodi_id ?? $v->prodi_id }}"></div>
            <div><label>Semester</label><input name="semester" type="number" min="1" max="14" value="{{ old('semester', $v->semester) }}" required></div>
            <div><label>Jenis</label>
                <select name="jenis">@foreach (\App\Models\Pendaftaran::JENIS as $j)<option @selected(old('jenis', $v->jenis) === $j)>{{ $j }}</option>@endforeach</select></div>
            <div><label>No. HP / WhatsApp</label><input name="no_hp" value="{{ old('no_hp', $v->no_hp) }}" required></div>
        </div>
        <label>Dosen pembimbing</label>
        <select name="dosen_pembimbing_id" required>
            <option value="">-- pilih --</option>
            @foreach ($dosens->groupBy(fn ($d) => $d->prodi?->nama ?? 'Lainnya') as $prodiNama => $items)
                <optgroup label="{{ $prodiNama }}">
                    @foreach ($items as $d)
                        <option value="{{ $d->id }}" @selected(old('dosen_pembimbing_id', $v->dosen_pembimbing_id) == $d->id)>{{ $d->nama }}@if($d->prodi) — {{ $d->prodi->nama }}@endif</option>
                    @endforeach
                </optgroup>
            @endforeach
            @if ($kunci && $p->pembimbing && ! $p->pembimbing->aktif)<option selected>{{ $p->pembimbing->nama }}@if($p->pembimbing->prodi) — {{ $p->pembimbing->prodi->nama }}@endif</option>@endif
        </select>
        <label>Judul laporan</label>
        <textarea name="judul" required>{{ old('judul', $v->judul) }}</textarea>
        </fieldset>

        <div style="margin-top:16px">
            <label style="font-size:15px">Unggah Dokumen Persyaratan (PDF, JPG, atau PNG · maks. 5 MB per file)</label>
            <div class="ceklist" style="margin-top:8px">
                @foreach (\App\Models\Pendaftaran::BERKAS_UNGGAH as $i => $b)
                    <div style="padding:10px;border:1px solid #d1d5db;border-radius:8px;margin-bottom:8px">
                        <div style="margin-bottom:6px"><b>{{ $i + 1 }}.</b> {{ $b }}</div>
                        @if ($p && !empty($p->berkas[$i]))
                            <div style="margin-bottom:6px"><a class="btn sek kecil" target="_blank" href="{{ route('berkas.lihat', [$p, $i]) }}">Lihat file terunggah</a></div>
                        @endif
                        @unless ($kunci)
                            <input type="file" name="berkas[{{ $i }}]" accept=".pdf,.jpg,.jpeg,.png" style="margin-bottom:0">
                        @endunless
                    </div>
                @endforeach
            </div>
        </div>
        @unless ($kunci)<div style="margin-top:14px"><button>{{ $p ? 'Simpan & kirim ulang' : 'Kirim pendaftaran' }}</button></div>@endunless
    </form>
</div>
@endsection
