@extends('layouts.app')
@section('title', 'Pengajuan Surat Pengantar')
@section('content')
<div class="card">
    <div class="baris antara">
        <h1 style="margin:0">Pengajuan Surat Pengantar</h1>
        <div class="baris">
            <button type="button" class="sek kecil" onclick="document.getElementById('modal-ttd-dekan').style.display='flex'">Scan TTD Dekan</button>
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
    </div>

    <div id="modal-ttd-dekan" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(15,23,42,.55);align-items:center;justify-content:center;padding:16px" onclick="if(event.target===this)this.style.display='none'">
        <div style="background:#fff;border-radius:14px;max-width:480px;width:100%;padding:22px;box-shadow:0 20px 45px rgba(15,23,42,.25);border-top:4px solid var(--aksen);text-align:left">
            <h3 style="margin:0 0 8px;font-size:17px">Upload Scan Tanda Tangan Dekan</h3>
            <p class="muted" style="margin:0 0 12px;font-size:13px">Scan tanda tangan Dekan akan otomatis muncul pada cetakan surat pengantar fakultas terkait (PNG/JPG/WEBP, maks. 2 MB).</p>
            @foreach ($fakultasTtd as $ft)
                @if ($ft['ada'])
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;border:1px dashed #cbd5e1;border-radius:8px;padding:8px 10px;margin-bottom:8px;background:#f8fafc">
                        <div>
                            <div style="font-size:12px;font-weight:600">{{ $ft['nama'] }}</div>
                            <img src="{{ route('admin.surat.ttd.lihat', $ft['key']) }}?v={{ time() }}" alt="TTD {{ $ft['nama'] }}" style="max-height:48px;max-width:150px;object-fit:contain;margin-top:4px">
                        </div>
                        <form method="POST" action="{{ route('admin.surat.ttd.hapus') }}" onsubmit="return confirm('Hapus scan TTD Dekan {{ $ft['nama'] }}?')">
                            @csrf @method('DELETE')
                            <input type="hidden" name="fakultas" value="{{ $ft['nama'] }}">
                            <button class="merah kecil">Hapus</button>
                        </form>
                    </div>
                @endif
            @endforeach
            <form method="POST" action="{{ route('admin.surat.ttd.simpan') }}" enctype="multipart/form-data" style="margin-top:10px">
                @csrf
                <label>Fakultas</label>
                <select name="fakultas" required>
                    @foreach ($fakultasTtd as $ft)
                        <option value="{{ $ft['nama'] }}">{{ $ft['nama'] }}{{ $ft['ada'] ? ' (Sudah ada TTD)' : '' }}</option>
                    @endforeach
                </select>
                <label>File Scan Tanda Tangan Dekan</label>
                <input type="file" name="ttd_dekan" accept="image/png,image/jpeg,image/webp" required>
                <div class="baris" style="justify-content:flex-end;gap:8px;margin-top:14px">
                    <button type="button" class="sek kecil" onclick="document.getElementById('modal-ttd-dekan').style.display='none'">Tutup</button>
                    <button class="kecil">Simpan Scan TTD</button>
                </div>
            </form>
        </div>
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
