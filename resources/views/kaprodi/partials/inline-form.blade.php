@php
    $isOpen = (string) session('edit_id') === (string) $p->id;
    $ruanganGrup = \App\Models\Setting::ruangan();
    $semuaRuangan = collect($ruanganGrup)->flatten()->all();
    $ruangAktif = $isOpen ? old('ruang', $p->ruang) : $p->ruang;
    $ruangCustom = $ruangAktif && ! in_array($ruangAktif, $semuaRuangan, true);
    $excludeIds = array_filter([$p->dosen_pembimbing_id, $p->dosen_pembimbing_2_id]);
    $pengujiList = $dosens->reject(fn ($d) => in_array($d->id, $excludeIds, true));
    $butuhDuaPenguji = \App\Models\Pendaftaran::butuhDuaPenguji($p->jenis);
@endphp
<tr id="jadwal-edit-{{ $p->id }}" style="display:{{ $isOpen ? 'table-row' : 'none' }};background:#f8fafc">
    <td colspan="{{ $colspan }}">
        <form method="POST" action="{{ route('kaprodi.jadwal.simpan', $p) }}">
            @csrf
            <div style="margin-bottom:10px">
                <label style="margin-top:0">Judul seminar / skripsi mahasiswa</label>
                <textarea name="judul" rows="2" required>{{ $isOpen ? old('judul', $p->judul) : $p->judul }}</textarea>
            </div>
            <div class="grid2">
                <div>
                    <label>{{ $butuhDuaPenguji ? 'Dosen penguji 1' : 'Dosen penguji' }}</label>
                    <select name="dosen_penguji_id" id="penguji1-sel-{{ $p->id }}" @if($butuhDuaPenguji) onchange="sinkronPenguji2Inline({{ $p->id }})" @endif required>
                        <option value="">-- pilih --</option>
                        @foreach ($pengujiList->groupBy(fn ($d) => $d->prodi?->nama ?? 'Lainnya') as $prodiNama => $items)
                            <optgroup label="{{ $prodiNama }}">
                                @foreach ($items as $d)
                                    <option value="{{ $d->id }}" @selected(($isOpen ? old('dosen_penguji_id', $p->dosen_penguji_id) : $p->dosen_penguji_id) == $d->id)>{{ $d->nama }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
                @if ($butuhDuaPenguji)
                <div>
                    <label>Dosen penguji 2</label>
                    <select name="dosen_penguji_2_id" id="penguji2-sel-{{ $p->id }}" data-penguji2-inline="{{ $p->id }}" required>
                        <option value="">-- pilih --</option>
                        @foreach ($pengujiList->groupBy(fn ($d) => $d->prodi?->nama ?? 'Lainnya') as $prodiNama => $items)
                            <optgroup label="{{ $prodiNama }}">
                                @foreach ($items as $d)
                                    <option value="{{ $d->id }}" @selected(($isOpen ? old('dosen_penguji_2_id', $p->dosen_penguji_2_id) : $p->dosen_penguji_2_id) == $d->id)>{{ $d->nama }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
                @else
                <div>
                    <label>Ruang</label>
                    <select id="ruang-sel-{{ $p->id }}" name="{{ $ruangCustom ? '' : 'ruang' }}" onchange="toggleRuangInline({{ $p->id }})" required>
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
                    <input id="ruang-man-{{ $p->id }}" name="{{ $ruangCustom ? 'ruang' : '' }}" value="{{ $ruangCustom ? $ruangAktif : '' }}" placeholder="Ketik nama ruangan" style="display:{{ $ruangCustom ? 'block' : 'none' }};margin-top:6px" @required($ruangCustom)>
                </div>
                @endif
            </div>
            @if ($butuhDuaPenguji)
            <div style="margin-top:8px">
                <label>Ruang</label>
                <select id="ruang-sel-{{ $p->id }}" name="{{ $ruangCustom ? '' : 'ruang' }}" onchange="toggleRuangInline({{ $p->id }})" required>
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
                <input id="ruang-man-{{ $p->id }}" name="{{ $ruangCustom ? 'ruang' : '' }}" value="{{ $ruangCustom ? $ruangAktif : '' }}" placeholder="Ketik nama ruangan" style="display:{{ $ruangCustom ? 'block' : 'none' }};margin-top:6px" @required($ruangCustom)>
            </div>
            @endif
            <div class="grid2">
                <div>
                    <label>Tanggal</label>
                    <input type="date" name="tanggal_ujian" value="{{ $isOpen ? old('tanggal_ujian', $p->tanggal_ujian?->format('Y-m-d') ?? $tanggalDefault ?? '') : ($p->tanggal_ujian?->format('Y-m-d') ?? $tanggalDefault ?? '') }}" required>
                </div>
                <div class="grid2">
                    <div>
                        <label>Jam mulai</label>
                        <input type="time" name="jam_ujian" value="{{ $isOpen ? old('jam_ujian', $p->jamUjianSingkat() ?? '08:30') : ($p->jamUjianSingkat() ?? '08:30') }}" required>
                    </div>
                    <div>
                        <label>Jam selesai</label>
                        <input type="time" name="jam_selesai" value="{{ $isOpen ? old('jam_selesai', $p->jamSelesaiSingkat() ?? '09:00') : ($p->jamSelesaiSingkat() ?? '09:00') }}" required>
                    </div>
                </div>
            </div>
            <div class="baris" style="margin-top:12px">
                <button class="kecil">{{ $p->status === 'terjadwal' ? 'Simpan perubahan' : 'Simpan draf' }}</button>
                <button type="button" class="sek kecil" onclick="toggleJadwal({{ $p->id }})">Batal</button>
            </div>
        </form>
    </td>
</tr>
