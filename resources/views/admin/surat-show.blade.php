@extends('layouts.app')
@section('title', 'Proses Surat Pengantar')
@section('content')
<p><a href="{{ route('admin.surat.index') }}">&larr; Kembali ke daftar surat</a></p>

<div class="card">
    <div class="baris antara">
        <div>
            <h1 style="margin:0">{{ \App\Models\SuratPengantar::daftarJenis()[$s->jenis] ?? $s->jenis }}</h1>
            <div class="muted">{{ $s->nama }} ({{ $s->nim }}) · {{ $s->prodi?->nama }} · Semester {{ $s->semester }}</div>
        </div>
        <div class="baris" style="gap:8px">
            <span class="badge b-{{ $s->statusWarna() }}">{{ $s->statusLabel() }}</span>
            <button type="button" class="sek kecil" onclick="const f=document.getElementById('form-ubah-data-surat');f.style.display=f.style.display==='none'?'block':'none'">Ubah Data</button>
        </div>
    </div>
    <dl class="data" style="margin-top:14px">
        <dt>Kepada Yth.</dt><dd>{{ $s->kepada }}</dd>
        <dt>Instansi / Perusahaan</dt><dd>{{ $s->instansi }}</dd>
        <dt>Alamat Instansi</dt><dd>{{ $s->alamat_instansi }}</dd>
        @if ($s->judul)
            <dt>Judul/Topik</dt><dd>{{ $s->judul }}</dd>
        @endif
        @if ($s->tanggal_mulai)
            <dt>Waktu Pelaksanaan</dt><dd>{{ $s->tanggal_mulai->translatedFormat('j F Y') }}@if($s->tanggal_selesai) s.d. {{ $s->tanggal_selesai->translatedFormat('j F Y') }}@endif</dd>
        @endif
        @if ($s->no_hp)<dt>No. HP / WA</dt><dd>{{ $s->no_hp }}</dd>@endif
        @if ($s->keterangan)<dt>Keterangan</dt><dd>{{ $s->keterangan }}</dd>@endif
    </dl>

    <form id="form-ubah-data-surat" method="POST" action="{{ route('admin.surat.ubah_data', $s) }}" style="display:none;margin-top:16px;padding-top:16px;border-top:1px solid #e2e8f0">
        @csrf
        <h3 style="margin:0 0 10px;font-size:16px">Ubah Data Pengajuan Mahasiswa</h3>
        <div class="grid2">
            <div>
                <label>Jenis Surat</label>
                <select name="jenis" id="admin-jenis-surat" onchange="toggleAdminSuratFields()" required>
                    @foreach (\App\Models\SuratPengantar::konfigJenis() as $val => $cfg)
                        <option value="{{ $val }}" data-judul="{{ $cfg['pakai_judul'] ? '1' : '0' }}" data-tanggal="{{ $cfg['pakai_tanggal'] ? '1' : '0' }}" @selected(old('jenis', $s->jenis) === $val)>{{ $cfg['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label>Program Studi</label>
                <select name="prodi_id" required>
                    @foreach ($prodis as $pr)
                        <option value="{{ $pr->id }}" @selected(old('prodi_id', $s->prodi_id) == $pr->id)>{{ $pr->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label>Nama Mahasiswa</label>
                <input name="nama" value="{{ old('nama', $s->nama) }}" required>
            </div>
            <div>
                <label>NIM</label>
                <input name="nim" value="{{ old('nim', $s->nim) }}" required>
            </div>
            <div>
                <label>Semester</label>
                <input type="number" name="semester" min="1" max="14" value="{{ old('semester', $s->semester) }}" required>
            </div>
            <div>
                <label>No. HP / WhatsApp</label>
                <input name="no_hp" value="{{ old('no_hp', $s->no_hp) }}">
            </div>
            <div>
                <label>Kepada Yth.</label>
                <input name="kepada" value="{{ old('kepada', $s->kepada) }}" required>
            </div>
            <div>
                <label>Instansi / Perusahaan</label>
                <input name="instansi" value="{{ old('instansi', $s->instansi) }}" required>
            </div>
        </div>
        <label>Alamat Instansi</label>
        <textarea name="alamat_instansi" rows="2" required>{{ old('alamat_instansi', $s->alamat_instansi) }}</textarea>
        <div id="admin-wrap-judul">
            <label>Judul/Topik Penelitian</label>
            <textarea id="admin-input-judul" name="judul" rows="2">{{ old('judul', $s->judul) }}</textarea>
        </div>
        <div id="admin-wrap-tanggal" class="grid2">
            <div>
                <label>Tanggal Mulai (opsional)</label>
                <input type="date" name="tanggal_mulai" value="{{ old('tanggal_mulai', $s->tanggal_mulai?->format('Y-m-d')) }}">
            </div>
            <div>
                <label>Tanggal Selesai (opsional)</label>
                <input type="date" name="tanggal_selesai" value="{{ old('tanggal_selesai', $s->tanggal_selesai?->format('Y-m-d')) }}">
            </div>
        </div>
        <label>Keterangan Tambahan (opsional)</label>
        <textarea name="keterangan" rows="2">{{ old('keterangan', $s->keterangan) }}</textarea>
        <div class="baris" style="margin-top:10px">
            <button class="kecil">Simpan Perubahan Data</button>
            <button type="button" class="sek kecil" onclick="document.getElementById('form-ubah-data-surat').style.display='none'">Batal</button>
        </div>
    </form>
    <script>
        function toggleAdminSuratFields() {
            const sel = document.getElementById('admin-jenis-surat');
            const opt = sel?.options[sel.selectedIndex];
            const pakaiJudul = opt ? opt.dataset.judul === '1' : sel?.value === 'Penelitian';
            const pakaiTanggal = opt ? opt.dataset.tanggal === '1' : sel?.value !== 'Penelitian';
            const wrapJudul = document.getElementById('admin-wrap-judul');
            const inpJudul = document.getElementById('admin-input-judul');
            const wrapTgl = document.getElementById('admin-wrap-tanggal');
            if (wrapJudul) wrapJudul.style.display = pakaiJudul ? 'block' : 'none';
            if (inpJudul) inpJudul.required = pakaiJudul;
            if (wrapTgl) wrapTgl.style.display = pakaiTanggal ? 'grid' : 'none';
        }
        toggleAdminSuratFields();
    </script>
</div>

<div class="card">
    <div>
        <h2 style="margin:0">1. Generate &amp; Cetak Surat (TTD Dekan)</h2>
        <p class="muted" style="margin:4px 0 0">Isi nomor surat, lampiran, dan nama Dekan fakultas, simpan, lalu klik <b>Generate &amp; Cetak Surat</b>.</p>
    </div>
    <form method="POST" action="{{ route('admin.surat.draft', $s) }}" enctype="multipart/form-data" style="margin-top:14px">
        @csrf
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px">
            <div>
                <label>Nomor Surat</label>
                <input name="nomor_surat" value="{{ old('nomor_surat', $s->nomor_surat) }}" placeholder="Mis. 012/FIK-USS/XII/2026">
            </div>
            <div>
                <label>Lampiran</label>
                <input name="lampiran" value="{{ old('lampiran', $s->lampiran ?: '-') }}" placeholder="Mis. - atau 1 (satu) berkas">
            </div>
            <div>
                <label>Tanggal Surat</label>
                <input type="date" name="tanggal_surat" value="{{ old('tanggal_surat', ($s->tanggal_surat ?? now())->format('Y-m-d')) }}">
            </div>
        </div>
        <div class="grid2" style="margin-top:10px">
            <div>
                <label>Nama Dekan</label>
                <input name="nama_dekan" value="{{ old('nama_dekan', $dekanDefault) }}" placeholder="Nama lengkap &amp; gelar Dekan" required>
            </div>
            <div>
                <label>NUPTK / NIDN Dekan (opsional)</label>
                <input name="nidn_dekan" value="{{ old('nidn_dekan', $nidnDekanDefault) }}" placeholder="NUPTK / NIDN">
            </div>
        </div>
        <div style="margin-top:12px;padding:12px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px">
            <div class="baris antara" style="margin-bottom:8px">
                <label style="margin:0">Scan Tanda Tangan Dekan — {{ $fakultas }} <span class="muted" style="font-weight:400">(PNG/JPG/WEBP · maks. 2 MB)</span></label>
                @if ($adaTtdDekan)
                    <button type="submit" form="form-hapus-ttd-dekan" class="merah kecil">Hapus Scan TTD</button>
                @endif
            </div>
            @if ($adaTtdDekan)
                <div style="border:1px dashed #cbd5e1;border-radius:8px;padding:8px 12px;margin-bottom:10px;display:inline-flex;align-items:center;gap:14px;background:#fff">
                    <img src="{{ route('admin.surat.ttd.lihat', $fakultasKey) }}?v={{ time() }}" alt="Scan TTD Dekan" style="max-height:56px;max-width:170px;object-fit:contain">
                    <span class="muted" style="font-size:12px">Scan TTD Dekan aktif (otomatis tampil di cetak surat)</span>
                </div>
            @endif
            <input type="file" name="ttd_dekan" accept="image/png,image/jpeg,image/webp" style="margin-bottom:0;background:#fff">
        </div>
        <div class="baris" style="margin-top:14px">
            <button>Simpan Data Surat</button>
            <a class="btn sek" target="_blank" href="{{ route('admin.surat.cetak', $s) }}">Generate &amp; Cetak Surat</a>
        </div>
    </form>
    @if ($adaTtdDekan)
        <form id="form-hapus-ttd-dekan" method="POST" action="{{ route('admin.surat.ttd.hapus') }}" onsubmit="return confirm('Hapus scan tanda tangan Dekan {{ $fakultas }}?')">
            @csrf @method('DELETE')
            <input type="hidden" name="fakultas" value="{{ $fakultas }}">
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
    <form method="POST" action="{{ route('admin.surat.kirim', $s) }}" enctype="multipart/form-data" style="padding:12px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px">
        @csrf
        <input type="hidden" name="nomor_surat" value="{{ $s->nomor_surat }}">
        <input type="hidden" name="lampiran" value="{{ $s->lampiran }}">
        <input type="hidden" name="tanggal_surat" value="{{ ($s->tanggal_surat ?? now())->format('Y-m-d') }}">
        <input type="hidden" name="nama_dekan" value="{{ $dekanDefault }}">
        <input type="hidden" name="nidn_dekan" value="{{ $nidnDekanDefault }}">
        <label style="margin-top:0">File Scan Surat (PDF, JPG, atau PNG · maks. 10 MB)</label>
        <input type="file" name="file_surat" accept=".pdf,.jpg,.jpeg,.png" required style="background:#fff">
        <div style="margin-top:10px">
            <button>Upload &amp; Kirim ke Mahasiswa</button>
        </div>
    </form>

    @if ($s->status !== 'selesai')
        <form method="POST" action="{{ route('admin.surat.kembalikan', $s) }}" style="margin-top:16px;padding:12px;background:#fef2f2;border:1px solid #fecaca;border-radius:10px">
            @csrf
            <label style="margin-top:0;color:#991b1b">Atau Kembalikan ke Mahasiswa (jika data tujuan kurang lengkap)</label>
            <textarea name="catatan_admin" rows="2" placeholder="Tuliskan catatan perbaikan untuk mahasiswa" required style="background:#fff">{{ old('catatan_admin', $s->catatan_admin) }}</textarea>
            <div style="margin-top:10px">
                <button class="merah">Kembalikan ke Mahasiswa</button>
            </div>
        </form>
    @endif
</div>
@endsection
