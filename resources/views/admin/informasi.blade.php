@extends('layouts.app')
@section('title', 'Tanggal penting')
@section('content')
<div class="card">
    <h1>Informasi &amp; Tanggal Penting</h1>
    <p class="muted">Tambahkan tanggal penting untuk program studi tertentu atau untuk semua prodi.</p>

    <form method="POST" action="{{ route('admin.informasi.tambah') }}" style="margin-bottom:20px">
        @csrf
        <div class="grid2">
            <div>
                <label for="prodi_id">Program studi</label>
                <select id="prodi_id" name="prodi_id">
                    <option value="">Semua Program Studi</option>
                    @foreach ($prodis as $id => $nama)
                        <option value="{{ $id }}" @selected(old('prodi_id') == $id)>{{ $nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="tanggal">Tanggal / Jadwal</label>
                <input id="tanggal" name="tanggal" value="{{ old('tanggal') }}" placeholder="mis. 15 – 22 Desember 2026" required>
            </div>
            <div>
                <label for="judul">Kegiatan / Informasi</label>
                <input id="judul" name="judul" value="{{ old('judul') }}" placeholder="mis. Batas akhir pendaftaran seminar KKL" required>
            </div>
            <div>
                <label for="keterangan">Keterangan (opsional)</label>
                <input id="keterangan" name="keterangan" value="{{ old('keterangan') }}" placeholder="mis. Berkas wajib diunggah sebelum pukul 16.00 WIB">
            </div>
        </div>
        <div style="margin-top:12px">
            <button>Tambah tanggal penting</button>
        </div>
    </form>

    @if (empty($items))
        <p class="muted">Belum ada informasi tanggal penting.</p>
    @else
        <table>
            <tr>
                <th>Program studi</th>
                <th style="width:190px">Tanggal</th>
                <th>Kegiatan / Informasi</th>
                <th>Keterangan</th>
                <th style="width:90px"></th>
            </tr>
            @foreach ($items as $i => $item)
                <tr>
                    <td>
                        @if (! empty($item['prodi_id']) && isset($prodis[$item['prodi_id']]))
                            <span class="badge b-biru">{{ $prodis[$item['prodi_id']] }}</span>
                        @else
                            <span class="badge b-abu">Semua Prodi</span>
                        @endif
                    </td>
                    <td><b>{{ $item['tanggal'] }}</b></td>
                    <td>{{ $item['judul'] }}</td>
                    <td class="muted">{{ $item['keterangan'] ?: '-' }}</td>
                    <td>
                        <form method="POST" action="{{ route('admin.informasi.hapus', $i) }}" onsubmit="return confirm('Hapus informasi ini?')">
                            @csrf @method('DELETE')
                            <button class="merah kecil">Hapus</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </table>
    @endif
</div>
@endsection
