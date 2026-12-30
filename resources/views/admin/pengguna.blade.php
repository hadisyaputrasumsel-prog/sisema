@extends('layouts.app')
@section('title', 'Akun petugas & dosen')
@section('content')
<div class="card">
    <div class="baris antara">
        <div>
            <h1 style="margin:0">Akun Admin, Kaprodi &amp; Dosen</h1>
            <p class="muted" style="margin:4px 0 0">Mahasiswa membuat akun sendiri. Akun Admin, Kaprodi, dan Dosen Pembimbing dikelola di sini.</p>
        </div>
        <div class="baris">
            <form method="GET" class="baris">
                <select name="role" onchange="this.form.submit()" style="width:auto">
                    <option value="">Semua peran</option>
                    @if (auth()->user()->isRole('superadmin'))
                        <option value="superadmin" @selected($role === 'superadmin')>Superadmin</option>
                    @endif
                    <option value="admin" @selected($role === 'admin')>Admin</option>
                    <option value="kaprodi" @selected($role === 'kaprodi')>Kaprodi</option>
                    <option value="dosen" @selected($role === 'dosen')>Dosen</option>
                </select>
                @if (empty($terkunciProdi))
                <select name="prodi_id" onchange="this.form.submit()" style="width:auto">
                    <option value="">Semua prodi</option>
                    @foreach ($prodis as $pr)<option value="{{ $pr->id }}" @selected((string) $prodiId === (string) $pr->id)>{{ $pr->nama }}</option>@endforeach
                </select>
                @endif
            </form>
            <button type="button" class="kecil" onclick="bukaModalTambahAkun()">+ Tambah Akun</button>
        </div>
    </div>

    <div class="tabs" style="margin-top:14px">
        <button type="button" id="tab-btn-akun" class="btn kecil" onclick="pilihTabPengguna('akun')">Akun Login ({{ $users->count() }})</button>
        <button type="button" id="tab-btn-dosen" class="btn sek kecil" onclick="pilihTabPengguna('dosen')">Daftar Seluruh Dosen ({{ $semuaDosen->count() }})</button>
    </div>

    <div id="panel-tab-akun">
        <div class="table-wrap">
        <table>
            <tr>
                <th>Nama &amp; NUPTK</th>
                <th>Email</th>
                <th>Peran</th>
                <th>Program studi</th>
                <th>Aksi</th>
            </tr>
            @foreach ($users as $u)
            <tr>
                <td>
                    <b>{{ $u->name }}</b>
                    @if ($u->nidn)<br><span class="muted">NUPTK. {{ $u->nidn }}</span>@endif
                </td>
                <td>{{ $u->email }}</td>
                <td><span class="badge {{ in_array($u->role, ['admin', 'superadmin']) ? 'b-biru' : ($u->role === 'kaprodi' ? 'b-hijau' : 'b-kuning') }}">{{ \App\Models\User::ROLES[$u->role] }}</span></td>
                <td>{{ $u->role === 'admin' ? $u->labelProdiAdmin() : ($u->prodi?->nama ?? 'Semua') }}@if($u->role === 'dosen' && $u->dosen)<br><span class="muted">Data dosen: {{ $u->dosen->nama }}</span>@endif</td>
                <td style="white-space:nowrap">
                    <div class="baris" style="gap:6px">
                        <button type="button" class="sek kecil" onclick="toggleEdit({{ $u->id }})">Ubah</button>
                        @if ($u->id !== auth()->id())
                            @if (auth()->user()->isRole('superadmin'))
                                <form method="POST" action="{{ route('admin.akses_akun', $u) }}">@csrf<button class="kecil">Masuk</button></form>
                            @endif
                            <form method="POST" action="{{ route('admin.pengguna.hapus', $u) }}" onsubmit="return confirm('Hapus akun {{ $u->name }}?')">@csrf @method('DELETE')<button class="merah kecil">Hapus</button></form>
                        @endif
                    </div>
                </td>
            </tr>
            <tr id="edit-{{ $u->id }}" style="display:none;background:#f8fafc">
                <td colspan="5">
                    <form method="POST" action="{{ route('admin.pengguna.ubah', $u) }}">
                        @csrf @method('PATCH')
                        <div class="grid2">
                            <div>
                                <label>Nama lengkap</label>
                                <input name="name" value="{{ $u->name }}" required>
                            </div>
                            <div>
                                <label>Email</label>
                                <input name="email" type="email" value="{{ $u->email }}" required>
                            </div>
                            <div>
                                <label>NUPTK (opsional)</label>
                                <input name="nidn" value="{{ $u->nidn }}" placeholder="16 digit NUPTK">
                            </div>
                            <div>
                                <label>No. HP / WhatsApp (opsional)</label>
                                <input name="no_hp" value="{{ $u->no_hp }}" placeholder="08...">
                            </div>
                            @if ($u->role === 'admin')
                                @php $adminProdiTerpilih = $u->adminProdiIds(); @endphp
                                <div style="grid-column:1 / -1">
                                    <label>Program studi yang dikelola (kosongkan semua untuk akses Semua Prodi)</label>
                                    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:6px 12px;padding:10px 12px;border:1px solid var(--garis);border-radius:8px;background:#fff;margin-top:4px">
                                        @foreach ($semuaProdis as $pr)
                                            <label style="margin:0;display:flex;align-items:center;gap:6px;font-weight:500;cursor:pointer">
                                                <input type="checkbox" name="prodi_ids[]" value="{{ $pr->id }}" @checked(in_array($pr->id, $adminProdiTerpilih, true)) style="width:auto">
                                                <span>{{ $pr->nama }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @elseif ($u->role === 'kaprodi')
                                <div>
                                    <label>Program studi</label>
                                    <select name="prodi_id">
                                        <option value="">Semua prodi</option>
                                        @foreach ($semuaProdis as $pr)<option value="{{ $pr->id }}" @selected($u->prodi_id == $pr->id)>{{ $pr->nama }}</option>@endforeach
                                    </select>
                                </div>
                            @elseif ($u->role === 'dosen')
                                <div>
                                    <label>Terhubung ke Data Dosen</label>
                                    <select name="dosen_id">
                                        @foreach ($dosens as $d)<option value="{{ $d->id }}" @selected($u->dosen_id == $d->id)>{{ $d->nama }}@if($d->prodi) — {{ $d->prodi->nama }}@endif</option>@endforeach
                                    </select>
                                </div>
                            @endif
                            <div>
                                <label>Kata sandi baru (kosongkan jika tidak diubah)</label>
                                <input name="password" type="text" placeholder="Min. 8 karakter">
                            </div>
                        </div>
                        <div class="baris" style="margin-top:12px">
                            <button class="kecil">Simpan perubahan</button>
                            <button type="button" class="sek kecil" onclick="toggleEdit({{ $u->id }})">Batal</button>
                        </div>
                    </form>
                </td>
            </tr>
            @endforeach
        </table>
        </div>
    </div>

    <div id="panel-tab-dosen" style="display:none">
        <p class="muted" style="margin:0 0 10px">Seluruh data dosen pembimbing &amp; penguji{{ $prodiId !== '' ? ' pada prodi terpilih' : ' dari semua prodi' }}.</p>
        <div class="table-wrap">
            <table>
                <tr>
                    <th>Nama &amp; NUPTK</th>
                    <th>Program studi</th>
                    <th>Status</th>
                    <th>Akun login</th>
                    <th style="width:90px">Aksi</th>
                </tr>
                @forelse ($semuaDosen as $d)
                    @php
                        $akun = $d->user ?? $kaprodiUsers->first(fn ($k) => ($d->nidn && $k->nidn === $d->nidn) || $k->name === $d->nama);
                    @endphp
                    <tr>
                        <td>
                            <b>{{ $d->nama }}</b>
                            @if ($d->nidn)<br><span class="muted">NUPTK. {{ $d->nidn }}</span>@endif
                        </td>
                        <td>{{ $d->prodi?->nama ?? '-' }}</td>
                        <td>
                            <span class="badge {{ $d->aktif ? 'b-hijau' : 'b-merah' }}">{{ $d->aktif ? 'Aktif' : 'Nonaktif' }}</span>
                        </td>
                        <td>
                            @if ($akun)
                                <div>{{ $akun->email }}</div>
                                <span class="badge {{ $akun->role === 'kaprodi' ? 'b-hijau' : 'b-kuning' }}">{{ \App\Models\User::ROLES[$akun->role] }}</span>
                            @else
                                <div class="baris" style="gap:8px">
                                    <span class="muted">Belum ada akun</span>
                                    @if ($d->aktif)
                                        <button type="button" class="sek kecil" onclick="pilihDosenUntukAkun({{ $d->id }})">Buat Akun</button>
                                    @endif
                                </div>
                            @endif
                        </td>
                        <td>
                            <form method="POST" action="{{ route('admin.dosen.hapus', $d) }}" onsubmit="return confirm('Hapus data dosen {{ $d->nama }}?')">
                                @csrf @method('DELETE')
                                <button class="merah kecil">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muted">Belum ada data dosen.</td></tr>
                @endforelse
            </table>
        </div>
    </div>
</div>

<div id="modal-tambah-akun" style="display:{{ $errors->any() ? 'flex' : 'none' }};position:fixed;inset:0;z-index:9999;background:rgba(15,23,42,.55);align-items:center;justify-content:center;padding:16px" onclick="if(event.target===this)this.style.display='none'">
    <div style="background:#fff;border-radius:14px;max-width:640px;width:100%;max-height:92vh;overflow-y:auto;padding:22px;box-shadow:0 20px 45px rgba(15,23,42,.25);border-top:4px solid var(--biru);text-align:left">
        <div class="baris antara" style="margin-bottom:8px">
            <h2 style="margin:0;font-size:18px">Tambah Akun Baru</h2>
            <button type="button" class="sek kecil" onclick="document.getElementById('modal-tambah-akun').style.display='none'">Tutup</button>
        </div>
        <p class="muted" style="margin:0 0 14px;font-size:13px">Pilih peran <b>Dosen (Pembimbing / Penguji)</b> untuk mengisi nama dan NUPTK otomatis dari data dosen.</p>
        <form method="POST" action="{{ route('admin.pengguna.tambah') }}">
            @csrf
            <div class="grid2">
                <div><label>Peran</label><select name="role" id="role-select" onchange="toggleRoleFields()"><option value="admin" @selected(old('role') === 'admin')>Admin (Verifikator)</option><option value="kaprodi" @selected(old('role') === 'kaprodi')>Ketua Program Studi</option><option value="dosen" @selected(old('role') === 'dosen')>Dosen (Pembimbing / Penguji)</option></select></div>
                <div id="wrap-prodi" style="display:none"><label>Program studi (wajib untuk Kaprodi)</label><select name="prodi_id" id="prodi-select"><option value="">-- pilih prodi --</option>@foreach ($semuaProdis as $pr)<option value="{{ $pr->id }}" @selected(old('prodi_id') == $pr->id)>{{ $pr->nama }}</option>@endforeach</select></div>
                <div id="wrap-dosen" style="display:none"><label>Data dosen ({{ $dosens->count() }} dosen)</label><select name="dosen_id" id="dosen-select" onchange="isiDariDosen()"><option value="">-- pilih dosen --</option>@foreach ($dosens as $d)<option value="{{ $d->id }}" data-nama="{{ $d->nama }}" data-nidn="{{ $d->nidn }}" @selected(old('dosen_id') == $d->id)>{{ $d->nama }}@if($d->prodi) — {{ $d->prodi->nama }}@endif</option>@endforeach</select></div>
                <div id="wrap-admin-prodis" style="grid-column:1 / -1">
                    <label>Program studi yang dikelola (kosongkan semua untuk akses Semua Prodi)</label>
                    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:6px 12px;padding:10px 12px;border:1px solid var(--garis);border-radius:8px;background:#f8fafc;margin-top:4px">
                        @foreach ($semuaProdis as $pr)
                            <label style="margin:0;display:flex;align-items:center;gap:6px;font-weight:500;cursor:pointer">
                                <input type="checkbox" name="prodi_ids[]" value="{{ $pr->id }}" @checked(in_array($pr->id, array_map('intval', (array) old('prodi_ids', [])), true)) style="width:auto">
                                <span>{{ $pr->nama }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <div><label>Nama</label><input id="tambah-nama" name="name" value="{{ old('name') }}" required></div>
                <div><label>Email</label><input id="tambah-email" name="email" type="email" value="{{ old('email') }}" required></div>
                <div><label>NUPTK (opsional)</label><input id="tambah-nidn" name="nidn" value="{{ old('nidn') }}"></div>
                <div><label>No. HP / WhatsApp (opsional)</label><input name="no_hp" value="{{ old('no_hp') }}" placeholder="08..."></div>
                <div><label>Kata sandi awal (min. 8)</label><input name="password" type="text" required></div>
            </div>
            <div class="baris" style="justify-content:flex-end;gap:8px;margin-top:16px">
                <button type="button" class="sek kecil" onclick="document.getElementById('modal-tambah-akun').style.display='none'">Batal</button>
                <button class="kecil">Tambah akun</button>
            </div>
        </form>
    </div>
</div>

<script>
    function toggleEdit(id) {
        const row = document.getElementById('edit-' + id);
        if (row) row.style.display = row.style.display === 'none' ? 'table-row' : 'none';
    }
    function pilihTabPengguna(tab) {
        const pAkun = document.getElementById('panel-tab-akun');
        const pDosen = document.getElementById('panel-tab-dosen');
        const bAkun = document.getElementById('tab-btn-akun');
        const bDosen = document.getElementById('tab-btn-dosen');
        if (!pAkun || !pDosen) return;
        const isDosen = tab === 'dosen';
        pAkun.style.display = isDosen ? 'none' : 'block';
        pDosen.style.display = isDosen ? 'block' : 'none';
        if (bAkun) bAkun.className = isDosen ? 'btn sek kecil' : 'btn kecil';
        if (bDosen) bDosen.className = isDosen ? 'btn kecil' : 'btn sek kecil';
    }
    function bukaModalTambahAkun() {
        const modal = document.getElementById('modal-tambah-akun');
        if (modal) modal.style.display = 'flex';
        toggleRoleFields();
    }
    function toggleRoleFields() {
        const role = document.getElementById('role-select')?.value;
        const wrapProdi = document.getElementById('wrap-prodi');
        const wrapAdminProdis = document.getElementById('wrap-admin-prodis');
        const selProdi = document.getElementById('prodi-select');
        if (wrapProdi) wrapProdi.style.display = role === 'kaprodi' ? 'block' : 'none';
        if (wrapAdminProdis) wrapAdminProdis.style.display = role === 'admin' ? 'block' : 'none';
        if (selProdi) selProdi.required = role === 'kaprodi';
        document.getElementById('wrap-dosen').style.display = role === 'dosen' ? 'block' : 'none';
    }
    function isiDariDosen() {
        const sel = document.getElementById('dosen-select');
        const opt = sel?.options[sel.selectedIndex];
        if (!opt || !opt.value) return;
        const nama = document.getElementById('tambah-nama');
        const nidn = document.getElementById('tambah-nidn');
        if (nama) nama.value = opt.dataset.nama || '';
        if (nidn) nidn.value = opt.dataset.nidn || '';
    }
    function pilihDosenUntukAkun(dosenId) {
        const roleSel = document.getElementById('role-select');
        const dosenSel = document.getElementById('dosen-select');
        if (roleSel) roleSel.value = 'dosen';
        bukaModalTambahAkun();
        if (dosenSel) {
            dosenSel.value = String(dosenId);
            isiDariDosen();
        }
        document.getElementById('tambah-email')?.focus();
    }
    toggleRoleFields();
</script>
@endsection
