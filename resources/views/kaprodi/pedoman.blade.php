@extends('layouts.app')
@section('title', 'Pedoman seminar')
@section('content')
<div class="card">
    <div class="baris antara">
        <div>
            <h1 style="margin:0">Pedoman Seminar @if(auth()->user()->prodi)<span class="muted">· {{ auth()->user()->prodi->nama }}</span>@endif</h1>
            <p class="muted" style="margin:4px 0 0">Unggah pedoman atau template (PDF, Word, Excel, PPT, ZIP · maks. 20 MB) agar dapat diunduh langsung oleh mahasiswa program studi Anda.</p>
        </div>
        <button type="button" class="kecil" onclick="document.getElementById('modal-unggah-pedoman').style.display='flex'">+ Unggah Pedoman</button>
    </div>

    <div id="modal-unggah-pedoman" style="display:{{ $errors->any() ? 'flex' : 'none' }};position:fixed;inset:0;z-index:9999;background:rgba(15,23,42,.55);align-items:center;justify-content:center;padding:16px" onclick="if(event.target===this)this.style.display='none'">
        <form method="POST" action="{{ route('kaprodi.pedoman.tambah') }}" enctype="multipart/form-data" style="background:#fff;border-radius:14px;max-width:560px;width:100%;padding:22px;box-shadow:0 20px 45px rgba(15,23,42,.25);border-top:4px solid var(--biru);text-align:left">
            @csrf
            <div class="baris antara" style="margin-bottom:10px">
                <h2 style="margin:0;font-size:18px">Unggah Pedoman Baru</h2>
                <button type="button" class="sek kecil" onclick="document.getElementById('modal-unggah-pedoman').style.display='none'">Tutup</button>
            </div>
            <div style="margin-bottom:10px">
                <label for="judul" style="margin-top:0">Judul Pedoman</label>
                <input id="judul" name="judul" value="{{ old('judul') }}" placeholder="mis. Pedoman Penulisan Proposal Skripsi 2026" required>
            </div>
            <div style="margin-bottom:10px">
                <label for="file">File Pedoman (maks. 20 MB)</label>
                <input id="file" type="file" name="file" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.zip" required>
            </div>
            <div style="margin-bottom:16px">
                <label for="keterangan">Informasi / Keterangan (opsional)</label>
                <textarea id="keterangan" name="keterangan" placeholder="mis. Wajib digunakan untuk pendaftaran periode 2026/2027 Ganjil">{{ old('keterangan') }}</textarea>
            </div>
            <div class="baris" style="justify-content:flex-end;gap:8px">
                <button type="button" class="sek kecil" onclick="document.getElementById('modal-unggah-pedoman').style.display='none'">Batal</button>
                <button class="kecil">Unggah pedoman</button>
            </div>
        </form>
    </div>

    @if ($list->isEmpty())
        <p class="muted" style="margin-top:16px">Belum ada pedoman yang diunggah.</p>
    @else
        <div class="table-wrap" style="margin-top:16px">
        <table>
            <tr>
                <th>Judul &amp; Keterangan</th>
                <th>Nama File</th>
                <th>Tanggal Unggah</th>
                <th style="width:140px">Aksi</th>
            </tr>
            @foreach ($list as $pd)
                <tr>
                    <td style="max-width:340px;white-space:normal">
                        <b>{{ $pd->judul }}</b>
                        @if ($pd->keterangan)
                            <div class="muted" style="margin-top:3px">{{ $pd->keterangan }}</div>
                        @endif
                    </td>
                    <td>{{ $pd->nama_file }}</td>
                    <td>{{ $pd->created_at->translatedFormat('j M Y H:i') }}</td>
                    <td style="white-space:nowrap">
                        <div class="baris" style="gap:6px">
                            <a class="btn sek kecil" href="{{ route('pedoman.unduh', $pd) }}">Unduh</a>
                            <form method="POST" action="{{ route('kaprodi.pedoman.hapus', $pd) }}" onsubmit="return confirm('Hapus pedoman {{ $pd->judul }}?')">
                                @csrf @method('DELETE')
                                <button class="merah kecil">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @endforeach
        </table>
        </div>
    @endif
</div>
@endsection
