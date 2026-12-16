@extends('layouts.app')
@section('title', 'Atur jadwal')
@section('content')
<p><a href="{{ route('kaprodi.index') }}">&larr; Kembali</a></p>
<div class="card" style="max-width:640px">
    <h1>Atur jadwal ujian</h1>
    <dl class="data">
        <dt>Mahasiswa</dt><dd>{{ $p->nama }} ({{ $p->nim }})</dd>
        <dt>Program studi</dt><dd>{{ $p->prodi->nama }} · {{ $p->jenis }}</dd>
        <dt>{{ $p->pembimbing2 ? 'Pembimbing 1 (Ketua Penguji)' : 'Pembimbing (Ketua Penguji)' }}</dt><dd>{{ $p->pembimbing->nama }}@if($p->pembimbing->prodi) <span class="muted">({{ $p->pembimbing->prodi->nama }})</span>@endif</dd>
        @if ($p->pembimbing2)
            <dt>Pembimbing 2</dt><dd>{{ $p->pembimbing2->nama }}@if($p->pembimbing2->prodi) <span class="muted">({{ $p->pembimbing2->prodi->nama }})</span>@endif</dd>
        @endif
        <dt>Judul</dt><dd>{{ $p->judul }}</dd>
    </dl>
    <form method="POST" action="{{ route('kaprodi.jadwal.simpan', $p) }}">
        @csrf
        <label>Dosen penguji</label>
        <select name="dosen_penguji_id" required>
            <option value="">-- pilih --</option>
            @foreach ($dosens->groupBy(fn ($d) => $d->prodi?->nama ?? 'Lainnya') as $prodiNama => $items)
                <optgroup label="{{ $prodiNama }}">
                    @foreach ($items as $d)
                        <option value="{{ $d->id }}" @selected(old('dosen_penguji_id', $p->dosen_penguji_id) == $d->id)>{{ $d->nama }}@if($d->prodi) — {{ $d->prodi->nama }}@endif</option>
                    @endforeach
                </optgroup>
            @endforeach
        </select>
        <div class="grid2">
            <div><label>Tanggal</label><input type="date" name="tanggal_ujian" value="{{ old('tanggal_ujian', $p->tanggal_ujian?->format('Y-m-d')) }}" required></div>
            <div><label>Ruang</label><input name="ruang" value="{{ old('ruang', $p->ruang) }}" placeholder="mis. Lab Komputer Lt.2" required></div>
        </div>
        <div class="grid2">
            <div><label>Jam mulai</label><input type="time" name="jam_ujian" value="{{ old('jam_ujian', $p->jamUjianSingkat() ?? '08:30') }}" required></div>
            <div><label>Jam selesai</label><input type="time" name="jam_selesai" value="{{ old('jam_selesai', $p->jamSelesaiSingkat() ?? '09:00') }}" required></div>
        </div>
        <p class="muted">
            @if ($p->status === 'terjadwal')
                Jadwal ini sudah dipublish. Menyimpan perubahan akan langsung memperbarui jadwal dan mengirim ulang notifikasi ke mahasiswa &amp; admin.
            @else
                Jadwal disimpan sebagai <b>draf</b> terlebih dahulu (belum dipublish dan belum mengirim email) sampai Anda menekan <b>Finalkan &amp; Publish</b>. Sistem tetap menolak jadwal yang bentrok.
            @endif
        </p>
        <button>{{ $p->status === 'terjadwal' ? 'Simpan perubahan jadwal' : 'Simpan sebagai draf' }}</button>
    </form>
</div>
@endsection
