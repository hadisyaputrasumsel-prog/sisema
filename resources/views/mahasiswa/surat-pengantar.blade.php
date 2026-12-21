@extends('layouts.app')
@section('title', 'Surat Pengantar')
@section('content')
@foreach ($riwayat as $item)
<div class="card">
    <div class="baris antara">
        <div>
            <h2 style="margin:0">{{ \App\Models\SuratPengantar::daftarJenis()[$item->jenis] ?? $item->jenis }}</h2>
            <div class="muted">{{ $item->instansi }} · Kepada: {{ $item->kepada }}</div>
        </div>
        <div class="baris" style="gap:8px">
            <span class="badge b-{{ $item->statusWarna() }}">{{ $item->statusLabel() }}</span>
            @if (in_array($item->status, ['menunggu', 'dikembalikan'], true))
                <a class="btn sek kecil" href="{{ route('mahasiswa.surat.index', ['edit' => $item->id]) }}#form-surat">Ubah</a>
            @endif
        </div>
    </div>
    <div style="margin-top:10px;font-size:14px">
        @if ($item->judul)
            <div><b>Judul/Topik:</b> {{ $item->judul }}</div>
        @endif
        @if ($item->jenis !== 'Penelitian' && $item->tanggal_mulai)
            <div class="muted" style="margin-top:2px">Waktu: {{ $item->tanggal_mulai->translatedFormat('j M Y') }}@if($item->tanggal_selesai) – {{ $item->tanggal_selesai->translatedFormat('j M Y') }}@endif</div>
        @endif
    </div>
    @if ($item->status === 'menunggu')
        <div class="alert info" style="margin-top:12px;margin-bottom:0">Pengajuan sedang menunggu verifikasi admin untuk dicetak dan ditandatangani Dekan.</div>
    @elseif ($item->status === 'diproses')
        <div class="alert info" style="margin-top:12px;margin-bottom:0">Surat sedang diproses oleh admin untuk tanda tangan &amp; cap Dekan.@if($item->nomor_surat) (Nomor: {{ $item->nomor_surat }})@endif</div>
    @elseif ($item->status === 'dikembalikan')
        <div class="alert err" style="margin-top:12px;margin-bottom:0"><b>Catatan admin:</b> {{ $item->catatan_admin }}<br>Silakan perbaiki pengajuan pada formulir di bawah lalu kirim ulang.</div>
    @elseif ($item->status === 'selesai')
        <div class="alert ok" style="margin-top:12px;margin-bottom:0">
            <b>Surat Pengantar Resmi Telah Terbit</b>@if($item->nomor_surat) · Nomor: {{ $item->nomor_surat }}@endif
            <div style="margin-top:8px">
                <a class="btn kecil" href="{{ route('surat.unduh', $item) }}">Unduh Surat Resmi (TTD &amp; Cap Dekan)</a>
            </div>
        </div>
    @endif
</div>
@endforeach

<div class="card" id="form-surat">
    <div class="baris antara">
        <h1 style="margin:0 0 6px">{{ $s ? 'Ubah Pengajuan Surat Pengantar' : 'Ajukan Surat Pengantar (Penelitian / Magang)' }}</h1>
        @if ($s && $s->status === 'menunggu')
            <a class="btn sek kecil" href="{{ route('mahasiswa.surat.index') }}">Batal Ubah</a>
        @endif
    </div>
    <p class="muted" style="margin:0 0 16px">Surat pengantar akan dicetak oleh admin, ditandatangani dan dicap oleh Dekan, lalu dikirimkan ke akun Anda.</p>

    <form method="POST" action="{{ route('mahasiswa.surat.simpan') }}">
        @csrf
        @if ($s)<input type="hidden" name="surat_id" value="{{ $s->id }}">@endif

        <div class="grid2">
            <div>
                <label>Jenis Surat</label>
                <select name="jenis" id="jenis-surat-pengantar" onchange="toggleJudulSurat()" required>
                    @foreach (\App\Models\SuratPengantar::konfigJenis() as $val => $cfg)
                        <option value="{{ $val }}" data-judul="{{ $cfg['pakai_judul'] ? '1' : '0' }}" data-tanggal="{{ $cfg['pakai_tanggal'] ? '1' : '0' }}" @selected(old('jenis', $s?->jenis) === $val)>{{ $cfg['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label>Program Studi</label>
                @if ($user->prodi_id)
                    <input value="{{ $user->prodi?->nama }}" readonly style="background:#f1f5f9">
                @else
                    <select name="prodi_id" required>
                        <option value="">-- pilih prodi --</option>
                        @foreach ($prodis as $pr)<option value="{{ $pr->id }}" @selected(old('prodi_id', $s?->prodi_id) == $pr->id)>{{ $pr->nama }}</option>@endforeach
                    </select>
                @endif
            </div>
            <div>
                <label>Nama Lengkap</label>
                <input name="nama" value="{{ old('nama', $s?->nama ?? $user->name) }}" required>
            </div>
            <div>
                <label>NIM</label>
                <input name="nim" value="{{ old('nim', $s?->nim ?? $user->nim) }}" required>
            </div>
            <div>
                <label>Semester</label>
                <input type="number" name="semester" min="1" max="14" value="{{ old('semester', $s?->semester ?? 7) }}" required>
            </div>
            <div>
                <label>No. HP / WhatsApp</label>
                <input name="no_hp" value="{{ old('no_hp', $s?->no_hp ?? $user->no_hp) }}" placeholder="08xxxxxxxxxx">
            </div>
        </div>

        <div class="grid2" style="margin-top:4px">
            <div>
                <label>Kepada Yth. (Jabatan Penerima)</label>
                <input name="kepada" value="{{ old('kepada', $s?->kepada) }}" placeholder="Mis. Pimpinan / Kepala HRD" required>
            </div>
            <div>
                <label>Nama Instansi / Perusahaan / Tempat Penelitian</label>
                <input name="instansi" value="{{ old('instansi', $s?->instansi) }}" placeholder="Mis. PT Pusri Palembang / Dinas Kominfo" required>
            </div>
        </div>

        <label>Alamat Instansi / Perusahaan</label>
        <textarea name="alamat_instansi" rows="2" placeholder="Alamat lengkap instansi tujuan" required>{{ old('alamat_instansi', $s?->alamat_instansi) }}</textarea>

        <div id="wrap-judul-surat">
            <label>Judul/Topik Penelitian</label>
            <textarea id="input-judul-surat" name="judul" rows="2" placeholder="Tuliskan judul atau topik penelitian">{{ old('judul', $s?->judul) }}</textarea>
        </div>

        <div id="wrap-tanggal-surat" class="grid2">
            <div>
                <label>Tanggal Mulai (opsional)</label>
                <input id="input-tgl-mulai" type="date" name="tanggal_mulai" value="{{ old('tanggal_mulai', $s?->tanggal_mulai?->format('Y-m-d')) }}">
            </div>
            <div>
                <label>Tanggal Selesai (opsional)</label>
                <input id="input-tgl-selesai" type="date" name="tanggal_selesai" value="{{ old('tanggal_selesai', $s?->tanggal_selesai?->format('Y-m-d')) }}">
            </div>
        </div>

        <label>Keterangan Tambahan (opsional)</label>
        <textarea name="keterangan" rows="2" placeholder="Mis. anggota kelompok atau catatan khusus lainnya">{{ old('keterangan', $s?->keterangan) }}</textarea>

        <div style="margin-top:14px">
            <button>{{ $s ? 'Simpan & Kirim Ulang Pengajuan' : 'Kirim Pengajuan Surat' }}</button>
        </div>
    </form>
</div>
<script>
    function toggleJudulSurat() {
        const sel = document.getElementById('jenis-surat-pengantar');
        const opt = sel?.options[sel.selectedIndex];
        const pakaiJudul = opt ? opt.dataset.judul === '1' : sel?.value === 'Penelitian';
        const pakaiTanggal = opt ? opt.dataset.tanggal === '1' : sel?.value !== 'Penelitian';
        const wrap = document.getElementById('wrap-judul-surat');
        const inp = document.getElementById('input-judul-surat');
        const wrapTgl = document.getElementById('wrap-tanggal-surat');
        if (wrap) wrap.style.display = pakaiJudul ? 'block' : 'none';
        if (inp) inp.required = pakaiJudul;
        if (wrapTgl) wrapTgl.style.display = pakaiTanggal ? 'grid' : 'none';
    }
    toggleJudulSurat();
</script>
@endsection
