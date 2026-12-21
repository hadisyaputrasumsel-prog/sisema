@extends('layouts.app')
@section('title', 'Pengajuan Surat Pengantar')
@section('content')
<div class="card">
    <div class="baris antara">
        <h1 style="margin:0">Pengajuan Surat Pengantar</h1>
        <form method="GET" class="baris">
            <input type="hidden" name="status" value="{{ $status }}">
            <select name="prodi_id" onchange="this.form.submit()" style="width:auto">
                <option value="">Semua prodi</option>
                @foreach ($prodis as $pr)<option value="{{ $pr->id }}" @selected((string) $prodiId === (string) $pr->id)>{{ $pr->nama }}</option>@endforeach
            </select>
            <select name="jenis" onchange="this.form.submit()" style="width:auto">
                <option value="">Semua jenis</option>
                @foreach (array_keys(\App\Models\SuratPengantar::JENIS) as $jn)
                    <option value="{{ $jn }}" @selected($jenis === $jn)>{{ $jn }}</option>
                @endforeach
            </select>
            <input name="cari" value="{{ request('cari') }}" placeholder="Cari nama / NIM / instansi" style="width:200px">
            <button class="sek kecil">Cari</button>
        </form>
    </div>

    <div class="tabs" style="margin-top:14px">
        @foreach (['menunggu' => 'Menunggu', 'diproses' => 'Diproses', 'dikembalikan' => 'Dikembalikan', 'selesai' => 'Selesai', 'semua' => 'Semua'] as $k => $t)
            <a href="{{ route('admin.surat.index', ['status' => $k, 'prodi_id' => $prodiId, 'jenis' => $jenis]) }}" @class(['aktif' => $status === $k])>{{ $t }} ({{ $k === 'semua' ? $jumlah->sum() : ($jumlah[$k] ?? 0) }})</a>
        @endforeach
    </div>

    @if ($list->isEmpty())
        <p class="muted">Belum ada pengajuan surat pengantar.</p>
    @else
        <div class="table-wrap">
        <table>
            <tr>
                <th>Mahasiswa</th>
                <th>Jenis &amp; Nomor</th>
                <th>Instansi Tujuan</th>
                <th>Status</th>
                <th style="width:140px">Aksi</th>
            </tr>
            @foreach ($list as $s)
            <tr>
                <td>
                    <b>{{ $s->nama }}</b>
                    <div class="muted">{{ $s->nim }} · {{ $s->prodi?->nama }} · smt {{ $s->semester }}</div>
                </td>
                <td>
                    <b>{{ $s->jenis }}</b>
                    <div class="muted">{{ $s->nomor_surat ?: 'Belum bernomor' }}</div>
                </td>
                <td>
                    <b>{{ $s->instansi }}</b>
                    <div class="muted">Kepada: {{ $s->kepada }}</div>
                </td>
                <td><span class="badge b-{{ $s->statusWarna() }}">{{ $s->statusLabel() }}</span></td>
                <td>
                    <div style="display:flex;flex-direction:column;gap:6px">
                        <a class="btn kecil" style="text-align:center" href="{{ route('admin.surat.show', $s) }}">{{ $s->status === 'selesai' ? 'Lihat / Ganti' : 'Proses Surat' }}</a>
                        <a class="btn sek kecil" style="text-align:center" target="_blank" href="{{ route('admin.surat.cetak', $s) }}">Cetak Surat</a>
                        @if ($s->file_surat)
                            <a class="btn sek kecil" style="text-align:center" href="{{ route('surat.unduh', $s) }}">Unduh Scan</a>
                        @endif
                    </div>
                </td>
            </tr>
            @endforeach
        </table>
        </div>
        <div style="margin-top:12px">{{ $list->links() }}</div>
    @endif
</div>
@endsection
