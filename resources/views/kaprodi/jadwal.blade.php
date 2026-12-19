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
        @php
            $ruanganGrup = \App\Models\Setting::ruangan();
            $semuaRuangan = collect($ruanganGrup)->flatten()->all();
            $ruangAktif = old('ruang', $p->ruang);
            $ruangCustom = $ruangAktif && ! in_array($ruangAktif, $semuaRuangan, true);
        @endphp
        <div class="grid2">
            <div><label>Tanggal</label><input type="date" name="tanggal_ujian" value="{{ old('tanggal_ujian', $p->tanggal_ujian?->format('Y-m-d') ?? $tanggalDefault ?? '') }}" required></div>
            <div>
                <label>Ruang</label>
                <select id="ruang-select" name="ruang" onchange="toggleRuangManual()" required>
                    <option value="">-- pilih ruangan --</option>
                    @foreach ($ruanganGrup as $kampus => $daftar)
                        <optgroup label="{{ $kampus }}">
                            @foreach ($daftar as $r)
                                <option value="{{ $r }}" @selected($ruangAktif === $r)>{{ $r }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                    <option value="__lainnya__" @selected($ruangCustom)>-- Ketik ruang lainnya --</option>
                </select>
                <input id="ruang-manual" value="{{ $ruangCustom ? $ruangAktif : '' }}" placeholder="Ketik nama ruangan" style="display:none;margin-top:6px">
            </div>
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
<script>
    function toggleRuangManual() {
        const sel = document.getElementById('ruang-select');
        const manual = document.getElementById('ruang-manual');
        if (!sel || !manual) return;
        const isManual = sel.value === '__lainnya__';
        manual.style.display = isManual ? 'block' : 'none';
        manual.required = isManual;
        if (isManual) {
            sel.removeAttribute('name');
            manual.setAttribute('name', 'ruang');
        } else {
            manual.removeAttribute('name');
            sel.setAttribute('name', 'ruang');
        }
    }
    toggleRuangManual();
</script>
@endsection
