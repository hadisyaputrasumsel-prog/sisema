@extends('layouts.app')
@section('title', 'Daftar Ruangan')
@section('content')
@php
    $grupRows = collect($rows)->map(fn ($r, $i) => $r + ['idx' => $i])->groupBy('kampus');
@endphp
<style>
    .ruang-grup {
        border: 1px solid var(--garis);
        border-radius: 12px;
        margin-top: 12px;
        overflow: hidden;
        background: #fff;
    }
    .ruang-grup summary {
        list-style: none;
        cursor: pointer;
        padding: 12px 16px;
        background: #f8fafc;
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-weight: 700;
        color: var(--teks);
    }
    .ruang-grup summary::-webkit-details-marker {
        display: none;
    }
    .ruang-grup[open] summary {
        border-bottom: 1px solid var(--garis);
    }
    .ruang-grup-toggle::after {
        content: "Buka ▼";
        font-size: 12.5px;
        font-weight: 600;
        color: var(--biru);
    }
    .ruang-grup[open] .ruang-grup-toggle::after {
        content: "Tutup ▲";
    }
</style>

<div class="card">
    <div class="baris antara">
        <div>
            <h1 style="margin:0">Daftar Ruangan ({{ count($rows) }})</h1>
            <p class="muted" style="margin:4px 0 0">Ruangan yang terdaftar di sini muncul otomatis pada pilihan penjadwalan ujian Kaprodi.</p>
        </div>
        <div class="baris">
            <form method="GET" class="baris">
                <select name="kampus" onchange="this.form.submit()" style="width:auto">
                    <option value="">Semua kampus</option>
                    @foreach ($kampusList as $k)
                        <option value="{{ $k }}" @selected($kampusFilter === $k)>{{ $k }}</option>
                    @endforeach
                </select>
            </form>
            <button type="button" class="kecil" onclick="document.getElementById('modal-tambah-ruangan').style.display='flex'">+ Tambah Ruangan</button>
        </div>
    </div>

    <datalist id="daftar-kampus">
        @foreach ($kampusList as $k)
            <option value="{{ $k }}">
        @endforeach
    </datalist>

    <div id="modal-tambah-ruangan" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(15,23,42,.55);align-items:center;justify-content:center;padding:16px" onclick="if(event.target===this)this.style.display='none'">
        <form method="POST" action="{{ route('admin.ruangan.tambah') }}" style="background:#fff;border-radius:14px;max-width:440px;width:100%;padding:22px;box-shadow:0 20px 45px rgba(15,23,42,.25);border-top:4px solid var(--aksen);text-align:left">
            @csrf
            <h3 style="margin:0 0 12px;font-size:17px">Tambah Ruangan Baru</h3>
            <div style="margin-bottom:12px">
                <label>Kampus</label>
                <input name="kampus" value="{{ old('kampus', $kampusFilter ?: 'Kampus A') }}" list="daftar-kampus" placeholder="Mis. Kampus A" required>
            </div>
            <div style="margin-bottom:16px">
                <label>Nama ruangan</label>
                <input name="nama" value="{{ old('nama') }}" placeholder="Mis. Kampus A - RK 304" required>
            </div>
            <div class="baris" style="justify-content:flex-end;gap:8px">
                <button type="button" class="sek kecil" onclick="document.getElementById('modal-tambah-ruangan').style.display='none'">Batal</button>
                <button class="kecil">Simpan Ruangan</button>
            </div>
        </form>
    </div>

    @forelse ($grupRows as $kampusNama => $items)
        <details class="ruang-grup" @if($kampusFilter !== '' || $grupRows->count() === 1) open @endif>
            <summary>
                <div class="baris" style="gap:8px">
                    <span>{{ $kampusNama }}</span>
                    <span class="badge b-biru">{{ $items->count() }} ruangan</span>
                </div>
                <span class="ruang-grup-toggle"></span>
            </summary>
            <div style="padding:12px 16px;display:grid;grid-template-columns:repeat(auto-fill,minmax(290px,1fr));gap:10px">
                @foreach ($items as $row)
                    @php $i = $row['idx']; @endphp
                    <div style="border:1px solid var(--garis);border-radius:10px;padding:10px 12px;background:#fff">
                        <div class="baris antara" style="gap:8px">
                            <span style="font-weight:600;font-size:14px">{{ $row['nama'] }}</span>
                            <div class="baris" style="gap:6px;flex-shrink:0">
                                <button type="button" class="sek kecil" onclick="toggleEditRuang({{ $i }})">Ubah</button>
                                <form method="POST" action="{{ route('admin.ruangan.hapus') }}" onsubmit="return confirm('Hapus ruangan {{ $row['nama'] }}?')">
                                    @csrf @method('DELETE')
                                    <input type="hidden" name="kampus" value="{{ $row['kampus'] }}">
                                    <input type="hidden" name="nama" value="{{ $row['nama'] }}">
                                    <button class="merah kecil">Hapus</button>
                                </form>
                            </div>
                        </div>
                        <div id="edit-ruang-{{ $i }}" style="display:none;margin-top:10px;padding-top:10px;border-top:1px solid var(--garis)">
                            <form method="POST" action="{{ route('admin.ruangan.ubah') }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="kampus_lama" value="{{ $row['kampus'] }}">
                                <input type="hidden" name="nama_lama" value="{{ $row['nama'] }}">
                                <div style="margin-bottom:8px">
                                    <label style="margin-top:0">Kampus</label>
                                    <input name="kampus" value="{{ $row['kampus'] }}" list="daftar-kampus" required>
                                </div>
                                <div style="margin-bottom:8px">
                                    <label style="margin-top:0">Nama ruangan</label>
                                    <input name="nama" value="{{ $row['nama'] }}" required>
                                </div>
                                <div class="baris" style="gap:6px">
                                    <button class="kecil">Simpan</button>
                                    <button type="button" class="sek kecil" onclick="toggleEditRuang({{ $i }})">Batal</button>
                                </div>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        </details>
    @empty
        <p class="muted" style="margin-top:14px">Belum ada data ruangan.</p>
    @endforelse
</div>

<script>
    function toggleEditRuang(idx) {
        const el = document.getElementById('edit-ruang-' + idx);
        if (el) el.style.display = el.style.display === 'none' ? 'block' : 'none';
    }
</script>
@endsection
