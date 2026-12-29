@extends('layouts.app')
@section('title', 'Daftar mahasiswa')
@section('content')
<div class="card">
    <div class="baris antara">
        <div>
            <h1 style="margin:0">Daftar mahasiswa @if(!empty($prodiAdminLabel))<span class="muted">· {{ $prodiAdminLabel }}</span>@endif</h1>
            <p class="muted" style="margin:4px 0 0;font-size:13px">Total {{ $list->total() }} akun mahasiswa terdaftar.</p>
        </div>
    </div>
    <form method="GET" class="baris" style="margin-top:12px;padding:10px 12px;background:#f8fafc;border:1px solid var(--garis);border-radius:10px;gap:8px">
        @if (empty($terkunciProdi))
        <select name="prodi_id" onchange="this.form.submit()" style="width:auto">
            <option value="">Semua prodi</option>
            @foreach ($prodis as $pr)<option value="{{ $pr->id }}" @selected(request('prodi_id') == $pr->id)>{{ $pr->nama }}</option>@endforeach
        </select>
        @endif
        <select name="jenis" onchange="this.form.submit()" style="width:auto">
            <option value="">Semua jenis</option>
            @foreach ($jenisList as $jn)<option value="{{ $jn }}" @selected($jenis === $jn)>{{ $jn }}</option>@endforeach
        </select>
        <select name="periode" onchange="this.form.submit()" style="width:auto">
            <option value="">Semua periode</option>
            @foreach ($periodes as $pr)<option value="{{ $pr }}" @selected($periode === $pr)>{{ $pr }}</option>@endforeach
        </select>
        <input name="cari" value="{{ request('cari') }}" placeholder="Cari nama / NIM / email" style="flex:1;min-width:180px">
        <button class="sek kecil">Cari</button>
    </form>

    @if ($list->isEmpty())
        <p class="muted" style="margin-top:14px">Belum ada akun mahasiswa.</p>
    @else
    <div class="table-wrap" style="margin-top:14px">
        <table>
            <tr>
                <th>Mahasiswa</th>
                <th>Kontak (Email &amp; WhatsApp)</th>
                <th>Aktivitas di SISEMA</th>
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
                    @if ($m->suratPengantars->isEmpty() && $m->pendaftarans->isEmpty())
                        <span class="muted">Belum ada aktivitas</span>
                    @else
                        <div style="display:flex;flex-direction:column;gap:6px">
                            @foreach ($m->suratPengantars as $sp)
                                <div>
                                    <a href="{{ route('admin.surat.show', $sp) }}" style="font-weight:600">Surat {{ $sp->jenis }}</a>
                                    <span class="muted">· {{ $sp->instansi }}</span>
                                    <div style="margin-top:2px"><span class="badge b-{{ $sp->statusWarna() }}">{{ $sp->statusLabel() }}</span></div>
                                </div>
                            @endforeach
                            @foreach ($m->pendaftarans as $pd)
                                @php
                                    $statusAdmin = ($pd->status === 'terjadwal' && ! $pd->dokumen_jadwal) ? 'terverifikasi' : $pd->status;
                                    $labelJenis = str_starts_with(mb_strtolower($pd->jenis), 'seminar') ? $pd->jenis : 'Seminar '.$pd->jenis;
                                @endphp
                                <div>
                                    <b>{{ $labelJenis }}</b> <span class="muted">· {{ $pd->periode }}</span>
                                    <div style="margin-top:2px">
                                        @include('partials.status', ['p' => $pd, 'statusOverride' => $statusAdmin])
                                        @if ($pd->hasil_status)
                                            <span class="badge b-hijau">Nilai {{ $pd->hasil_nilai }}</span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </td>
                <td style="white-space:nowrap">
                    <div style="display:grid;grid-template-columns:repeat(2,minmax(76px,1fr));gap:6px">
                        @if (auth()->user()->isRole('superadmin'))
                            <form method="POST" action="{{ route('admin.akses_akun', $m) }}">@csrf<button class="kecil" style="width:100%">Masuk</button></form>
                        @endif
                        @if (! $m->hasVerifiedEmail())
                            <form method="POST" action="{{ route('admin.mahasiswa.verifikasi', $m) }}">@csrf<button class="kecil" style="width:100%">Verifikasi</button></form>
                        @endif
                        @if ($m->pendaftaran)
                            <a class="btn sek kecil" style="width:100%;text-align:center" href="{{ route('admin.show', [$m->pendaftaran, 'asal' => 'mahasiswa']) }}">Berkas</a>
                        @elseif ($m->suratPengantars->isNotEmpty())
                            <a class="btn sek kecil" style="width:100%;text-align:center" href="{{ route('admin.surat.show', $m->suratPengantars->first()) }}">Surat</a>
                        @endif
                        <form method="POST" action="{{ route('admin.mahasiswa.hapus', $m) }}" onsubmit="return confirm('Hapus akun mahasiswa {{ $m->name }} beserta seluruh data pendaftaran dan surat pengantarnya?')">
                            @csrf @method('DELETE')
                            <button class="merah kecil" style="width:100%">Hapus</button>
                        </form>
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
