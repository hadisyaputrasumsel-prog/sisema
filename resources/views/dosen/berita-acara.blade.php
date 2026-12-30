@extends('layouts.app')
@section('title', 'Berita Acara Hasil Ujian')
@section('content')
@php $dariKaprodi = request('asal') === 'kaprodi'; @endphp
<p><a href="{{ $dariKaprodi ? route('kaprodi.index', ['tab' => 'terjadwal']) : route('dosen.index') }}">&larr; {{ $dariKaprodi ? 'Kembali ke Jadwal Ujian' : 'Kembali ke Dashboard Pembimbing' }}</a></p>
<div class="card" style="max-width:760px">
    <div class="baris antara" style="margin-bottom:8px">
        <h1 style="margin:0">Berita Acara Hasil Ujian Seminar</h1>
        <a class="btn sek kecil" target="_blank" href="{{ route('cetak.berita_acara', $p) }}">Cetak Draf BA &amp; Penilaian</a>
    </div>
    <dl class="data" style="margin-bottom:16px">
        <dt>Mahasiswa</dt><dd>{{ $p->nama }} ({{ $p->nim }})</dd>
        <dt>Program studi</dt><dd>{{ $p->prodi->nama }} · {{ $p->jenis }}</dd>
        <dt>Jadwal ujian</dt><dd>{{ $p->tanggal_ujian?->translatedFormat('l, j F Y') }} · {{ $p->waktuUjian() }} WIB · {{ $p->ruang }}</dd>
        <dt>Ketua Penguji</dt><dd>{{ $p->namaKetuaPenguji() }}</dd>
        @if ($p->penguji2 || \App\Models\Pendaftaran::butuhDuaPenguji($p->jenis))
            <dt>Dosen Penguji 1</dt><dd>{{ $p->penguji?->nama ?? '-' }}</dd>
            <dt>Dosen Penguji 2</dt><dd>{{ $p->penguji2?->nama ?? '-' }}</dd>
        @else
            <dt>Penguji</dt><dd>{{ $p->penguji?->nama ?? '-' }}</dd>
        @endif
    </dl>

    <form method="POST" action="{{ route('dosen.berita_acara.simpan', $p) }}" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="asal" value="{{ request('asal') }}">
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

        @php $scanList = $p->daftarScanBeritaAcara(); @endphp
        @if (! empty($scanList))
            <label>File Scan Terunggah</label>
            <div style="margin:6px 0 12px">
                @foreach ($scanList as $idx => $item)
                    <div class="baris antara" style="padding:8px 10px;border:1px solid var(--garis);border-radius:8px;margin-bottom:6px">
                        <div class="baris" style="gap:8px">
                            <b>{{ $idx + 1 }}. {{ $item['keterangan'] }}</b>
                            <a class="btn sek kecil" target="_blank" href="{{ route('berita_acara.scan', [$p, $idx]) }}">Lihat file</a>
                        </div>
                        <label style="margin:0;display:flex;align-items:center;gap:6px;font-weight:400;color:var(--merah)">
                            <input type="checkbox" name="hapus_lampiran[]" value="{{ $idx }}" style="width:auto"> Hapus
                        </label>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="baris antara" style="margin-top:14px">
            <label style="margin:0">Upload File Scan (PDF, JPG, PNG · maks. 10 MB per file)</label>
            <button type="button" class="sek kecil" onclick="tambahLampiran()">+ Tambah file lagi</button>
        </div>
        <datalist id="opsi-keterangan-ba">
            <option value="Berita Acara Hasil Ujian">
            <option value="Lembar Penilaian Ujian Seminar">
            <option value="Saran Perbaikan Laporan">
        </datalist>
        <div id="daftar-lampiran" style="margin-top:8px">
            <div class="grid2" style="padding:10px;border:1px solid var(--garis);border-radius:8px;margin-bottom:8px;align-items:end">
                <div>
                    <label style="margin-top:0">Keterangan File</label>
                    <input name="lampiran_keterangan[]" list="opsi-keterangan-ba" placeholder="mis. Berita Acara Hasil Ujian" value="{{ empty($scanList) ? 'Berita Acara Hasil Ujian' : '' }}">
                </div>
                <div>
                    <label style="margin-top:0">Pilih File Scan</label>
                    <input type="file" name="lampiran_file[]" accept=".pdf,.jpg,.jpeg,.png" @required(empty($scanList))>
                </div>
            </div>
        </div>

        <div class="baris" style="margin-top:16px">
            <button>Simpan Berita Acara</button>
            <a class="btn sek" href="{{ $dariKaprodi ? route('kaprodi.index', ['tab' => 'terjadwal']) : route('dosen.index') }}">Batal</a>
        </div>
    </form>
</div>
<script>
    function tambahLampiran() {
        const wrap = document.getElementById('daftar-lampiran');
        const row = document.createElement('div');
        row.className = 'grid2';
        row.style.cssText = 'padding:10px;border:1px solid var(--garis);border-radius:8px;margin-bottom:8px;align-items:end';
        row.innerHTML = `
            <div>
                <label style="margin-top:0">Keterangan File</label>
                <input name="lampiran_keterangan[]" list="opsi-keterangan-ba" placeholder="mis. Lembar Penilaian / Saran Perbaikan">
            </div>
            <div>
                <label style="margin-top:0">Pilih File Scan</label>
                <input type="file" name="lampiran_file[]" accept=".pdf,.jpg,.jpeg,.png">
            </div>
        `;
        wrap.appendChild(row);
    }
</script>
@endsection
