@extends('layouts.app')
@section('title', 'Pendaftaran seminar')
@section('content')
@php
    $terakhir = $riwayat->first();
    $jenisDipakai = $riwayat->where('periode', $periodeAktif)->pluck('jenis')->all();
    $daftarJenisSeminar = \App\Models\Pendaftaran::daftarJenis();
    $jenisDefault = collect($daftarJenisSeminar)->first(fn ($j) => ! in_array($j, $jenisDipakai, true)) ?? ($daftarJenisSeminar[0] ?? 'KKL');
    $v = $p ?? new \App\Models\Pendaftaran([
        'nama' => $terakhir?->nama ?? $user->name,
        'nim' => $terakhir?->nim ?? $user->nim,
        'no_hp' => $terakhir?->no_hp ?? $user->no_hp,
        'semester' => $terakhir?->semester,
        'prodi_id' => $user->prodi_id,
        'jenis' => $jenisDefault,
    ]);
@endphp

@if (! empty($tanggalPenting))
<div class="card" style="border-left:4px solid var(--aksen)">
    <h2 style="margin-bottom:8px">Informasi &amp; Tanggal Penting</h2>
    <table>
        <tr><th style="width:190px">Tanggal</th><th>Kegiatan / Informasi</th><th>Keterangan</th></tr>
        @foreach ($tanggalPenting as $tp)
            <tr>
                <td><b>{{ $tp['tanggal'] }}</b></td>
                <td>{{ $tp['judul'] }}</td>
                <td class="muted">{{ $tp['keterangan'] ?: '-' }}</td>
            </tr>
        @endforeach
    </table>
</div>
@endif

@if (isset($pedomans) && $pedomans->isNotEmpty())
<div class="card" style="border-left:4px solid var(--biru)">
    <h2 style="margin-bottom:8px">Pedoman &amp; Panduan Seminar</h2>
    <div class="table-wrap">
    <table>
        <tr><th>Judul &amp; Keterangan</th><th>File</th><th style="width:110px"></th></tr>
        @foreach ($pedomans as $pd)
            <tr>
                <td style="white-space:normal">
                    <b>{{ $pd->judul }}</b>
                    @if ($pd->keterangan)<div class="muted" style="margin-top:2px">{{ $pd->keterangan }}</div>@endif
                </td>
                <td class="muted">{{ $pd->nama_file }}</td>
                <td><a class="btn sek kecil" href="{{ route('pedoman.unduh', $pd) }}">Download</a></td>
            </tr>
        @endforeach
    </table>
    </div>
</div>
@endif

@foreach ($riwayat as $item)
@php
    $jadwalFinal = $item->status === 'terjadwal' && $item->dokumen_jadwal !== null;
    $statusTampil = ($item->status === 'terjadwal' && ! $jadwalFinal) ? 'terverifikasi' : $item->status;
    $tahap = ['menunggu' => 1, 'dikembalikan' => 1, 'terverifikasi' => 2, 'terjadwal' => 3][$statusTampil ?? ''] ?? 0;
@endphp
<div class="card">
    <div class="baris antara">
        <div>
            <h2 style="margin:0">Status pendaftaran · {{ $item->jenis }}</h2>
            <div class="muted">{{ $item->judul }} · Periode {{ $item->periode }}</div>
        </div>
        @include('partials.status', ['p' => $item, 'statusOverride' => $statusTampil])
    </div>
    <div class="langkah">
        <span @class(['ok' => $tahap >= 1])>1. Formulir dikirim</span>
        <span @class(['ok' => $tahap >= 2])>2. Berkas diverifikasi admin</span>
        <span @class(['ok' => $tahap >= 3])>3. Jadwal ditetapkan Kaprodi</span>
    </div>
    @if ($statusTampil === 'menunggu')
        <div class="alert info">Pendaftaran sedang menunggu verifikasi admin. Pastikan semua berkas sudah diunggah (atau dibawa ke admin bila perlu).</div>
    @elseif ($statusTampil === 'dikembalikan')
        <div class="alert err"><b>Catatan admin:</b> {{ $item->catatan }}<br>Lengkapi berkas, perbaiki formulir bila perlu, lalu kirim ulang di bawah.</div>
    @elseif ($statusTampil === 'terverifikasi')
        <div class="alert info">Berkas sudah lengkap. Tunggu Ketua Program Studi menetapkan jadwal ujian final. Anda juga akan diberi tahu lewat email.</div>
    @elseif ($jadwalFinal)
        <table>
            <tr>
                <th>Hari/Tanggal</th>
                <th>Waktu</th>
                <th>Ruang</th>
                <th>Ketua Penguji</th>
                @if ($item->penguji2 || \App\Models\Pendaftaran::butuhDuaPenguji($item->jenis))
                    <th>Dosen Penguji 1</th>
                    <th>Dosen Penguji 2</th>
                @else
                    <th>Dosen Penguji</th>
                @endif
            </tr>
            <tr>
                <td>{{ $item->tanggal_ujian->translatedFormat('l, j F Y') }}</td>
                <td>{{ $item->waktuUjian() }} WIB</td>
                <td>{{ $item->ruang }}</td>
                <td>{{ $item->namaKetuaPenguji() }}</td>
                @if ($item->penguji2 || \App\Models\Pendaftaran::butuhDuaPenguji($item->jenis))
                    <td>{{ $item->penguji?->nama ?? '-' }}</td>
                    <td>{{ $item->penguji2?->nama ?? '-' }}</td>
                @else
                    <td>{{ $item->penguji?->nama }}</td>
                @endif
            </tr>
        </table>
        @if ($item->hasil_status)
            <div class="alert ok" style="margin-top:12px;margin-bottom:0">
                <b>Hasil Ujian Seminar ({{ $item->tanggal_berita_acara?->translatedFormat('j F Y') }}):</b>
                {{ $item->hasil_status }} · <b>Nilai: {{ $item->hasil_nilai }}</b>@if($item->nilai_angka) ({{ $item->nilai_angka }})@endif
                @php $scans = $item->daftarScanBeritaAcara(); @endphp
                @if (! empty($scans))
                    <div class="baris" style="margin-top:6px;gap:6px">
                        @foreach ($scans as $idx => $scan)
                            <a class="btn sek kecil" target="_blank" href="{{ route('berita_acara.scan', [$item, $idx]) }}">{{ $scan['keterangan'] }}</a>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif
        @php
            $jmlPascaPetugas = $item->dokumenPascaSeminars->where('kategori', 'dari_petugas')->count();
            $jmlPascaMhs = $item->dokumenPascaSeminars->where('kategori', 'kelengkapan_mahasiswa')->count();
        @endphp
        <div class="baris antara" style="margin-top:12px;padding:10px 12px;border:1px solid var(--garis);border-radius:10px;background:#f8fafc">
            <div>
                <b>Dokumen Pasca-Seminar &amp; Kelengkapan</b>
                <div class="muted" style="font-size:13px">
                    Dari Kaprodi/Pembimbing: <b>{{ $jmlPascaPetugas }}</b> file · Kelengkapan Anda: <b>{{ $jmlPascaMhs }}</b> file
                </div>
            </div>
            <a class="btn kecil" href="{{ route('pasca_seminar.index', $item) }}">Buka / Upload Kelengkapan</a>
        </div>
    @endif
</div>
@endforeach

<div class="card">
    <div class="baris antara">
        <h2 style="margin:0">
            @if ($p && $p->bisaDiubahMahasiswa())
                Perbaiki Formulir Pendaftaran ({{ $p->jenis }})
            @elseif ($riwayat->isNotEmpty() && ! $kunci)
                Daftar Seminar Baru (KKL / Magang / Proposal Skripsi / Skripsi)
            @else
                Formulir Pendaftaran Seminar KKL / Magang / Proposal Skripsi / Skripsi
            @endif
        </h2>
        <span class="badge b-biru">Periode {{ $p->periode ?? $periodeAktif }}</span>
    </div>
    @if ($kunci)
        <p class="muted" style="margin-top:8px">Formulir sudah diverifikasi dan sedang menunggu penetapan jadwal oleh Kaprodi.</p>
    @elseif ($riwayat->isNotEmpty() && ! $p)
        <p class="muted" style="margin-top:8px">Pendaftaran sebelumnya sudah terjadwal. Anda dapat langsung mendaftar untuk jenis seminar berikutnya (mis. Proposal Skripsi atau Skripsi).</p>
    @endif
    <form method="POST" action="{{ route('mahasiswa.simpan') }}" enctype="multipart/form-data">
        @csrf
        <fieldset @disabled($kunci) style="border:0;padding:0;margin:0">
        <div class="grid2">
            <div><label>Nama</label><input name="nama" value="{{ old('nama', $v->nama) }}" required></div>
            <div><label>NIM</label><input name="nim" value="{{ old('nim', $v->nim) }}" required></div>
            <div><label>Program studi</label>
                <input value="{{ $user->prodi?->nama ?? $v->prodi?->nama ?? '-' }}" disabled>
                <input type="hidden" name="prodi_id" value="{{ $user->prodi_id ?? $v->prodi_id }}"></div>
            <div><label>Semester</label><input name="semester" type="number" min="1" max="14" value="{{ old('semester', $v->semester) }}" required></div>
            <div><label>Jenis</label>
                <select name="jenis" id="jenis-seminar" onchange="toggleJenisSeminar()">
                    @foreach (\App\Models\Pendaftaran::konfigJenis() as $j => $cfg)
                        <option value="{{ $j }}" data-dua-pembimbing="{{ $cfg['dua_pembimbing'] ? '1' : '0' }}" @selected(old('jenis', $v->jenis) === $j)>{{ $j }}</option>
                    @endforeach
                </select></div>
            <div><label>No. HP / WhatsApp</label><input name="no_hp" value="{{ old('no_hp', $v->no_hp) }}" required></div>
        </div>
        <label id="label-pembimbing-1">Dosen pembimbing</label>
        <select name="dosen_pembimbing_id" id="dosen_pembimbing_id" onchange="sinkronPembimbing2()" required>
            <option value="">-- pilih --</option>
            @foreach ($dosens->groupBy(fn ($d) => $d->prodi?->nama ?? 'Lainnya') as $prodiNama => $items)
                <optgroup label="{{ $prodiNama }}">
                    @foreach ($items as $d)
                        <option value="{{ $d->id }}" @selected(old('dosen_pembimbing_id', $v->dosen_pembimbing_id) == $d->id)>{{ $d->nama }}@if($d->prodi) — {{ $d->prodi->nama }}@endif</option>
                    @endforeach
                </optgroup>
            @endforeach
            @if ($kunci && $p->pembimbing && ! $p->pembimbing->aktif)<option selected>{{ $p->pembimbing->nama }}@if($p->pembimbing->prodi) — {{ $p->pembimbing->prodi->nama }}@endif</option>@endif
        </select>

        <div id="wrap-pembimbing-2" style="display:none">
            <label>Dosen pembimbing 2</label>
            <select name="dosen_pembimbing_2_id" id="dosen_pembimbing_2_id">
                <option value="">-- pilih --</option>
                @foreach ($dosens->groupBy(fn ($d) => $d->prodi?->nama ?? 'Lainnya') as $prodiNama => $items)
                    <optgroup label="{{ $prodiNama }}">
                        @foreach ($items as $d)
                            <option value="{{ $d->id }}" @selected(old('dosen_pembimbing_2_id', $v->dosen_pembimbing_2_id) == $d->id)>{{ $d->nama }}@if($d->prodi) — {{ $d->prodi->nama }}@endif</option>
                        @endforeach
                    </optgroup>
                @endforeach
                @if ($kunci && $p->pembimbing2 && ! $p->pembimbing2->aktif)<option selected>{{ $p->pembimbing2->nama }}@if($p->pembimbing2->prodi) — {{ $p->pembimbing2->prodi->nama }}@endif</option>@endif
            </select>
        </div>
        <label>Judul laporan</label>
        <textarea name="judul" required>{{ old('judul', $v->judul) }}</textarea>
        </fieldset>

        @php
            $petaBerkasUnggah = collect(\App\Models\Pendaftaran::daftarJenis())
                ->mapWithKeys(fn ($j) => [$j => \App\Models\Pendaftaran::berkasUnggahUntuk($j)]);
            $maksBerkas = max(1, $petaBerkasUnggah->map(fn ($arr) => count($arr))->max() ?? 3);
        @endphp
        <div style="margin-top:16px">
            <label style="font-size:15px">Unggah Dokumen Persyaratan (PDF, JPG, atau PNG · maks. 5 MB per file)</label>
            <div class="ceklist" style="margin-top:8px">
                @for ($i = 0; $i < $maksBerkas; $i++)
                    <div id="berkas-slot-{{ $i }}" style="padding:10px;border:1px solid #d1d5db;border-radius:8px;margin-bottom:8px">
                        <div style="margin-bottom:6px"><b>{{ $i + 1 }}.</b> <span id="berkas-label-{{ $i }}">Dokumen {{ $i + 1 }}</span></div>
                        @if ($p && !empty($p->berkas[$i]))
                            <div style="margin-bottom:6px"><a class="btn sek kecil" target="_blank" href="{{ route('berkas.lihat', [$p, $i]) }}">Lihat file terunggah</a></div>
                        @endif
                        @unless ($kunci)
                            <input type="file" id="berkas-input-{{ $i }}" name="berkas[{{ $i }}]" accept=".pdf,.jpg,.jpeg,.png" style="margin-bottom:0">
                        @endunless
                    </div>
                @endfor
            </div>
        </div>
        @unless ($kunci)
            <div style="margin-top:14px">
                <button>{{ $p ? 'Simpan & kirim ulang' : ($riwayat->isNotEmpty() ? 'Kirim pendaftaran baru' : 'Kirim pendaftaran') }}</button>
            </div>
        @endunless
    </form>
</div>
<script>
    const petaBerkasUnggah = @json($petaBerkasUnggah);
    const maksBerkas = {{ $maksBerkas }};

    function toggleJenisSeminar() {
        const sel = document.getElementById('jenis-seminar');
        const opt = sel?.options[sel.selectedIndex];
        const jenis = sel?.value || 'KKL';
        const isSkripsi = opt ? opt.dataset.duaPembimbing === '1' : (jenis === 'Proposal Skripsi' || jenis === 'Skripsi');
        const wrap = document.getElementById('wrap-pembimbing-2');
        const sel2 = document.getElementById('dosen_pembimbing_2_id');
        const lbl1 = document.getElementById('label-pembimbing-1');
        if (wrap) wrap.style.display = isSkripsi ? 'block' : 'none';
        if (sel2) sel2.required = isSkripsi;
        if (lbl1) lbl1.textContent = isSkripsi ? 'Dosen pembimbing 1' : 'Dosen pembimbing';

        const daftar = petaBerkasUnggah[jenis] || Object.values(petaBerkasUnggah)[0] || [];
        for (let i = 0; i < maksBerkas; i++) {
            const slot = document.getElementById('berkas-slot-' + i);
            const lbl = document.getElementById('berkas-label-' + i);
            const inp = document.getElementById('berkas-input-' + i);
            if (!slot) continue;
            if (i < daftar.length) {
                slot.style.display = 'block';
                if (lbl) lbl.textContent = daftar[i];
                if (inp) inp.disabled = false;
            } else {
                slot.style.display = 'none';
                if (inp) {
                    inp.value = '';
                    inp.disabled = true;
                }
            }
        }
    }
    const selPembimbing1 = document.getElementById('dosen_pembimbing_id');
    const selPembimbing2 = document.getElementById('dosen_pembimbing_2_id');
    const templatePembimbing2 = selPembimbing2
        ? Array.from(selPembimbing2.children).map((node) => {
            const clone = node.cloneNode(true);
            if (clone.tagName === 'OPTION') {
                clone.removeAttribute('selected');
            } else {
                clone.querySelectorAll('option').forEach((opt) => opt.removeAttribute('selected'));
            }
            return clone;
        })
        : [];

    function sinkronPembimbing2() {
        if (!selPembimbing1 || !selPembimbing2) return;
        const p1 = selPembimbing1.value;
        const p2Sebelumnya = selPembimbing2.value;
        const targetP2 = (p1 !== '' && p2Sebelumnya === p1) ? '' : p2Sebelumnya;

        selPembimbing2.innerHTML = '';
        for (const node of templatePembimbing2) {
            if (node.tagName === 'OPTGROUP') {
                const group = node.cloneNode(false);
                for (const opt of node.children) {
                    if (p1 !== '' && opt.value === p1) continue;
                    group.appendChild(opt.cloneNode(true));
                }
                if (group.children.length > 0) {
                    selPembimbing2.appendChild(group);
                }
            } else if (node.tagName === 'OPTION') {
                if (p1 !== '' && node.value === p1) continue;
                selPembimbing2.appendChild(node.cloneNode(true));
            }
        }
        selPembimbing2.value = targetP2;
    }

    toggleJenisSeminar();
    sinkronPembimbing2();
</script>
@endsection
