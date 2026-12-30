@extends('layouts.app')
@section('title', 'Audit Log')
@section('content')
<div class="card">
    <div class="baris antara">
        <div>
            <h1 style="margin:0">Audit Log Aktivitas @if(!empty($prodiAdminLabel))<span class="muted">· {{ $prodiAdminLabel }}</span>@endif</h1>
            <p class="muted" style="margin:4px 0 0">Riwayat verifikasi berkas, perubahan jadwal/judul, publish dokumen, dan pengisian berita acara.</p>
        </div>
    </div>

    <form method="GET" class="baris" style="margin-top:12px;padding:10px 12px;background:#f8fafc;border:1px solid var(--garis);border-radius:10px;gap:8px">
        <select name="aksi" onchange="this.form.submit()" style="width:auto">
            <option value="">Semua aktivitas</option>
            @foreach ($daftarAksi as $ak)
                <option value="{{ $ak }}" @selected($aksi === $ak)>{{ str_replace('_', ' ', ucfirst($ak)) }}</option>
            @endforeach
        </select>
        <input name="cari" value="{{ $cari }}" placeholder="Cari nama petugas / keterangan..." style="flex:1;min-width:200px">
        <button class="sek kecil">Cari</button>
    </form>

    @if ($list->isEmpty())
        <p class="muted" style="margin-top:14px">Belum ada catatan aktivitas.</p>
    @else
        <div class="table-wrap" style="margin-top:14px">
        <table>
            <tr>
                <th style="width:150px">Waktu</th>
                <th style="width:170px">Petugas</th>
                <th style="width:150px">Aktivitas</th>
                <th>Keterangan</th>
            </tr>
            @foreach ($list as $log)
                <tr>
                    <td style="white-space:nowrap">{{ $log->created_at->translatedFormat('j M Y H:i') }}</td>
                    <td>
                        <b>{{ $log->user_name }}</b>
                        @if ($log->role)<div class="muted" style="font-size:12px">{{ \App\Models\User::ROLES[$log->role] ?? $log->role }}</div>@endif
                    </td>
                    <td><span class="badge b-biru">{{ str_replace('_', ' ', ucfirst($log->aksi)) }}</span></td>
                    <td style="white-space:normal">{{ $log->keterangan }}</td>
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
