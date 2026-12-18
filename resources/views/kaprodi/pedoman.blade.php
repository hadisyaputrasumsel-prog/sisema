@extends('layouts.app')
@section('title', 'Pedoman seminar')
@section('content')
<div class="card">
    <h1>Pedoman Seminar @if(auth()->user()->prodi)<span class="muted">· {{ auth()->user()->prodi->nama }}</span>@endif</h1>
    <p class="muted">Unggah pedoman atau template (PDF, Word, Excel, PPT, ZIP · maks. 20 MB) agar dapat diunduh langsung oleh mahasiswa program studi Anda.</p>

    <form method="POST" action="{{ route('kaprodi.pedoman.tambah') }}" enctype="multipart/form-data" style="margin-bottom:20px">
        @csrf
        <div class="grid2">
            <div>
                <label for="judul">Judul Pedoman</label>
                <input id="judul" name="judul" value="{{ old('judul') }}" placeholder="mis. Pedoman Penulisan Proposal Skripsi 2026" required>
            </div>
            <div>
                <label for="file">File Pedoman (maks. 20 MB)</label>
                <input id="file" type="file" name="file" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.zip" required>
            </div>
        </div>
        <label for="keterangan">Informasi / Keterangan (opsional)</label>
        <textarea id="keterangan" name="keterangan" placeholder="mis. Wajib digunakan untuk pendaftaran periode 2026/2027 Ganjil">{{ old('keterangan') }}</textarea>
        <div style="margin-top:12px">
            <button>Unggah pedoman</button>
        </div>
    </form>

    @if ($list->isEmpty())
        <p class="muted">Belum ada pedoman yang diunggah.</p>
    @else
        <div class="table-wrap">
        <table>
            <tr>
                <th>Judul &amp; Keterangan</th>
                <th>Nama File</th>
                <th>Tanggal Unggah</th>
                <th>Aksi</th>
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
