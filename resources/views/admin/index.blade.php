@extends('layouts.app')
@section('title', 'Verifikasi berkas')
@section('content')
<div class="card">
    <div class="baris antara">
        <div>
            <b>Konfigurasi Periode Aktif:</b> <span class="badge b-biru">{{ $periodeAktif }}</span>
            <div class="muted">Semua pendaftaran baru mahasiswa otomatis tercatat pada periode ini.</div>
        </div>
        <form method="POST" action="{{ route('admin.periode.simpan') }}" class="baris">
            @csrf
            @php
                $opsiPeriode = collect([
                    '2025/2026 Ganjil',
                    '2025/2026 Genap',
                    '2026/2027 Ganjil',
                    '2026/2027 Genap',
                    '2027/2028 Ganjil',
                    '2027/2028 Genap',
                    '2028/2029 Ganjil',
                    '2028/2029 Genap',
                ]);
                if (! $opsiPeriode->contains($periodeAktif)) {
                    $opsiPeriode = $opsiPeriode->prepend($periodeAktif);
                }
            @endphp
            <select name="periode_aktif" style="width:210px" required>
                @foreach ($opsiPeriode as $opsi)
                    <option value="{{ $opsi }}" @selected(old('periode_aktif', $periodeAktif) === $opsi)>{{ $opsi }}</option>
                @endforeach
            </select>
            <button class="kecil">Simpan periode</button>
        </form>
    </div>
</div>
<div class="card">
    <div class="baris antara">
        <h1 style="margin:0">Verifikasi berkas pendaftaran Seminar @if(!empty($prodiAdminLabel))<span class="muted">· {{ $prodiAdminLabel }}</span>@endif</h1>
        <div class="baris" style="gap:8px">
            <a class="btn sek kecil" href="{{ route('admin.export_seminar', ['status' => $status, 'periode' => $periode, 'prodi_id' => $prodiId, 'jenis' => $jenis, 'cari' => request('cari')]) }}">Export Excel (CSV)</a>
            <button type="button" class="sek kecil" onclick="document.getElementById('modal-jenis-seminar').style.display='flex'">Kelola Jenis Seminar</button>
        </div>
    </div>
    <form method="GET" class="baris" style="margin-top:12px;padding:10px 12px;background:#f8fafc;border:1px solid var(--garis);border-radius:10px;gap:8px">
        <input type="hidden" name="status" value="{{ $status }}">
        @if (empty($terkunciProdi))
        <select name="prodi_id" onchange="this.form.submit()" style="width:auto">
            <option value="">Semua prodi</option>
            @foreach ($prodis as $pr)<option value="{{ $pr->id }}" @selected((string) $prodiId === (string) $pr->id)>{{ $pr->nama }}</option>@endforeach
        </select>
        @endif
        <select name="jenis" onchange="this.form.submit()" style="width:auto">
            <option value="">Semua jenis</option>
            @foreach ($jenisList as $jn)<option value="{{ $jn }}" @selected($jenis === $jn)>{{ $jn }}</option>@endforeach
        </select>
        <select name="periode" onchange="this.form.submit()" style="width:auto">
            <option value="">Semua periode</option>
            @foreach ($periodes as $pr)<option value="{{ $pr }}" @selected($periode === $pr)>{{ $pr }}</option>@endforeach
        </select>
        <input name="cari" value="{{ request('cari') }}" placeholder="Cari nama / NIM" style="flex:1;min-width:180px">
        <button class="sek kecil">Cari</button>
    </form>
    <div class="tabs" style="margin-top:14px">
        @foreach (['menunggu' => 'Menunggu', 'dikembalikan' => 'Dikembalikan', 'terverifikasi' => 'Terverifikasi', 'terjadwal' => 'Terjadwal', 'semua' => 'Semua'] as $k => $t)
            <a href="{{ route('admin.index', ['status' => $k, 'periode' => $periode, 'prodi_id' => $prodiId, 'jenis' => $jenis]) }}" @class(['aktif' => $status === $k])>{{ $t }} ({{ $k === 'semua' ? $jumlah->sum() : ($jumlah[$k] ?? 0) }})</a>
        @endforeach
    </div>
    @if ($status === 'terjadwal')
        <div class="baris" style="margin-bottom:12px">
            <a href="{{ route('admin.index', ['status' => 'terjadwal', 'periode' => $periode, 'prodi_id' => $prodiId, 'jenis' => $jenis]) }}" class="btn {{ $ba === '' ? '' : 'sek' }} kecil">Semua</a>
            <a href="{{ route('admin.index', ['status' => 'terjadwal', 'periode' => $periode, 'prodi_id' => $prodiId, 'jenis' => $jenis, 'ba' => 'sudah']) }}" class="btn {{ $ba === 'sudah' ? '' : 'sek' }} kecil">Sudah Berita Acara</a>
            <a href="{{ route('admin.index', ['status' => 'terjadwal', 'periode' => $periode, 'prodi_id' => $prodiId, 'jenis' => $jenis, 'ba' => 'belum']) }}" class="btn {{ $ba === 'belum' ? '' : 'sek' }} kecil">Belum Berita Acara</a>
        </div>
    @endif
    @if ($list->isEmpty())
        <p class="muted">Belum ada data.</p>
    @else
    @php $tampilBa = in_array($status, ['terjadwal', 'semua'], true); @endphp
    <div class="table-wrap">
    <table>
        <tr>
            <th>Mahasiswa</th>
            <th>Jenis &amp; Periode</th>
            <th>Judul</th>
            <th>Berkas &amp; Status</th>
            @if ($tampilBa)<th>Berita Acara</th>@endif
            <th style="width:128px">Aksi</th>
        </tr>
        @foreach ($list as $p)
        <tr>
            <td>
                <b>{{ $p->nama }}</b>
                <div class="muted" style="margin-top:2px">{{ $p->nim }} · {{ $p->prodi->nama }} · smt {{ $p->semester }}</div>
            </td>
            <td style="white-space:nowrap">
                <b>{{ $p->jenis }}</b>
                <div class="muted" style="margin-top:2px">{{ $p->periode }}</div>
            </td>
            <td style="min-width:160px;max-width:260px">{{ $p->judul }}</td>
            <td style="white-space:nowrap">
                @php $statusAdmin = ($p->status === 'terjadwal' && ! $p->dokumen_jadwal) ? 'terverifikasi' : $p->status; @endphp
                <div>@include('partials.status', ['statusOverride' => $statusAdmin])</div>
                <div class="muted" style="margin-top:4px">{{ count(array_filter($p->berkas ?? [])) }}/{{ count(\App\Models\Pendaftaran::berkasUnggahUntuk($p->jenis)) }} file</div>
            </td>
            @if ($tampilBa)
                <td>
                    @if ($p->hasil_status)
                        <span class="badge b-hijau">Sudah · Nilai {{ $p->hasil_nilai }}</span>
                        <div class="muted" style="margin-top:4px">{{ $p->hasil_status }}<br>Oleh: {{ $p->beritaAcaraOleh?->name ?? '-' }}</div>
                        @php $scans = $p->daftarScanBeritaAcara(); @endphp
                        @if (! empty($scans))
                            <div class="baris" style="gap:4px;margin-top:4px">
                                @foreach ($scans as $idx => $scan)
                                    <a class="btn sek kecil" target="_blank" href="{{ route('berita_acara.scan', [$p, $idx]) }}">{{ $scan['keterangan'] }}</a>
                                @endforeach
                            </div>
                        @endif
                    @elseif ($p->status === 'terjadwal')
                        <span class="badge b-kuning">Belum diisi</span>
                    @else
                        <span class="muted">-</span>
                    @endif
                </td>
            @endif
            <td>
                <div style="display:flex;flex-direction:column;gap:6px">
                    <a class="btn kecil" style="text-align:center" href="{{ route('admin.show', $p) }}">{{ in_array($p->status, ['menunggu','dikembalikan']) ? 'Checklist' : 'Lihat' }}</a>
                    <a class="btn sek kecil" style="text-align:center" target="_blank" href="{{ route('cetak.checklist', $p) }}">Cetak formulir</a>
                </div>
            </td>
        </tr>
        @endforeach
    </table>
    </div>
    <div class="pagination baris">@if ($list->previousPageUrl())<a class="btn sek kecil" href="{{ $list->previousPageUrl() }}">&laquo; Sebelumnya</a>@endif @if ($list->nextPageUrl())<a class="btn sek kecil" href="{{ $list->nextPageUrl() }}">Berikutnya &raquo;</a>@endif</div>
    @endif
</div>

@php $konfigJenisSeminar = \App\Models\Pendaftaran::konfigJenis(); @endphp
<div id="modal-jenis-seminar" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(15,23,42,.55);align-items:center;justify-content:center;padding:16px" onclick="if(event.target===this)this.style.display='none'">
    <div style="background:#fff;border-radius:14px;max-width:680px;width:100%;max-height:90vh;overflow-y:auto;padding:22px;box-shadow:0 20px 45px rgba(15,23,42,.25);border-top:4px solid var(--biru);text-align:left">
        <div class="baris antara" style="margin-bottom:10px">
            <h3 style="margin:0;font-size:17px">Kelola Jenis Pendaftaran Seminar</h3>
            <button type="button" class="sek kecil" onclick="document.getElementById('modal-jenis-seminar').style.display='none'">Tutup</button>
        </div>
        <p class="muted" style="margin:0 0 14px;font-size:13px">Admin dapat menambah, mengubah, atau menghapus jenis pendaftaran seminar beserta ketentuan 2 pembimbing &amp; berkas unggahan mahasiswa (1 baris = 1 berkas).</p>

        @foreach ($konfigJenisSeminar as $namaJenis => $cfg)
            <div style="border:1px solid #e2e8f0;border-radius:10px;padding:12px;margin-bottom:10px;background:#f8fafc">
                <form method="POST" action="{{ route('admin.jenis_seminar.ubah') }}">
                    @csrf @method('PATCH')
                    <input type="hidden" name="nama_lama" value="{{ $namaJenis }}">
                    <div class="grid2" style="align-items:end">
                        <div>
                            <label style="margin-top:0">Nama Jenis Seminar</label>
                            <input name="nama" value="{{ $cfg['nama'] }}" required>
                        </div>
                        <div style="padding-bottom:8px">
                            <label style="margin:0;display:inline-flex;align-items:center;gap:6px;font-weight:500">
                                <input type="checkbox" name="dua_pembimbing" value="1" @checked($cfg['dua_pembimbing']) style="width:auto"> Wajib 2 Dosen Pembimbing
                            </label>
                        </div>
                    </div>
                    <label>Daftar Berkas Unggahan (1 baris = 1 dokumen)</label>
                    <textarea name="berkas_unggah_teks" rows="2">{{ implode("\n", $cfg['berkas_unggah'] ?? []) }}</textarea>
                    <div class="baris antara" style="margin-top:10px">
                        <button class="kecil">Simpan</button>
                    </div>
                </form>
                @if (count($konfigJenisSeminar) > 1)
                    <form method="POST" action="{{ route('admin.jenis_seminar.hapus') }}" onsubmit="return confirm('Hapus jenis seminar {{ $namaJenis }}?')" style="margin-top:-28px;text-align:right">
                        @csrf @method('DELETE')
                        <input type="hidden" name="nama" value="{{ $namaJenis }}">
                        <button class="merah kecil">Hapus</button>
                    </form>
                @endif
            </div>
        @endforeach

        <form method="POST" action="{{ route('admin.jenis_seminar.tambah') }}" style="border-top:1px solid #e2e8f0;padding-top:14px;margin-top:14px">
            @csrf
            <h4 style="margin:0 0 8px;font-size:15px">+ Tambah Jenis Seminar Baru</h4>
            <div class="grid2" style="align-items:end">
                <div>
                    <label style="margin-top:0">Nama Jenis Seminar</label>
                    <input name="nama" placeholder="mis. Seminar Hasil / Kolokium" required>
                </div>
                <div style="padding-bottom:8px">
                    <label style="margin:0;display:inline-flex;align-items:center;gap:6px;font-weight:500">
                        <input type="checkbox" name="dua_pembimbing" value="1" style="width:auto"> Wajib 2 Dosen Pembimbing
                    </label>
                </div>
            </div>
            <label>Daftar Berkas Unggahan (opsional, 1 baris = 1 dokumen)</label>
            <textarea name="berkas_unggah_teks" rows="2" placeholder="Kosongkan untuk memakai daftar berkas bawaan (Lembar Konsultasi & Draft Laporan)."></textarea>
            <div style="margin-top:12px">
                <button>Tambah Jenis Seminar</button>
            </div>
        </form>
    </div>
</div>
@endsection
