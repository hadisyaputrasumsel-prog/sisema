@extends('layouts.app')
@section('title', 'Daftar mahasiswa')
@section('content')
<div class="card">
    <div class="baris antara">
        <h1 style="margin:0">Daftar mahasiswa</h1>
        <form method="GET" class="baris">
            <select name="prodi_id" onchange="this.form.submit()" style="width:auto">
                <option value="">Semua prodi</option>
                @foreach ($prodis as $pr)<option value="{{ $pr->id }}" @selected(request('prodi_id') == $pr->id)>{{ $pr->nama }}</option>@endforeach
            </select>
            <select name="jenis" onchange="this.form.submit()" style="width:auto">
                <option value="">Semua jenis</option>
                @foreach ($jenisList as $jn)<option value="{{ $jn }}" @selected($jenis === $jn)>{{ $jn }}</option>@endforeach
            </select>
            <select name="periode" onchange="this.form.submit()" style="width:auto">
                <option value="">Semua periode</option>
                @foreach ($periodes as $pr)<option value="{{ $pr }}" @selected($periode === $pr)>{{ $pr }}</option>@endforeach
            </select>
            <input name="cari" value="{{ request('cari') }}" placeholder="Cari nama / NIM / email" style="width:200px">
            <button class="sek kecil">Cari</button>
        </form>
    </div>

    @if ($list->isEmpty())
        <p class="muted" style="margin-top:14px">Belum ada akun mahasiswa.</p>
    @else
    <div class="table-wrap" style="margin-top:14px">
        <table>
            <tr>
                <th>Mahasiswa</th>
                <th>Kontak (Email &amp; WhatsApp)</th>
                <th>Pendaftaran Seminar</th>
                <th>Aksi</th>
            </tr>
            @foreach ($list as $m)
            @php
                $wa = $m->pendaftaran?->no_hp ?? $m->no_hp;
                $waDigits = $wa ? preg_replace('/\D+/', '', $wa) : null;
                if ($waDigits && str_starts_with($waDigits, '0')) {
                    $waDigits = '62'.substr($waDigits, 1);
                }
            @endphp
            <tr>
                <td>
                    <b>{{ $m->name }}</b>
                    <div class="muted">NIM: {{ $m->nim ?? '-' }} · {{ $m->prodi?->nama ?? '-' }}</div>
                </td>
                <td>
                    <div>{{ $m->email }}
                        @if ($m->hasVerifiedEmail())
                            <span class="badge b-hijau">Terverifikasi</span>
                        @else
                            <span class="badge b-kuning">Belum verifikasi</span>
                        @endif
                    </div>
                    @if ($wa)
                        <div class="baris" style="margin-top:6px;gap:8px">
                            <span class="muted">WA: {{ $wa }}</span>
                            @if ($waDigits)
                                <a class="btn sek kecil" target="_blank" href="https://wa.me/{{ $waDigits }}">Chat WA</a>
                            @endif
                        </div>
                    @endif
                </td>
                <td>
                    @if ($p = $m->pendaftaran)
                        @php $statusAdmin = ($p->status === 'terjadwal' && ! $p->dokumen_jadwal) ? 'terverifikasi' : $p->status; @endphp
                        @include('partials.status', ['p' => $p, 'statusOverride' => $statusAdmin])
                        <div class="muted" style="margin-top:4px">{{ $p->jenis }} · {{ $p->periode }}</div>
                    @else
                        <span class="muted">Belum mendaftar</span>
                    @endif
                </td>
                <td style="white-space:nowrap">
                    <div class="baris" style="gap:6px">
                        @if (! $m->hasVerifiedEmail())
                            <form method="POST" action="{{ route('admin.mahasiswa.verifikasi', $m) }}">@csrf<button class="kecil">Verifikasi email</button></form>
                        @endif
                        @if ($m->pendaftaran)
                            <a class="btn sek kecil" href="{{ route('admin.show', [$m->pendaftaran, 'asal' => 'mahasiswa']) }}">Lihat berkas</a>
                        @endif
                    </div>
                </td>
            </tr>
            @endforeach
        </table>
    </div>
    <div class="pagination baris">
        @if ($list->previousPageUrl())<a class="btn sek kecil" href="{{ $list->previousPageUrl() }}">&laquo; Sebelumnya</a>@endif
        @if ($list->nextPageUrl())<a class="btn sek kecil" href="{{ $list->nextPageUrl() }}">Berikutnya &raquo;</a>@endif
    </div>
    @endif
</div>
@endsection
