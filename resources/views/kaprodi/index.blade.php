@extends('layouts.app')
@section('title', 'Jadwal ujian')
@section('content')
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
<div class="card">
    <div class="baris antara">
        <h1 style="margin:0">Penjadwalan ujian seminar @if(auth()->user()->prodi)<span class="muted">· {{ auth()->user()->prodi->nama }}</span>@endif</h1>
        <form method="GET" class="baris">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <input type="hidden" name="ba" value="{{ $ba }}">
            <input type="hidden" name="jenis" value="{{ $jenis }}">
            <input type="hidden" name="group" value="{{ $group }}">
            <input type="hidden" name="sort" value="{{ $sort }}">
            <input name="cari" value="{{ $cari ?? '' }}" placeholder="Cari nama / NIM..." style="width:180px">
            <select name="periode" onchange="this.form.submit()" style="width:auto">
                <option value="">Semua periode</option>
                @foreach ($periodes as $pr)<option value="{{ $pr }}" @selected($periode === $pr)>{{ $pr }}</option>@endforeach
            </select>
            <button class="sek kecil">Cari</button>
        </form>
    </div>
    <div class="baris" style="margin-top:10px;padding:10px 12px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px">
        <button type="button" class="sek kecil" onclick="document.getElementById('modal-ttd-kaprodi').style.display='flex'">{{ auth()->user()->ttd_path ? 'TTD (Sudah diunggah)' : 'Upload TTD' }}</button>
        @if ($nJadwal)
            <input type="date" id="tgl-cetak-jadwal" value="{{ $tanggalCetak }}" title="Tanggal tanda tangan cetak jadwal" onchange="updateLinkCetakJadwal()" style="width:auto;padding:5px 8px;font-size:13px">
            @if ($dokumenList->isNotEmpty())
                <select id="dokumen-cetak-jadwal" onchange="updateLinkCetakJadwal()" style="width:auto;padding:5px 8px;font-size:13px" title="Pilih dokumen jadwal yang akan dicetak">
                    @if ($nBelumKunci > 0)
                        <option value="baru">Dokumen Baru / Susulan ({{ $nBelumKunci }})</option>
                    @endif
                    @foreach ($dokumenList->sortDesc() as $dokNo)
                        <option value="{{ $dokNo }}">Dokumen #{{ $dokNo }} (Final)</option>
                    @endforeach
                </select>
            @endif
            <a id="btn-cetak-jadwal" class="btn sek kecil" target="_blank" href="{{ route('kaprodi.cetak.jadwal', array_filter(['periode' => $periode ?: null, 'jenis' => $jenis ?: null, 'tanggal_ttd' => $tanggalCetak])) }}">Cetak rekap jadwal</a>
            <script>
                function updateLinkCetakJadwal() {
                    const tgl = document.getElementById('tgl-cetak-jadwal')?.value;
                    const dok = document.getElementById('dokumen-cetak-jadwal')?.value;
                    const btn = document.getElementById('btn-cetak-jadwal');
                    if (btn) {
                        const url = new URL(btn.href, window.location.origin);
                        if (tgl) url.searchParams.set('tanggal_ttd', tgl);
                        if (dok) url.searchParams.set('dokumen', dok);
                        btn.href = url.toString();
                    }
                    const btnDraf = document.getElementById('btn-cetak-draf');
                    if (btnDraf && tgl) {
                        const urlDraf = new URL(btnDraf.href, window.location.origin);
                        urlDraf.searchParams.set('tanggal_ttd', tgl);
                        btnDraf.href = urlDraf.toString();
                    }
                    if (!tgl) return;
                    fetch('{{ route('kaprodi.tanggal_cetak') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({ tanggal_ttd: tgl })
                    });
                }
            </script>
        @endif
        <a class="btn sek kecil" href="{{ route('kaprodi.export_seminar', array_filter(['tab' => $tab, 'periode' => $periode ?: null, 'jenis' => $jenis ?: null, 'cari' => $cari ?: null])) }}">Export Excel (CSV)</a>
        <div id="modal-ttd-kaprodi" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(15,23,42,.55);align-items:center;justify-content:center;padding:16px" onclick="if(event.target===this)this.style.display='none'">
            <div style="background:#fff;border-radius:14px;max-width:440px;width:100%;padding:22px;box-shadow:0 20px 45px rgba(15,23,42,.25);border-top:4px solid var(--aksen);text-align:left">
                <h3 style="margin:0 0 8px;font-size:17px">Scan Tanda Tangan Kaprodi</h3>
                <p class="muted" style="margin:0 0 12px;font-size:13px">Gambar tanda tangan akan ditampilkan otomatis pada dokumen <b>Cetak rekap jadwal</b> (format PNG/JPG/WEBP, maks. 2 MB, disarankan PNG transparan).</p>
                @if (auth()->user()->ttd_path)
                    <div style="border:1px dashed #cbd5e1;border-radius:8px;padding:10px;text-align:center;margin-bottom:14px;background:#f8fafc">
                        <div class="muted" style="font-size:12px;margin-bottom:6px">Tanda tangan saat ini:</div>
                        <img src="{{ route('kaprodi.ttd.lihat') }}?v={{ auth()->user()->updated_at?->timestamp }}" alt="Scan TTD Kaprodi" style="max-height:80px;max-width:220px;object-fit:contain">
                    </div>
                @endif
                <form method="POST" action="{{ route('kaprodi.ttd.simpan') }}" enctype="multipart/form-data">
                    @csrf
                    <label>Pilih file gambar tanda tangan</label>
                    <input type="file" name="ttd" accept="image/png,image/jpeg,image/webp" required>
                    <div class="baris" style="justify-content:flex-end;gap:8px;margin-top:14px">
                        <button type="button" class="sek kecil" onclick="document.getElementById('modal-ttd-kaprodi').style.display='none'">Tutup</button>
                        <button class="kecil">{{ auth()->user()->ttd_path ? 'Ganti Scan TTD' : 'Simpan Scan TTD' }}</button>
                    </div>
                </form>
                @if (auth()->user()->ttd_path)
                    <form method="POST" action="{{ route('kaprodi.ttd.hapus') }}" onsubmit="return confirm('Hapus scan tanda tangan?')" style="margin-top:10px;padding-top:10px;border-top:1px solid #e2e8f0;text-align:right">
                        @csrf @method('DELETE')
                        <button class="merah kecil">Hapus Scan TTD</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
    <div class="baris antara" style="margin-top:14px">
        <div class="tabs" style="margin:0">
            <a href="{{ route('kaprodi.index', array_filter(['periode' => $periode ?: null, 'jenis' => $jenis ?: null, 'group' => $group !== 'jenis' ? $group : null, 'sort' => $sort ?: null])) }}" @class(['aktif' => $tab !== 'terjadwal'])>Perlu dijadwalkan ({{ $nPerlu }})</a>
            <a href="{{ route('kaprodi.index', array_filter(['tab' => 'terjadwal', 'periode' => $periode ?: null, 'jenis' => $jenis ?: null, 'group' => $group !== 'jenis' ? $group : null, 'sort' => $sort ?: null])) }}" @class(['aktif' => $tab === 'terjadwal'])>Sudah terjadwal ({{ $nJadwal }})</a>
        </div>
        @if ($tab !== 'terjadwal' && $nDraf > 0)
            <div class="baris">
                <a id="btn-cetak-draf" class="btn sek kecil" target="_blank" href="{{ route('kaprodi.cetak.jadwal', array_filter(['periode' => $periode ?: null, 'jenis' => $jenis ?: null, 'dokumen' => 'draf', 'tanggal_ttd' => $tanggalCetak])) }}">Cetak draf</a>
                <button type="button" class="kecil" onclick="bukaModalFinalkan()">Publish (<span id="jml-terpilih">{{ $nDraf }}</span>)</button>
            </div>
        @endif
    </div>
    @if ($nDraf > 0)
        <div id="modal-finalkan-semua" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(15,23,42,.55);align-items:center;justify-content:center;padding:16px" onclick="if(event.target===this)this.style.display='none'">
            <form method="POST" action="{{ route('kaprodi.jadwal.finalkan_semua') }}" style="background:#fff;border-radius:14px;max-width:440px;width:100%;padding:22px;box-shadow:0 20px 45px rgba(15,23,42,.25);border-top:4px solid var(--aksen);text-align:left">
                @csrf
                <div id="container-ids-terpilih"></div>
                <h3 style="margin:0 0 8px;font-size:17px">Publish <span id="modal-jml-terpilih">{{ $nDraf }}</span> Jadwal</h3>
                <p class="muted" style="margin:0 0 14px;font-size:13px">Pilih apakah notifikasi jadwal ujian akan dikirim ke email mahasiswa, dosen pembimbing, dosen penguji &amp; admin:</p>
                <label style="display:flex;align-items:flex-start;gap:8px;margin-bottom:10px;font-weight:500;cursor:pointer">
                    <input type="radio" name="kirim_email" value="1" checked style="width:auto;margin-top:3px">
                    <span>Kirim notifikasi ke email mahasiswa, dosen pembimbing, dosen penguji &amp; admin</span>
                </label>
                <label style="display:flex;align-items:flex-start;gap:8px;margin-bottom:18px;font-weight:500;cursor:pointer">
                    <input type="radio" name="kirim_email" value="0" style="width:auto;margin-top:3px">
                    <span>Publish tanpa mengirim email</span>
                </label>
                <div class="baris" style="justify-content:flex-end;gap:8px">
                    <button type="button" class="sek kecil" onclick="document.getElementById('modal-finalkan-semua').style.display='none'">Batal</button>
                    <button class="kecil">Publish</button>
                </div>
            </form>
        </div>
    @endif
    @php
        $totalJenisAktif = $jenisCounts->sum();
        $jenisUrl = fn (?string $j, ?string $g = null) => route('kaprodi.index', array_filter([
            'tab' => $tab === 'terjadwal' ? 'terjadwal' : null,
            'periode' => $periode !== '' ? $periode : null,
            'ba' => ($tab === 'terjadwal' && $ba !== '') ? $ba : null,
            'jenis' => ($j !== null && $j !== '') ? $j : null,
            'group' => ($g ?? $group) !== 'jenis' ? ($g ?? $group) : null,
            'sort' => $sort !== '' ? $sort : null,
        ]));
        $pakaiGroupJenis = $jenis === '' && $group === 'jenis';
        $daftarJenisSeminar = \App\Models\Pendaftaran::daftarJenis();
        $groupedList = $pakaiGroupJenis
            ? collect($daftarJenisSeminar)
                ->mapWithKeys(fn ($j) => [$j => $list->where('jenis', $j)->values()])
                ->filter(fn ($items) => $items->isNotEmpty())
                ->when(
                    $list->whereNotIn('jenis', $daftarJenisSeminar)->isNotEmpty(),
                    fn ($c) => $c->put('Lainnya', $list->whereNotIn('jenis', $daftarJenisSeminar)->values())
                )
            : collect(['' => $list]);
    @endphp
    <div class="baris antara" style="margin:12px 0;gap:8px;padding:8px 10px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px">
        <div class="baris" style="gap:6px;flex-wrap:wrap">
            <span class="muted" style="font-size:13px;font-weight:600;margin-right:2px">Jenis:</span>
            <a href="{{ $jenisUrl('') }}" class="btn {{ $jenis === '' ? '' : 'sek' }} kecil">Semua ({{ $totalJenisAktif }})</a>
            @foreach ($daftarJenisSeminar as $j)
                @php $cntJ = $jenisCounts[$j] ?? 0; @endphp
                @if ($cntJ > 0 || $jenis === $j)
                    <a href="{{ $jenisUrl($j) }}" class="btn {{ $jenis === $j ? '' : 'sek' }} kecil">{{ $j }} ({{ $cntJ }})</a>
                @endif
            @endforeach
        </div>
        @if ($jenis === '' && $list->isNotEmpty())
            <a href="{{ $jenisUrl('', $group === 'jenis' ? 'none' : 'jenis') }}" class="btn sek kecil">
                {{ $group === 'jenis' ? 'Tampilan Gabungan' : 'Kelompokkan per Jenis' }}
            </a>
        @endif
    </div>
    @if ($list->isEmpty())
        <p class="muted" style="margin-top:14px">Belum ada data.</p>
    @elseif ($tab === 'terjadwal')
        <div class="baris antara" style="margin:14px 0 12px">
            <div class="baris">
                <a href="{{ route('kaprodi.index', array_filter(['tab' => 'terjadwal', 'periode' => $periode ?: null, 'jenis' => $jenis ?: null, 'group' => $group !== 'jenis' ? $group : null, 'sort' => $sort ?: null])) }}" class="btn {{ $ba === '' ? '' : 'sek' }} kecil">Semua ({{ $nJadwal }})</a>
                <a href="{{ route('kaprodi.index', array_filter(['tab' => 'terjadwal', 'periode' => $periode ?: null, 'ba' => 'sudah', 'jenis' => $jenis ?: null, 'group' => $group !== 'jenis' ? $group : null, 'sort' => $sort ?: null])) }}" class="btn {{ $ba === 'sudah' ? '' : 'sek' }} kecil">Sudah Berita Acara ({{ $nBaSudah }})</a>
                <a href="{{ route('kaprodi.index', array_filter(['tab' => 'terjadwal', 'periode' => $periode ?: null, 'ba' => 'belum', 'jenis' => $jenis ?: null, 'group' => $group !== 'jenis' ? $group : null, 'sort' => $sort ?: null])) }}" class="btn {{ $ba === 'belum' ? '' : 'sek' }} kecil">Belum Berita Acara ({{ $nBaBelum }})</a>
            </div>
        </div>
        @php
            $sortUrl = function (string $asc, string $desc) use ($sort, $tab, $periode, $ba, $jenis, $group) {
                $next = $sort === $asc ? $desc : $asc;

                return route('kaprodi.index', array_filter([
                    'tab' => $tab === 'terjadwal' ? 'terjadwal' : null,
                    'periode' => $periode !== '' ? $periode : null,
                    'ba' => $ba !== '' ? $ba : null,
                    'jenis' => $jenis !== '' ? $jenis : null,
                    'group' => $group !== 'jenis' ? $group : null,
                    'sort' => $next,
                ]));
            };
            $sortIkon = fn (string $asc, string $desc) => $sort === $asc ? '↑' : ($sort === $desc ? '↓' : '↕');
        @endphp
        <div class="table-wrap">
        <table>
            <tr>
                <th>
                    <a href="{{ $sortUrl('tanggal_asc', 'tanggal_desc') }}" style="color:inherit;text-decoration:none">Jadwal {{ $sortIkon('tanggal_asc', 'tanggal_desc') }}</a>
                    ·
                    <a href="{{ $sortUrl('ruang', 'ruang_desc') }}" style="color:inherit;text-decoration:none">Ruang {{ $sortIkon('ruang', 'ruang_desc') }}</a>
                </th>
                <th><a href="{{ $sortUrl('nama_asc', 'nama_desc') }}" style="color:inherit;text-decoration:none">Mahasiswa {{ $sortIkon('nama_asc', 'nama_desc') }}</a></th>
                <th><a href="{{ $sortUrl('penguji', 'penguji_desc') }}" style="color:inherit;text-decoration:none">Penguji {{ $sortIkon('penguji', 'penguji_desc') }}</a></th>
                <th><a href="{{ $sortUrl('ba_asc', 'ba_desc') }}" style="color:inherit;text-decoration:none">Berita Acara {{ $sortIkon('ba_asc', 'ba_desc') }}</a></th>
                <th style="width:120px">Aksi</th>
            </tr>
            @foreach ($groupedList as $jenisNama => $items)
                @if ($pakaiGroupJenis)
                    <tr style="background:#eef2ff">
                        <td colspan="5" style="font-weight:700;color:#1e3a8a;padding:8px 12px">
                            {{ $jenisNama }} <span class="badge b-biru" style="margin-left:6px">{{ $items->count() }}</span>
                        </td>
                    </tr>
                @endif
            @foreach ($items as $p)
            <tr>
                <td>
                    <b>{{ $p->tanggal_ujian->translatedFormat('l, j M Y') }}</b>
                    <div class="muted" style="margin-top:2px;white-space:nowrap">{{ $p->waktuUjian() }} · {{ $p->ruang }}</div>
                    @if ($p->dokumen_jadwal)
                        <div style="margin-top:4px"><span class="badge b-biru">Dokumen #{{ $p->dokumen_jadwal }} · Final</span></div>
                    @endif
                </td>
                <td>
                    <b>{{ $p->nama }}</b>
                    <div class="muted" style="margin-top:2px">{{ $p->nim }} · {{ $p->jenis }}</div>
                </td>
                <td>
                    <div><span class="muted">Ketua:</span> {{ $p->namaKetuaPenguji() }}</div>
                    @if (\App\Models\Pendaftaran::butuhDuaPenguji($p->jenis) || $p->penguji2)
                        <div style="margin-top:2px"><span class="muted">Penguji 1:</span> {{ $p->penguji?->nama ?? '-' }}</div>
                        <div style="margin-top:2px"><span class="muted">Penguji 2:</span> {{ $p->penguji2?->nama ?? '-' }}</div>
                    @else
                        <div style="margin-top:2px"><span class="muted">Penguji:</span> {{ $p->penguji?->nama ?? '-' }}</div>
                    @endif
                </td>
                <td>
                    @if ($p->hasil_status)
                        <span class="badge b-hijau">Sudah · Nilai {{ $p->hasil_nilai }}</span>
                        <div class="muted" style="margin-top:4px">{{ $p->hasil_status }}<br>Oleh: {{ $p->beritaAcaraOleh?->name ?? '-' }}</div>
                        <div class="baris" style="gap:4px;margin-top:4px">
                            <a class="btn sek kecil" href="{{ route('dosen.berita_acara', [$p, 'asal' => 'kaprodi']) }}">Ubah</a>
                            @foreach ($p->daftarScanBeritaAcara() as $idx => $scan)
                                <a class="btn sek kecil" target="_blank" href="{{ route('berita_acara.scan', [$p, $idx]) }}">{{ $scan['keterangan'] }}</a>
                            @endforeach
                        </div>
                    @else
                        <span class="badge b-kuning">Belum diisi</span>
                        <div style="margin-top:6px">
                            <a class="btn kecil" style="white-space:nowrap" href="{{ route('dosen.berita_acara', [$p, 'asal' => 'kaprodi']) }}">Isi Berita Acara</a>
                        </div>
                    @endif
                    <div style="margin-top:6px;display:flex;flex-wrap:wrap;gap:4px">
                        <a class="btn sek kecil" target="_blank" style="white-space:nowrap" href="{{ route('cetak.berita_acara', $p) }}">Cetak BA</a>
                        <a class="btn sek kecil" style="white-space:nowrap" href="{{ route('pasca_seminar.index', [$p, 'asal' => 'kaprodi']) }}">Dokumen / Perbaikan ({{ $p->dokumenPascaSeminars->count() }})</a>
                    </div>
                </td>
                <td>
                    @if ($p->dokumen_jadwal)
                        <span class="badge b-hijau" style="display:block;text-align:center">Terkunci (Final)</span>
                    @else
                        <div style="display:flex;flex-direction:column;gap:6px">
                            <button type="button" class="sek kecil" onclick="toggleJadwal({{ $p->id }})">Ubah</button>
                            <form method="POST" action="{{ route('kaprodi.jadwal.hapus', $p) }}" onsubmit="return confirm('Hapus jadwal {{ $p->nama }}?')">
                                @csrf @method('DELETE')
                                <button class="merah kecil" style="width:100%">Hapus</button>
                            </form>
                        </div>
                    @endif
                </td>
            </tr>
            @if (! $p->dokumen_jadwal)
                @include('kaprodi.partials.inline-form', ['p' => $p, 'colspan' => 5])
            @endif
            @endforeach
            @endforeach
        </table>
        </div>
    @else
        @php
            $sortUrl = function (string $asc, string $desc) use ($sort, $tab, $periode, $ba, $jenis, $group) {
                $next = $sort === $asc ? $desc : $asc;

                return route('kaprodi.index', array_filter([
                    'tab' => $tab === 'terjadwal' ? 'terjadwal' : null,
                    'periode' => $periode !== '' ? $periode : null,
                    'ba' => $ba !== '' ? $ba : null,
                    'jenis' => $jenis !== '' ? $jenis : null,
                    'group' => $group !== 'jenis' ? $group : null,
                    'sort' => $next,
                ]));
            };
            $sortIkon = fn (string $asc, string $desc) => $sort === $asc ? '↑' : ($sort === $desc ? '↓' : '↕');
        @endphp
        <div class="table-wrap">
        <table>
            <tr>
                <th style="width:36px"><input type="checkbox" id="pilih-semua-draf" checked onclick="togglePilihSemuaDraf(this.checked)" title="Pilih semua draf jadwal" style="width:auto"></th>
                <th><a href="{{ $sortUrl('nama_asc', 'nama_desc') }}" style="color:inherit;text-decoration:none">Mahasiswa {{ $sortIkon('nama_asc', 'nama_desc') }}</a></th>
                <th><a href="{{ $sortUrl('jenis_asc', 'jenis_desc') }}" style="color:inherit;text-decoration:none">Jenis &amp; Judul {{ $sortIkon('jenis_asc', 'jenis_desc') }}</a></th>
                <th><a href="{{ $sortUrl('pembimbing', 'pembimbing_desc') }}" style="color:inherit;text-decoration:none">Pembimbing {{ $sortIkon('pembimbing', 'pembimbing_desc') }}</a></th>
                <th>
                    <a href="{{ $sortUrl('tanggal_asc', 'tanggal_desc') }}" style="color:inherit;text-decoration:none">Draf Jadwal {{ $sortIkon('tanggal_asc', 'tanggal_desc') }}</a>
                    ·
                    <a href="{{ $sortUrl('ruang', 'ruang_desc') }}" style="color:inherit;text-decoration:none">Ruang {{ $sortIkon('ruang', 'ruang_desc') }}</a>
                </th>
                <th></th>
            </tr>
            @foreach ($groupedList as $jenisNama => $items)
                @if ($pakaiGroupJenis)
                    <tr style="background:#eef2ff">
                        <td colspan="6" style="font-weight:700;color:#1e3a8a;padding:8px 12px">
                            {{ $jenisNama }} <span class="badge b-biru" style="margin-left:6px">{{ $items->count() }}</span>
                        </td>
                    </tr>
                @endif
            @foreach ($items as $p)
            <tr>
                <td style="text-align:center">
                    @if ($p->tanggal_ujian && $p->dosen_penguji_id)
                        <input type="checkbox" class="cek-draf" value="{{ $p->id }}" checked onchange="perbaruiJumlahTerpilih()" style="width:auto">
                    @else
                        <span class="muted">-</span>
                    @endif
                </td>
                <td><b>{{ $p->nama }}</b><br><span class="muted">{{ $p->nim }} · {{ $p->prodi->nama }}</span></td>
                <td style="max-width:250px;white-space:normal">{{ $p->jenis }} · {{ $p->periode }}<br><span class="muted">{{ $p->judul }}</span></td>
                <td>{{ $p->pembimbing->nama }}</td>
                <td>
                    @if ($p->tanggal_ujian)
                        <span class="badge b-kuning">Draf (belum dipublish)</span>
                        <div class="muted" style="margin-top:4px">{{ $p->tanggal_ujian->translatedFormat('j M Y') }} · {{ $p->waktuUjian() }} · {{ $p->ruang }}
                            @if (\App\Models\Pendaftaran::butuhDuaPenguji($p->jenis) || $p->penguji2)
                                <br>Penguji 1: {{ $p->penguji?->nama ?? '-' }}<br>Penguji 2: {{ $p->penguji2?->nama ?? '-' }}
                            @else
                                <br>Penguji: {{ $p->penguji?->nama ?? '-' }}
                            @endif
                        </div>
                    @else
                        <span class="muted">Belum diatur</span>
                    @endif
                </td>
                <td style="white-space:nowrap">
                    <div class="baris" style="gap:6px">
                        <button type="button" class="btn {{ $p->tanggal_ujian ? 'sek' : '' }} kecil" onclick="toggleJadwal({{ $p->id }})">{{ $p->tanggal_ujian ? 'Ubah draf' : 'Atur jadwal' }}</button>
                        @if ($p->tanggal_ujian)
                            <form method="POST" action="{{ route('kaprodi.jadwal.hapus', $p) }}" onsubmit="return confirm('Hapus draf jadwal {{ $p->nama }}?')">
                                @csrf @method('DELETE')
                                <button class="merah kecil">Hapus</button>
                            </form>
                        @endif
                    </div>
                </td>
            </tr>
            @include('kaprodi.partials.inline-form', ['p' => $p, 'colspan' => 6])
            @endforeach
            @endforeach
        </table>
        </div>
    @endif
</div>
<script>
    const templatePenguji2Inline = {};

    function sinkronPenguji2Inline(id) {
        const sel1 = document.getElementById('penguji1-sel-' + id);
        const sel2 = document.getElementById('penguji2-sel-' + id);
        if (!sel1 || !sel2) return;
        if (!templatePenguji2Inline[id]) {
            templatePenguji2Inline[id] = Array.from(sel2.children).map((node) => {
                const clone = node.cloneNode(true);
                if (clone.tagName === 'OPTION') {
                    clone.removeAttribute('selected');
                } else {
                    clone.querySelectorAll('option').forEach((opt) => opt.removeAttribute('selected'));
                }
                return clone;
            });
        }
        const p1 = sel1.value;
        const p2Sebelumnya = sel2.value;
        const targetP2 = (p1 !== '' && p2Sebelumnya === p1) ? '' : p2Sebelumnya;

        sel2.innerHTML = '';
        for (const node of templatePenguji2Inline[id]) {
            if (node.tagName === 'OPTGROUP') {
                const group = node.cloneNode(false);
                for (const opt of node.children) {
                    if (p1 !== '' && opt.value === p1) continue;
                    group.appendChild(opt.cloneNode(true));
                }
                if (group.children.length > 0) {
                    sel2.appendChild(group);
                }
            } else if (node.tagName === 'OPTION') {
                if (p1 !== '' && node.value === p1) continue;
                sel2.appendChild(node.cloneNode(true));
            }
        }
        sel2.value = targetP2;
    }

    document.querySelectorAll('[data-penguji2-inline]').forEach((el) => {
        sinkronPenguji2Inline(el.dataset.penguji2Inline);
    });

    function toggleJadwal(id) {
        const row = document.getElementById('jadwal-edit-' + id);
        if (row) row.style.display = row.style.display === 'none' ? 'table-row' : 'none';
    }

    function toggleRuangInline(id) {
        const sel = document.getElementById('ruang-sel-' + id);
        const manual = document.getElementById('ruang-man-' + id);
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

    function togglePilihSemuaDraf(checked) {
        document.querySelectorAll('.cek-draf').forEach(cb => cb.checked = checked);
        perbaruiJumlahTerpilih();
    }

    function perbaruiJumlahTerpilih() {
        const semua = document.querySelectorAll('.cek-draf');
        const terpilih = document.querySelectorAll('.cek-draf:checked');
        const el = document.getElementById('jml-terpilih');
        const induk = document.getElementById('pilih-semua-draf');
        if (el) el.textContent = terpilih.length;
        if (induk && semua.length) induk.checked = terpilih.length === semua.length;
    }

    function bukaModalFinalkan() {
        const terpilih = Array.from(document.querySelectorAll('.cek-draf:checked')).map(cb => cb.value);
        if (!terpilih.length) {
            alert('Pilih minimal satu jadwal mahasiswa yang akan dipublish.');
            return;
        }
        const wrap = document.getElementById('container-ids-terpilih');
        const jmlModal = document.getElementById('modal-jml-terpilih');
        if (wrap) {
            wrap.innerHTML = '';
            terpilih.forEach(id => {
                const inp = document.createElement('input');
                inp.type = 'hidden';
                inp.name = 'ids[]';
                inp.value = id;
                wrap.appendChild(inp);
            });
        }
        if (jmlModal) jmlModal.textContent = terpilih.length;
        document.getElementById('modal-finalkan-semua').style.display = 'flex';
    }

    function togglePilihSemuaKunci(checked) {
        document.querySelectorAll('.cek-kunci').forEach(cb => cb.checked = checked);
        perbaruiJumlahKunciTerpilih();
    }

    function perbaruiJumlahKunciTerpilih() {
        const semua = document.querySelectorAll('.cek-kunci');
        const terpilih = document.querySelectorAll('.cek-kunci:checked');
        const el = document.getElementById('jml-kunci-terpilih');
        const elTarik = document.getElementById('jml-tarik-terpilih');
        const induk = document.getElementById('pilih-semua-kunci');
        if (el) el.textContent = terpilih.length;
        if (elTarik) elTarik.textContent = terpilih.length;
        if (induk && semua.length) induk.checked = terpilih.length === semua.length;
    }

    function submitTarikJadwal() {
        const terpilih = Array.from(document.querySelectorAll('.cek-kunci:checked')).map(cb => cb.value);
        if (!terpilih.length) {
            alert('Pilih minimal satu jadwal yang akan ditarik ke draf.');
            return;
        }
        if (!confirm('Tarik ' + terpilih.length + ' jadwal terpilih kembali ke draf?')) {
            return;
        }
        const wrap = document.getElementById('container-ids-tarik');
        if (wrap) {
            wrap.innerHTML = '';
            terpilih.forEach(id => {
                const inp = document.createElement('input');
                inp.type = 'hidden';
                inp.name = 'ids[]';
                inp.value = id;
                wrap.appendChild(inp);
            });
        }
        document.getElementById('form-tarik-jadwal')?.submit();
    }

    function submitKunciJadwal() {
        const semua = document.querySelectorAll('.cek-kunci');
        const terpilih = Array.from(document.querySelectorAll('.cek-kunci:checked')).map(cb => cb.value);
        if (semua.length > 0 && !terpilih.length) {
            alert('Pilih minimal satu jadwal yang akan dikunci permanen.');
            return;
        }
        const jml = semua.length > 0 ? terpilih.length : {{ $nBelumKunci }};
        if (!confirm('Finalkan permanen ' + jml + ' jadwal ini? Jadwal yang sudah difinalkan TIDAK DAPAT diubah, ditarik, atau dihapus lagi. Jadwal susulan berikutnya akan menjadi dokumen baru.')) {
            return;
        }
        const wrap = document.getElementById('container-ids-kunci');
        if (wrap) {
            wrap.innerHTML = '';
            terpilih.forEach(id => {
                const inp = document.createElement('input');
                inp.type = 'hidden';
                inp.name = 'ids[]';
                inp.value = id;
                wrap.appendChild(inp);
            });
        }
        document.getElementById('form-kunci-jadwal')?.submit();
    }
</script>
@endsection
