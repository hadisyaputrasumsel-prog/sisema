@extends('layouts.app')
@section('title', 'Mahasiswa bimbingan dosen')
@section('content')
<div class="card">
    <div class="baris antara">
        <div>
            <h1 style="margin:0">Mahasiswa Bimbingan Dosen @if(auth()->user()->prodi)<span class="muted">· {{ auth()->user()->prodi->nama }}</span>@endif</h1>
            <div class="muted">Rekap seluruh mahasiswa bimbingan dari setiap dosen pembimbing.</div>
        </div>
        <form method="GET" class="baris">
            <select name="periode" onchange="this.form.submit()" style="width:auto">
                <option value="">Semua periode</option>
                @foreach ($periodes as $pr)<option value="{{ $pr }}" @selected($periode === $pr)>{{ $pr }}</option>@endforeach
            </select>
            <select name="dosen_id" onchange="this.form.submit()" style="width:auto;max-width:260px">
                <option value="">Semua dosen pembimbing</option>
                @foreach ($dosens as $d)<option value="{{ $d->id }}" @selected((string) $dosenId === (string) $d->id)>{{ $d->nama }}</option>@endforeach
            </select>
            <a class="btn sek kecil" href="{{ route('kaprodi.bimbingan.export', array_filter(['periode' => $periode ?: null])) }}">Export Beban Dosen</a>
        </form>
    </div>

    <div style="margin-top:14px;padding:10px 12px;background:#f8fafc;border:1px solid var(--garis);border-radius:10px;display:flex;flex-wrap:wrap;gap:6px">
        <a href="{{ route('kaprodi.bimbingan', ['periode' => $periode]) }}" class="btn {{ $dosenId === '' ? '' : 'sek' }} kecil">
            Semua ({{ $rekap->sum('jumlah') }})
        </a>
        @foreach ($rekap as $r)
            <a href="{{ route('kaprodi.bimbingan', ['periode' => $periode, 'dosen_id' => $r['dosen']->id]) }}" class="btn {{ (string) $dosenId === (string) $r['dosen']->id ? '' : 'sek' }} kecil">
                {{ $r['dosen']->nama }} ({{ $r['jumlah'] }})
            </a>
        @endforeach
    </div>
</div>

<div class="card">
    @if ($list->isEmpty())
        <p class="muted">Belum ada mahasiswa bimbingan pada filter ini.</p>
    @else
        <div class="table-wrap">
        <table>
            <tr>
                <th>Mahasiswa</th>
                <th>Dosen Pembimbing</th>
                <th>Jenis &amp; Judul</th>
                <th>Status &amp; Jadwal</th>
                <th>Berita Acara</th>
            </tr>
            @foreach ($list as $p)
            <tr>
                <td>
                    <b>{{ $p->nama }}</b>
                    <div class="muted">NIM: {{ $p->nim }} · {{ $p->prodi->nama }}</div>
                    <div class="muted">WA: {{ $p->no_hp }}</div>
                </td>
                <td>
                    @if ($p->pembimbing2)
                        <div><b>1.</b> {{ $p->pembimbing?->nama }}</div>
                        <div><b>2.</b> {{ $p->pembimbing2->nama }}</div>
                    @else
                        {{ $p->pembimbing?->nama }}
                    @endif
                </td>
                <td style="max-width:260px;white-space:normal">
                    <b>{{ $p->jenis }}</b> <span class="muted">· {{ $p->periode }}</span>
                    <div class="muted" style="margin-top:2px">{{ $p->judul }}</div>
                </td>
                <td>
                    @include('partials.status')
                    @if ($p->status === 'terjadwal')
                        <div class="muted" style="margin-top:4px">{{ $p->tanggal_ujian->translatedFormat('j M Y') }} · {{ $p->waktuUjian() }}<br>{{ $p->ruang }} · @if($p->penguji2)Penguji 1: {{ $p->penguji?->nama }} · Penguji 2: {{ $p->penguji2->nama }}@else Penguji: {{ $p->penguji?->nama }}@endif</div>
                    @endif
                </td>
                <td>
                    @if ($p->hasil_status)
                        <span class="badge b-hijau">Sudah · Nilai {{ $p->hasil_nilai }}</span>
                        <div class="muted" style="margin-top:4px">{{ $p->hasil_status }}</div>
                    @elseif ($p->status === 'terjadwal')
                        <span class="badge b-kuning">Belum diisi</span>
                        <div style="margin-top:6px">
                            <a class="btn kecil" href="{{ route('dosen.berita_acara', [$p, 'asal' => 'kaprodi']) }}">Isi Berita Acara</a>
                        </div>
                    @else
                        <span class="muted">-</span>
                    @endif
                </td>
            </tr>
            @endforeach
        </table>
        </div>
    @endif
</div>
@endsection
