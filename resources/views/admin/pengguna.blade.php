@extends('layouts.app')
@section('title', 'Akun admin & Kaprodi')
@section('content')
<div class="card">
    <h1>Akun admin &amp; Kaprodi</h1>
    <p class="muted">Mahasiswa membuat akun sendiri. Akun admin dan Kaprodi dikelola di sini.</p>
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
            <td><span class="badge {{ $u->role === 'admin' ? 'b-biru' : 'b-hijau' }}">{{ \App\Models\User::ROLES[$u->role] }}</span></td>
            <td>{{ $u->prodi?->nama ?? 'Semua' }}</td>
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
    <form method="POST" action="{{ route('admin.pengguna.tambah') }}">
        @csrf
        <div class="grid2">
            <div><label>Nama</label><input name="name" value="{{ old('name') }}" required></div>
            <div><label>Email</label><input name="email" type="email" value="{{ old('email') }}" required></div>
            <div><label>Peran</label><select name="role"><option value="admin" @selected(old('role') === 'admin')>Admin (Verifikator)</option><option value="kaprodi" @selected(old('role') === 'kaprodi')>Ketua Program Studi</option></select></div>
            <div><label>Program studi (untuk Kaprodi)</label><select name="prodi_id"><option value="">-</option>@foreach ($prodis as $pr)<option value="{{ $pr->id }}" @selected(old('prodi_id') == $pr->id)>{{ $pr->nama }}</option>@endforeach</select></div>
            <div><label>NUPTK (opsional, untuk Kaprodi)</label><input name="nidn" value="{{ old('nidn') }}"></div>
            <div><label>Kata sandi awal (min. 8)</label><input name="password" type="text" required></div>
        </div>
        <div style="margin-top:14px"><button>Tambah akun</button></div>
    </form>
</div>
@endsection
