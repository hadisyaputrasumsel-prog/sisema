@extends('layouts.app')
@section('title', 'Berita Acara Hasil Ujian')
@section('content')
<p><a href="{{ route('dosen.index') }}">&larr; Kembali ke Dashboard Pembimbing</a></p>
<div class="card" style="max-width:720px">
    <h1>Berita Acara Hasil Ujian Seminar</h1>
    <dl class="data" style="margin-bottom:16px">
        <dt>Mahasiswa</dt><dd>{{ $p->nama }} ({{ $p->nim }})</dd>
        <dt>Program studi</dt><dd>{{ $p->prodi->nama }} · {{ $p->jenis }}</dd>
        <dt>Jadwal ujian</dt><dd>{{ $p->tanggal_ujian?->translatedFormat('l, j F Y') }} · {{ $p->waktuUjian() }} WIB · {{ $p->ruang }}</dd>
        <dt>Ketua Penguji</dt><dd>{{ $p->namaKetuaPenguji() }}</dd>
        <dt>Penguji</dt><dd>{{ $p->penguji?->nama ?? '-' }}</dd>
    </dl>

    <form method="POST" action="{{ route('dosen.berita_acara.simpan', $p) }}" enctype="multipart/form-data">
        @csrf
        <div class="grid2">
            <div>
                <label for="tanggal_berita_acara">Tanggal, Bulan, Tahun Ujian</label>
                <input id="tanggal_berita_acara" type="date" name="tanggal_berita_acara" value="{{ old('tanggal_berita_acara', ($p->tanggal_berita_acara ?? $p->tanggal_ujian)?->format('Y-m-d')) }}" required>
            </div>
            <div>
                <label for="hasil_nilai">Hasil Nilai (Huruf)</label>
                <select id="hasil_nilai" name="hasil_nilai" required>
                    <option value="">-- pilih nilai --</option>
                    @foreach (\App\Models\Pendaftaran::HASIL_NILAI as $n)
                        <option value="{{ $n }}" @selected(old('hasil_nilai', $p->hasil_nilai) === $n)>{{ $n }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <label for="hasil_status">Dinyatakan</label>
        <select id="hasil_status" name="hasil_status" required>
            <option value="">-- pilih hasil --</option>
            @foreach (\App\Models\Pendaftaran::HASIL_STATUS as $st)
                <option value="{{ $st }}" @selected(old('hasil_status', $p->hasil_status) === $st)>{{ $st }}</option>
            @endforeach
        </select>

        <label for="nilai_angka">Nilai Angka (opsional, mis. 86.30)</label>
        <input id="nilai_angka" type="number" step="0.01" min="0" max="100" name="nilai_angka" value="{{ old('nilai_angka', $p->nilai_angka) }}" placeholder="mis. 86.30">

        <label for="judul">Judul Laporan</label>
        <textarea id="judul" name="judul" required>{{ old('judul', $p->judul) }}</textarea>

        <label for="berita_acara_file">Upload File Scan Berita Acara &amp; Penilaian (PDF, JPG, PNG · maks. 10 MB)</label>
        @if ($p->berita_acara_file)
            <div style="margin:6px 0 8px">
                <a class="btn sek kecil" target="_blank" href="{{ route('berita_acara.scan', $p) }}">Lihat file scan terunggah</a>
            </div>
        @endif
        <input id="berita_acara_file" type="file" name="berita_acara_file" accept=".pdf,.jpg,.jpeg,.png" @required(! $p->berita_acara_file)>

        <div class="baris" style="margin-top:16px">
            <button>Simpan Berita Acara</button>
            <a class="btn sek" href="{{ route('dosen.index') }}">Batal</a>
        </div>
    </form>
</div>
@endsection
