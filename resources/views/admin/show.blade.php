@extends('layouts.app')
@section('title', 'Checklist berkas')
@section('content')
@php
    $bisa = in_array($p->status, ['menunggu', 'dikembalikan']);
    $asal = request('asal', 'index');
@endphp
<p><a href="{{ ($asal === 'mahasiswa' || auth()->user()->isRole('superadmin')) ? route('admin.mahasiswa') : route('admin.index') }}">&larr; Kembali ke daftar</a></p>
<div class="card">
    <div class="baris antara"><h1 style="margin:0">{{ $p->nama }}</h1>@include('partials.status')</div>
    <dl class="data" style="margin-top:14px">
        <dt>NIM</dt><dd>{{ $p->nim }}</dd>
        <dt>Program studi</dt><dd>{{ $p->prodi->nama }}</dd>
        <dt>Semester</dt><dd>{{ $p->semester }}</dd>
        <dt>Jenis</dt><dd>{{ $p->jenis }}</dd>
        <dt>Periode</dt><dd>{{ $p->periode }}</dd>
        <dt>No. HP</dt><dd>{{ $p->no_hp }}</dd>
        <dt>{{ $p->pembimbing2 ? 'Dosen pembimbing 1' : 'Dosen pembimbing' }}</dt><dd>{{ $p->pembimbing->nama }}@if($p->pembimbing->prodi) <span class="muted">({{ $p->pembimbing->prodi->nama }})</span>@endif</dd>
        @if ($p->pembimbing2)
            <dt>Dosen pembimbing 2</dt><dd>{{ $p->pembimbing2->nama }}@if($p->pembimbing2->prodi) <span class="muted">({{ $p->pembimbing2->prodi->nama }})</span>@endif</dd>
        @endif
        <dt>Judul laporan</dt><dd>{{ $p->judul }}</dd>
        <dt>Didaftarkan</dt><dd>{{ $p->created_at->translatedFormat('j F Y H:i') }}</dd>
        @if ($p->hasil_status)
            <dt>Hasil Ujian</dt>
            <dd>
                <span class="badge b-hijau">Nilai {{ $p->hasil_nilai }}@if($p->nilai_angka) ({{ $p->nilai_angka }})@endif</span>
                {{ $p->hasil_status }} · {{ $p->tanggal_berita_acara?->translatedFormat('j F Y') }}
                @php $scans = $p->daftarScanBeritaAcara(); @endphp
                @if (! empty($scans))
                    <div class="baris" style="margin-top:6px;gap:6px">
                        @foreach ($scans as $idx => $scan)
                            <a class="btn sek kecil" target="_blank" href="{{ route('berita_acara.scan', [$p, $idx]) }}">{{ $scan['keterangan'] }}</a>
                        @endforeach
                    </div>
                @endif
            </dd>
        @endif
        @if ($p->status === 'terjadwal')
            <dt>Dokumen Pasca-Seminar</dt>
            <dd>
                <a class="btn sek kecil" href="{{ route('pasca_seminar.index', $p) }}">Lihat Dokumen / Lembar Perbaikan ({{ $p->dokumenPascaSeminars->count() }})</a>
            </dd>
        @endif
    </dl>
</div>

<div class="card">
    <h2>Checklist kelengkapan berkas</h2>
    <form method="POST" action="{{ route('admin.verifikasi', $p) }}" id="fcek">
        @csrf
        <input type="hidden" name="asal" value="{{ $asal }}">
        <div class="ceklist">
            @php $berkasUnggah = \App\Models\Pendaftaran::berkasUnggahUntuk($p->jenis); @endphp
            @foreach (\App\Models\Pendaftaran::berkasUntuk($p->jenis) as $i => $b)
                @php
                    $file = $p->berkas[$i] ?? null;
                    $ext = $file ? strtolower(pathinfo($file, PATHINFO_EXTENSION)) : null;
                    $isImg = in_array($ext, ['jpg', 'jpeg', 'png'], true);
                @endphp
                <div style="border:1px solid var(--garis);border-radius:7px;padding:10px;margin:8px 0">
                    <div class="baris antara" style="align-items:flex-start">
                        <label style="border:0;padding:0;margin:0;flex:1">
                            <input type="checkbox" name="ceklist[{{ $i }}]" value="1" @checked(old("ceklist.$i", $p->ceklist[$i] ?? false)) @disabled(! $bisa)>
                            <span>{{ $i + 1 }}. {{ $b }}</span>
                        </label>
                        <div class="baris" style="gap:6px">
                            @if (! array_key_exists($i, $berkasUnggah))
                                <span class="badge b-abu">Berkas fisik</span>
                            @elseif ($file)
                                <span class="badge b-hijau">Diunggah</span>
                                <button type="button" class="sek kecil" onclick="togglePreview({{ $i }})">Pratinjau</button>
                                <a class="btn sek kecil" target="_blank" href="{{ route('berkas.lihat', [$p, $i]) }}">Buka tab baru</a>
                            @else
                                <span class="badge b-abu">Belum diunggah</span>
                            @endif
                        </div>
                    </div>
                    @if ($file)
                        <div id="preview-{{ $i }}" style="display:none;margin-top:10px;border-top:1px solid var(--garis);padding-top:10px">
                            @if ($isImg)
                                <img src="{{ route('berkas.lihat', [$p, $i]) }}" alt="Berkas {{ $i + 1 }}" style="max-width:100%;max-height:480px;border:1px solid var(--garis);border-radius:6px">
                            @else
                                <iframe src="{{ route('berkas.lihat', [$p, $i]) }}" style="width:100%;height:480px;border:1px solid var(--garis);border-radius:6px"></iframe>
                            @endif
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
        <script>
            function togglePreview(i) {
                const el = document.getElementById('preview-' + i);
                if (el) el.style.display = el.style.display === 'none' ? 'block' : 'none';
            }
        </script>
        @if ($bisa)
            <label for="catatan">Catatan untuk mahasiswa (wajib jika dikembalikan)</label>
            <textarea id="catatan" name="catatan">{{ old('catatan', $p->catatan) }}</textarea>
            <div class="baris" style="margin-top:14px">
                <button>Verifikasi &amp; teruskan ke Kaprodi</button>
                <button class="sek" formaction="{{ route('admin.kembalikan', $p) }}">Kembalikan ke mahasiswa</button>
                <a class="btn sek" target="_blank" href="{{ route('cetak.checklist', $p) }}">Cetak formulir</a>
            </div>
        @else
            <p class="muted">Diverifikasi oleh {{ $p->verifikator?->name ?? '-' }} pada {{ $p->diverifikasi_pada?->translatedFormat('j F Y H:i') }}.</p>
            <a class="btn" target="_blank" href="{{ route('cetak.checklist', $p) }}">Cetak formulir pendaftaran</a>
        @endif
    </form>
</div>
@endsection
