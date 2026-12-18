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
                <option value="admin" @selected($role === 'admin')>Admin</option>
                <option value="kaprodi" @selected($role === 'kaprodi')>Kaprodi</option>
                <option value="dosen" @selected($role === 'dosen')>Dosen</option>
            </select>
            <select name="prodi_id" onchange="this.form.submit()" style="width:auto">
                <option value="">Semua prodi</option>
                @foreach ($prodis as $pr)<option value="{{ $pr->id }}" @selected((string) $prodiId === (string) $pr->id)>{{ $pr->nama }}</option>@endforeach
            </select>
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
            <td><span class="badge {{ $u->role === 'admin' ? 'b-biru' : ($u->role === 'kaprodi' ? 'b-hijau' : 'b-kuning') }}">{{ \App\Models\User::ROLES[$u->role] }}</span></td>
            <td>{{ $u->prodi?->nama ?? 'Semua' }}@if($u->role === 'dosen' && $u->dosen)<br><span class="muted">Data dosen: {{ $u->dosen->nama }}</span>@endif</td>
            <td style="white-space:nowrap">
                <div class="baris" style="gap:6px">
                    <button type="button" class="sek kecil" onclick="toggleEdit({{ $u->id }})">Ubah</button>
                    @if ($u->id !== auth()->id())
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
                        @if ($u->role === 'kaprodi')
                            <div>
                                <label>Program studi</label>
                                <select name="prodi_id">
                                    <option value="">Semua</option>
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
    <h2>Tambah akun</h2>
    <p class="muted">Pilih peran <b>Dosen (Pembimbing / Penguji)</b> untuk memunculkan daftar dosen dan mengisi nama serta NUPTK otomatis.</p>
    <form method="POST" action="{{ route('admin.pengguna.tambah') }}">
        @csrf
        <div class="grid2">
            <div><label>Peran</label><select name="role" id="role-select" onchange="toggleRoleFields()"><option value="admin" @selected(old('role') === 'admin')>Admin (Verifikator)</option><option value="kaprodi" @selected(old('role') === 'kaprodi')>Ketua Program Studi</option><option value="dosen" @selected(old('role') === 'dosen')>Dosen (Pembimbing / Penguji)</option></select></div>
            <div id="wrap-prodi"><label>Program studi (untuk Kaprodi)</label><select name="prodi_id"><option value="">-</option>@foreach ($prodis as $pr)<option value="{{ $pr->id }}" @selected(old('prodi_id') == $pr->id)>{{ $pr->nama }}</option>@endforeach</select></div>
            <div id="wrap-dosen" style="display:none"><label>Data dosen ({{ $dosens->count() }} dosen)</label><select name="dosen_id" id="dosen-select" onchange="isiDariDosen()"><option value="">-- pilih dosen --</option>@foreach ($dosens as $d)<option value="{{ $d->id }}" data-nama="{{ $d->nama }}" data-nidn="{{ $d->nidn }}" @selected(old('dosen_id') == $d->id)>{{ $d->nama }}@if($d->prodi) — {{ $d->prodi->nama }}@endif</option>@endforeach</select></div>
            <div><label>Nama</label><input id="tambah-nama" name="name" value="{{ old('name') }}" required></div>
            <div><label>Email</label><input name="email" type="email" value="{{ old('email') }}" required></div>
            <div><label>NUPTK (opsional)</label><input id="tambah-nidn" name="nidn" value="{{ old('nidn') }}"></div>
            <div><label>Kata sandi awal (min. 8)</label><input name="password" type="text" required></div>
        </div>
        <div style="margin-top:14px"><button>Tambah akun</button></div>
    </form>
</div>
<script>
    function toggleRoleFields() {
        const role = document.getElementById('role-select')?.value;
        document.getElementById('wrap-prodi').style.display = role === 'kaprodi' ? 'block' : 'none';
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
    toggleRoleFields();
</script>
@endsection
