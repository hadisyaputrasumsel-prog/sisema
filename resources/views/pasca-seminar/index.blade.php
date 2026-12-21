@extends('layouts.app')
@section('title', 'Dokumen Pasca-Seminar & Kelengkapan')
@section('content')
<p><a href="{{ $backUrl }}">&larr; Kembali</a></p>

<div class="card">
    <div class="baris antara">
        <div>
            <h1 style="margin:0">Dokumen Pasca-Seminar &amp; Kelengkapan</h1>
            <div class="muted">{{ $p->nama }} ({{ $p->nim }}) · {{ $p->prodi->nama }} · {{ $p->jenis }}</div>
        </div>
        <span class="badge b-hijau">Terjadwal</span>
    </div>
    <dl class="data" style="margin-top:14px">
        <dt>Judul</dt><dd>{{ $p->judul }}</dd>
        <dt>Jadwal ujian</dt><dd>{{ $p->tanggal_ujian?->translatedFormat('l, j F Y') }} · {{ $p->waktuUjian() }} WIB · {{ $p->ruang }}</dd>
        <dt>Pembimbing</dt>
        <dd>
            {{ $p->pembimbing?->nama ?? '-' }}
            @if ($p->pembimbing2) · Pembimbing 2: {{ $p->pembimbing2->nama }} @endif
        </dd>
        <dt>Penguji</dt><dd>Ketua: {{ $p->namaKetuaPenguji() }} · Penguji: {{ $p->penguji?->nama ?? '-' }}</dd>
        @if ($p->hasil_status)
            <dt>Berita acara</dt>
            <dd>
                <span class="badge b-hijau">Nilai {{ $p->hasil_nilai }}@if($p->nilai_angka) ({{ $p->nilai_angka }})@endif</span>
                {{ $p->hasil_status }}
            </dd>
        @endif
    </dl>
</div>

<div class="card" style="border-left:4px solid var(--biru)">
    <div class="baris antara" style="margin-bottom:10px">
        <div>
            <h2 style="margin:0">1. Dokumen dari Kaprodi / Pembimbing / Penguji</h2>
            <div class="muted">Contoh: Lembar Perbaikan, Catatan Revisi, Lembar Pengesahan, atau dokumen hasil seminar lainnya.</div>
        </div>
        <span class="badge b-biru">{{ $dokumenPetugas->count() }} file</span>
    </div>

    @if ($dokumenPetugas->isEmpty())
        <div class="alert info" style="margin-bottom:12px">Belum ada dokumen yang diunggah oleh Kaprodi atau Pembimbing.</div>
    @else
        <div class="table-wrap" style="margin-bottom:14px">
            <table>
                <tr>
                    <th>Dokumen</th>
                    <th>Diunggah oleh</th>
                    <th>Tanggal</th>
                    <th style="width:160px">Aksi</th>
                </tr>
                @foreach ($dokumenPetugas as $dok)
                <tr>
                    <td style="white-space:normal">
                        <b>{{ $dok->judul_dokumen }}</b>
                        <div class="muted" style="font-size:12px">{{ $dok->nama_file }}</div>
                        @if ($dok->catatan)
                            <div style="margin-top:4px;font-size:13px">{{ $dok->catatan }}</div>
                        @endif
                    </td>
                    <td>
                        <b>{{ $dok->pengunggah?->name ?? '-' }}</b>
                        <div><span class="badge b-biru">{{ $dok->labelPeran() }}</span></div>
                    </td>
                    <td class="muted" style="white-space:nowrap">{{ $dok->created_at->translatedFormat('j M Y H:i') }}</td>
                    <td>
                        <div class="baris" style="gap:6px">
                            <a class="btn sek kecil" target="_blank" href="{{ route('pasca_seminar.unduh', $dok) }}">Unduh / Lihat</a>
                            @if ($dok->user_id === auth()->id() || $isKaprodiOrAdmin)
                                <form method="POST" action="{{ route('pasca_seminar.hapus', $dok) }}" onsubmit="return confirm('Hapus dokumen {{ $dok->judul_dokumen }}?')">
                                    @csrf @method('DELETE')
                                    <button class="merah kecil">Hapus</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
                @endforeach
            </table>
        </div>
    @endif

    @if ($bisaUploadPetugas)
        <form method="POST" action="{{ route('pasca_seminar.simpan', $p) }}" enctype="multipart/form-data" style="padding:14px;border:1px dashed var(--garis);border-radius:10px;background:#f8fafc">
            @csrf
            <h3 style="margin:0 0 10px;font-size:15px">Upload Dokumen (Kaprodi / Pembimbing / Penguji)</h3>
            <datalist id="opsi-dokumen-petugas">
                <option value="Lembar Perbaikan">
                <option value="Catatan Revisi Seminar">
                <option value="Lembar Pengesahan">
                <option value="Berita Acara / Penilaian Tambahan">
            </datalist>
            <div class="grid2">
                <div>
                    <label for="judul_dokumen_petugas" style="margin-top:0">Nama / Jenis Dokumen</label>
                    <input id="judul_dokumen_petugas" name="judul_dokumen" list="opsi-dokumen-petugas" placeholder="mis. Lembar Perbaikan" value="{{ old('judul_dokumen') }}" required>
                </div>
                <div>
                    <label for="file_petugas" style="margin-top:0">File (PDF, JPG, PNG, DOC/DOCX · maks. 10 MB)</label>
                    <input id="file_petugas" type="file" name="file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" required>
                </div>
            </div>
            <label for="catatan_petugas">Catatan untuk Mahasiswa (opsional)</label>
            <textarea id="catatan_petugas" name="catatan" rows="2" placeholder="mis. Mohon perbaiki Bab II sesuai catatan pada lembar perbaikan.">{{ old('catatan') }}</textarea>
            <div style="margin-top:12px">
                <button>Upload Dokumen</button>
            </div>
        </form>
    @endif
</div>

<div class="card" style="border-left:4px solid var(--hijau)">
    <div class="baris antara" style="margin-bottom:10px">
        <div>
            <h2 style="margin:0">2. Kelengkapan Dokumen dari Mahasiswa</h2>
            <div class="muted">Dokumen perbaikan / kelengkapan pasca-seminar yang diunggah oleh mahasiswa.</div>
        </div>
        <span class="badge b-hijau">{{ $dokumenMahasiswa->count() }} file</span>
    </div>

    @if ($dokumenMahasiswa->isEmpty())
        <div class="alert info" style="margin-bottom:12px">Mahasiswa belum mengunggah dokumen kelengkapan pasca-seminar.</div>
    @else
        <div class="table-wrap" style="margin-bottom:14px">
            <table>
                <tr>
                    <th>Dokumen</th>
                    <th>Tanggal Unggah</th>
                    <th style="width:160px">Aksi</th>
                </tr>
                @foreach ($dokumenMahasiswa as $dok)
                <tr>
                    <td style="white-space:normal">
                        <b>{{ $dok->judul_dokumen }}</b>
                        <div class="muted" style="font-size:12px">{{ $dok->nama_file }}</div>
                        @if ($dok->catatan)
                            <div style="margin-top:4px;font-size:13px">{{ $dok->catatan }}</div>
                        @endif
                    </td>
                    <td class="muted" style="white-space:nowrap">{{ $dok->created_at->translatedFormat('j M Y H:i') }}</td>
                    <td>
                        <div class="baris" style="gap:6px">
                            <a class="btn sek kecil" target="_blank" href="{{ route('pasca_seminar.unduh', $dok) }}">Unduh / Lihat</a>
                            @if ($dok->user_id === auth()->id() || $isKaprodiOrAdmin)
                                <form method="POST" action="{{ route('pasca_seminar.hapus', $dok) }}" onsubmit="return confirm('Hapus dokumen {{ $dok->judul_dokumen }}?')">
                                    @csrf @method('DELETE')
                                    <button class="merah kecil">Hapus</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
                @endforeach
            </table>
        </div>
    @endif

    @if ($bisaUploadMahasiswa)
        <form method="POST" action="{{ route('pasca_seminar.simpan', $p) }}" enctype="multipart/form-data" style="padding:14px;border:1px dashed var(--garis);border-radius:10px;background:#f8fafc">
            @csrf
            <h3 style="margin:0 0 10px;font-size:15px">Upload Kelengkapan Seminar Anda</h3>
            <datalist id="opsi-dokumen-mhs">
                <option value="Laporan Hasil Perbaikan (Revisi Final)">
                <option value="Lembar Perbaikan (Sudah Ditandatangani)">
                <option value="Lembar Pengesahan">
                <option value="Bukti Penyerahan / Jilid Laporan">
            </datalist>
            <div class="grid2">
                <div>
                    <label for="judul_dokumen_mhs" style="margin-top:0">Nama / Jenis Kelengkapan</label>
                    <input id="judul_dokumen_mhs" name="judul_dokumen" list="opsi-dokumen-mhs" placeholder="mis. Laporan Hasil Perbaikan (Revisi Final)" value="{{ old('judul_dokumen') }}" required>
                </div>
                <div>
                    <label for="file_mhs" style="margin-top:0">File (PDF, JPG, PNG, DOC/DOCX · maks. 10 MB)</label>
                    <input id="file_mhs" type="file" name="file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" required>
                </div>
            </div>
            <label for="catatan_mhs">Keterangan / Catatan (opsional)</label>
            <textarea id="catatan_mhs" name="catatan" rows="2" placeholder="mis. Sudah diperbaiki sesuai arahan dosen pembimbing dan penguji.">{{ old('catatan') }}</textarea>
            <div style="margin-top:12px">
                <button>Upload Kelengkapan</button>
            </div>
        </form>
    @endif
</div>
@endsection
