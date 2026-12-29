@extends('layouts.app')
@section('title', 'Akun petugas & dosen')
@section('content')
<div class="card">
    <div class="baris antara">
        <div>
            <h1 style="margin:0">Akun Admin, Kaprodi &amp; Dosen</h1>
            <p class="muted" style="margin:4px 0 0">Mahasiswa membuat akun sendiri. Akun Admin, Kaprodi, dan Dosen Pembimbing dikelola di sini.</p>
        </div>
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
    </div>
    <div class="table-wrap" style="margin-top:14px">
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
            <td>{{ $u->prodi?->nama ?? 'Semua' }}@if($u->role === 'dosen' && $u->dosen)<br><span class="muted">Data dosen: {{ $u->dosen->nama }}</span>@endif</td>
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
                        @if (in_array($u->role, ['admin', 'kaprodi'], true))
                            <div>
                                <label>Program studi {{ $u->role === 'admin' ? '(kosongkan untuk semua prodi)' : '' }}</label>
                                <select name="prodi_id">
                                    <option value="">Semua prodi</option>
                                    @foreach ($prodis as $pr)<option value="{{ $pr->id }}" @selected($u->prodi_id == $pr->id)>{{ $pr->nama }}</option>@endforeach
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
    <script>
        function toggleEdit(id) {
            const row = document.getElementById('edit-' + id);
            if (row) row.style.display = row.style.display === 'none' ? 'table-row' : 'none';
        }
    </script>
</div>

<div class="card">
    <div class="baris antara">
        <div>
            <h2 style="margin:0">Daftar Seluruh Dosen ({{ $semuaDosen->count() }})</h2>
            <p class="muted" style="margin:4px 0 0">Seluruh data dosen pembimbing &amp; penguji{{ $prodiId !== '' ? ' pada prodi terpilih' : ' dari semua prodi' }}.</p>
        </div>
    </div>
    <div class="table-wrap" style="margin-top:14px">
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

<div class="card" id="form-tambah-akun">
    <h2>Tambah akun</h2>
    <p class="muted">Pilih peran <b>Dosen (Pembimbing / Penguji)</b> untuk memunculkan daftar dosen dan mengisi nama serta NUPTK otomatis.</p>
    <form method="POST" action="{{ route('admin.pengguna.tambah') }}">
        @csrf
        <div class="grid2">
            <div><label>Peran</label><select name="role" id="role-select" onchange="toggleRoleFields()"><option value="admin" @selected(old('role') === 'admin')>Admin (Verifikator)</option><option value="kaprodi" @selected(old('role') === 'kaprodi')>Ketua Program Studi</option><option value="dosen" @selected(old('role') === 'dosen')>Dosen (Pembimbing / Penguji)</option></select></div>
            <div id="wrap-prodi"><label id="label-prodi">Program studi (kosongkan untuk semua prodi)</label><select name="prodi_id" id="prodi-select"><option value="">Semua prodi</option>@foreach ($prodis as $pr)<option value="{{ $pr->id }}" @selected(old('prodi_id') == $pr->id)>{{ $pr->nama }}</option>@endforeach</select></div>
            <div id="wrap-dosen" style="display:none"><label>Data dosen ({{ $dosens->count() }} dosen)</label><select name="dosen_id" id="dosen-select" onchange="isiDariDosen()"><option value="">-- pilih dosen --</option>@foreach ($dosens as $d)<option value="{{ $d->id }}" data-nama="{{ $d->nama }}" data-nidn="{{ $d->nidn }}" @selected(old('dosen_id') == $d->id)>{{ $d->nama }}@if($d->prodi) — {{ $d->prodi->nama }}@endif</option>@endforeach</select></div>
            <div><label>Nama</label><input id="tambah-nama" name="name" value="{{ old('name') }}" required></div>
            <div><label>Email</label><input id="tambah-email" name="email" type="email" value="{{ old('email') }}" required></div>
            <div><label>NUPTK (opsional)</label><input id="tambah-nidn" name="nidn" value="{{ old('nidn') }}"></div>
            <div><label>Kata sandi awal (min. 8)</label><input name="password" type="text" required></div>
        </div>
        <div style="margin-top:14px"><button>Tambah akun</button></div>
    </form>
</div>
<script>
    function toggleRoleFields() {
        const role = document.getElementById('role-select')?.value;
        const wrapProdi = document.getElementById('wrap-prodi');
        const lblProdi = document.getElementById('label-prodi');
        const selProdi = document.getElementById('prodi-select');
        const tampilProdi = role === 'kaprodi' || role === 'admin';
        if (wrapProdi) wrapProdi.style.display = tampilProdi ? 'block' : 'none';
        if (lblProdi) {
            lblProdi.textContent = role === 'admin'
                ? 'Program studi (kosongkan untuk semua prodi)'
                : 'Program studi (wajib untuk Kaprodi)';
        }
        if (selProdi) {
            selProdi.required = role === 'kaprodi';
            if (selProdi.options[0]) {
                selProdi.options[0].textContent = role === 'admin' ? 'Semua prodi' : '-- pilih prodi --';
            }
        }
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
        toggleRoleFields();
        if (dosenSel) {
            dosenSel.value = String(dosenId);
            isiDariDosen();
        }
        document.getElementById('form-tambah-akun')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        document.getElementById('tambah-email')?.focus();
    }
    toggleRoleFields();
</script>
@endsection
