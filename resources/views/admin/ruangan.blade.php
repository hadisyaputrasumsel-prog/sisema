@extends('layouts.app')
@section('title', 'Daftar Ruangan')
@section('content')
<div class="card">
    <div class="baris antara">
        <div>
            <h1 style="margin:0">Daftar Ruangan ({{ count($rows) }})</h1>
            <p class="muted" style="margin:4px 0 0">Ruangan yang terdaftar di sini muncul otomatis pada pilihan penjadwalan ujian Kaprodi.</p>
        </div>
        <form method="GET" class="baris">
            <select name="kampus" onchange="this.form.submit()" style="width:auto">
                <option value="">Semua kampus</option>
                @foreach ($kampusList as $k)
                    <option value="{{ $k }}" @selected($kampusFilter === $k)>{{ $k }}</option>
                @endforeach
            </select>
        </form>
    </div>

    <div class="table-wrap" style="margin-top:14px">
        <table>
            <tr>
                <th style="width:170px">Kampus</th>
                <th>Nama Ruangan</th>
                <th style="width:170px">Aksi</th>
            </tr>
            @forelse ($rows as $i => $row)
                <tr>
                    <td><b>{{ $row['kampus'] }}</b></td>
                    <td>{{ $row['nama'] }}</td>
                    <td style="white-space:nowrap">
                        <div class="baris" style="gap:6px">
                            <button type="button" class="sek kecil" onclick="toggleEditRuang({{ $i }})">Ubah</button>
                            <form method="POST" action="{{ route('admin.ruangan.hapus') }}" onsubmit="return confirm('Hapus ruangan {{ $row['nama'] }}?')">
                                @csrf @method('DELETE')
                                <input type="hidden" name="kampus" value="{{ $row['kampus'] }}">
                                <input type="hidden" name="nama" value="{{ $row['nama'] }}">
                                <button class="merah kecil">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
                <tr id="edit-ruang-{{ $i }}" style="display:none;background:#f8fafc">
                    <td colspan="3">
                        <form method="POST" action="{{ route('admin.ruangan.ubah') }}">
                            @csrf @method('PATCH')
                            <input type="hidden" name="kampus_lama" value="{{ $row['kampus'] }}">
                            <input type="hidden" name="nama_lama" value="{{ $row['nama'] }}">
                            <div class="grid2">
                                <div>
                                    <label>Kampus</label>
                                    <input name="kampus" value="{{ $row['kampus'] }}" list="daftar-kampus" required>
                                </div>
                                <div>
                                    <label>Nama ruangan</label>
                                    <input name="nama" value="{{ $row['nama'] }}" required>
                                </div>
                            </div>
                            <div class="baris" style="margin-top:10px">
                                <button class="kecil">Simpan perubahan</button>
                                <button type="button" class="sek kecil" onclick="toggleEditRuang({{ $i }})">Batal</button>
                            </div>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="3" class="muted">Belum ada data ruangan.</td></tr>
            @endforelse
        </table>
    </div>
</div>

<div class="card">
    <h2>Tambah Ruangan</h2>
    <form method="POST" action="{{ route('admin.ruangan.tambah') }}">
        @csrf
        <div class="grid2">
            <div>
                <label>Kampus</label>
                <input name="kampus" value="{{ old('kampus', $kampusFilter ?: 'Kampus A') }}" list="daftar-kampus" placeholder="Mis. Kampus A" required>
                <datalist id="daftar-kampus">
                    @foreach ($kampusList as $k)
                        <option value="{{ $k }}">
                    @endforeach
                </datalist>
            </div>
            <div>
                <label>Nama ruangan</label>
                <input name="nama" value="{{ old('nama') }}" placeholder="Mis. Kampus A - RK 304" required>
            </div>
        </div>
        <div style="margin-top:14px"><button>Tambah Ruangan</button></div>
    </form>
</div>

<script>
    function toggleEditRuang(idx) {
        const row = document.getElementById('edit-ruang-' + idx);
        if (row) row.style.display = row.style.display === 'none' ? 'table-row' : 'none';
    }
</script>
@endsection
