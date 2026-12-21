@extends('layouts.app')
@section('title', 'Proses Surat Pengantar')
@section('content')
<p><a href="{{ route('admin.surat.index') }}">&larr; Kembali ke daftar surat</a></p>

<div class="card">
    <div class="baris antara">
        <div>
            <h1 style="margin:0">{{ \App\Models\SuratPengantar::JENIS[$s->jenis] ?? $s->jenis }}</h1>
            <div class="muted">{{ $s->nama }} ({{ $s->nim }}) · {{ $s->prodi?->nama }} · Semester {{ $s->semester }}</div>
        </div>
        <span class="badge b-{{ $s->statusWarna() }}">{{ $s->statusLabel() }}</span>
    </div>
    <dl class="data" style="margin-top:14px">
        <dt>Kepada Yth.</dt><dd>{{ $s->kepada }}</dd>
        <dt>Instansi / Perusahaan</dt><dd>{{ $s->instansi }}</dd>
        <dt>Alamat Instansi</dt><dd>{{ $s->alamat_instansi }}</dd>
        @if ($s->jenis === 'Penelitian' && $s->judul)
            <dt>Judul Penelitian</dt><dd>{{ $s->judul }}</dd>
        @endif
        @if ($s->jenis !== 'Penelitian' && $s->tanggal_mulai)
            <dt>Waktu Pelaksanaan</dt><dd>{{ $s->tanggal_mulai->translatedFormat('j F Y') }}@if($s->tanggal_selesai) s.d. {{ $s->tanggal_selesai->translatedFormat('j F Y') }}@endif</dd>
        @endif
        @if ($s->no_hp)<dt>No. HP / WA</dt><dd>{{ $s->no_hp }}</dd>@endif
        @if ($s->keterangan)<dt>Keterangan</dt><dd>{{ $s->keterangan }}</dd>@endif
    </dl>
</div>

<div class="card">
    <div class="baris antara">
        <h2 style="margin:0">1. Generate &amp; Cetak Surat (TTD Dekan)</h2>
        <a class="btn sek" target="_blank" href="{{ route('admin.surat.cetak', $s) }}">Generate &amp; Cetak Surat</a>
    </div>
    <p class="muted" style="margin:6px 0 14px">Isi nomor surat dan nama Dekan fakultas, simpan, lalu klik <b>Generate &amp; Cetak Surat</b> untuk dicetak dan ditandatangani serta dicap basah oleh Dekan.</p>
    <form method="POST" action="{{ route('admin.surat.draft', $s) }}" enctype="multipart/form-data">
        @csrf
        <div class="grid2">
            <div>
                <label>Nomor Surat</label>
                <input name="nomor_surat" value="{{ old('nomor_surat', $s->nomor_surat) }}" placeholder="Mis. 012/FIK-USS/XII/2026">
            </div>
            <div>
                <label>Tanggal Surat</label>
                <input type="date" name="tanggal_surat" value="{{ old('tanggal_surat', ($s->tanggal_surat ?? now())->format('Y-m-d')) }}">
            </div>
            <div>
                <label>Nama Dekan</label>
                <input name="nama_dekan" value="{{ old('nama_dekan', $dekanDefault) }}" placeholder="Nama lengkap &amp; gelar Dekan" required>
            </div>
            <div>
                <label>NUPTK / NIDN Dekan (opsional)</label>
                <input name="nidn_dekan" value="{{ old('nidn_dekan', $nidnDekanDefault) }}" placeholder="NUPTK / NIDN">
            </div>
        </div>
        <div style="margin-top:12px">
            <label>Scan Tanda Tangan Dekan — {{ $fakultas }} (PNG/JPG/WEBP · maks. 2 MB, opsional)</label>
            @if ($adaTtdDekan)
                <div style="border:1px dashed #cbd5e1;border-radius:8px;padding:8px 12px;margin:6px 0 8px;display:inline-flex;align-items:center;gap:14px;background:#f8fafc">
                    <img src="{{ route('admin.surat.ttd.lihat', $fakultasKey) }}?v={{ time() }}" alt="Scan TTD Dekan" style="max-height:60px;max-width:180px;object-fit:contain">
                    <span class="muted" style="font-size:12px">Scan TTD Dekan aktif (otomatis tampil di cetak surat)</span>
                </div>
            @endif
            <input type="file" name="ttd_dekan" accept="image/png,image/jpeg,image/webp">
        </div>
        <div class="baris" style="margin-top:12px">
            <button class="sek">Simpan Data Surat</button>
        </div>
    </form>
    @if ($adaTtdDekan)
        <form method="POST" action="{{ route('admin.surat.ttd.hapus') }}" onsubmit="return confirm('Hapus scan tanda tangan Dekan {{ $fakultas }}?')" style="margin-top:8px">
            @csrf @method('DELETE')
            <input type="hidden" name="fakultas" value="{{ $fakultas }}">
            <button class="merah kecil">Hapus Scan TTD Dekan</button>
        </form>
    @endif
</div>

<div class="card">
    <h2 style="margin:0 0 6px">2. Unggah Scan Surat Bertanda Tangan &amp; Cap Dekan</h2>
    <p class="muted" style="margin:0 0 14px">Setelah surat dicetak, ditandatangani, dan dicap oleh Dekan, unggah file scan-nya di sini untuk dikirim ke akun mahasiswa.</p>
    @if ($s->file_surat)
        <div class="alert ok" style="margin-bottom:14px">
            File terkirim: <b>{{ $s->nama_file_surat }}</b> · <a href="{{ route('surat.unduh', $s) }}">Unduh file</a>
        </div>
    @endif
    <form method="POST" action="{{ route('admin.surat.kirim', $s) }}" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="nomor_surat" value="{{ $s->nomor_surat }}">
        <input type="hidden" name="tanggal_surat" value="{{ ($s->tanggal_surat ?? now())->format('Y-m-d') }}">
        <input type="hidden" name="nama_dekan" value="{{ $dekanDefault }}">
        <input type="hidden" name="nidn_dekan" value="{{ $nidnDekanDefault }}">
        <label>File Scan Surat (PDF, JPG, atau PNG · maks. 10 MB)</label>
        <input type="file" name="file_surat" accept=".pdf,.jpg,.jpeg,.png" required>
        <div style="margin-top:12px">
            <button>Upload &amp; Kirim ke Mahasiswa</button>
        </div>
    </form>

    @if ($s->status !== 'selesai')
        <hr style="border:none;border-top:1px solid #e2e8f0;margin:20px 0">
        <form method="POST" action="{{ route('admin.surat.kembalikan', $s) }}">
            @csrf
            <label>Atau Kembalikan ke Mahasiswa (jika data tujuan kurang lengkap)</label>
            <textarea name="catatan_admin" rows="2" placeholder="Tuliskan catatan perbaikan untuk mahasiswa" required>{{ old('catatan_admin', $s->catatan_admin) }}</textarea>
            <div style="margin-top:8px">
                <button class="merah sek">Kembalikan ke Mahasiswa</button>
            </div>
        </form>
    @endif
</div>
@endsection
