@extends('layouts.app')
@section('title', 'Lokasi Pengguna Terakhir')
@section('content')
<div class="card">
    <div class="baris antara">
        <div>
            <h1 style="margin:0">Lokasi &amp; Aktivitas Pengguna Terakhir</h1>
            <p class="muted" style="margin:4px 0 0">Menampilkan waktu aktif terakhir, alamat IP, perkiraan lokasi / GPS, dan perangkat yang digunakan pengguna saat mengakses aplikasi.</p>
        </div>
        <form method="GET" class="baris">
            <select name="role" onchange="this.form.submit()" style="width:auto">
                <option value="">Semua peran</option>
                @foreach (\App\Models\User::ROLES as $rk => $rl)
                    <option value="{{ $rk }}" @selected($role === $rk)>{{ $rl }}</option>
                @endforeach
            </select>
            <input name="cari" value="{{ $cari }}" placeholder="Cari nama / NIM / email / IP" style="width:210px">
            <button class="sek kecil">Cari</button>
        </form>
    </div>

    <div class="table-wrap" style="margin-top:14px">
        <table>
            <tr>
                <th>Pengguna</th>
                <th>Peran</th>
                <th>Terakhir Aktif</th>
                <th>Alamat IP &amp; Lokasi</th>
                <th>Perangkat / Browser</th>
            </tr>
            @forelse ($users as $u)
            <tr>
                <td>
                    <b>{{ $u->name }}</b>
                    <div class="muted" style="font-size:12.5px">
                        {{ $u->email }}
                        @if ($u->nim) · NIM: {{ $u->nim }} @endif
                        @if ($u->prodi) · {{ $u->prodi->nama }} @endif
                    </div>
                </td>
                <td><span class="badge b-biru">{{ \App\Models\User::ROLES[$u->role] ?? ucfirst($u->role) }}</span></td>
                <td>
                    @if ($u->last_seen_at)
                        @if ($u->last_seen_at->gt(now()->subMinutes(5)))
                            <span class="badge b-hijau">Aktif ({{ $u->last_seen_at->diffForHumans() }})</span>
                        @else
                            <div>{{ $u->last_seen_at->diffForHumans() }}</div>
                        @endif
                        <div class="muted" style="font-size:12px;margin-top:2px">{{ $u->last_seen_at->translatedFormat('j M Y H:i:s') }}</div>
                    @else
                        <span class="muted">Belum tercatat</span>
                    @endif
                </td>
                <td style="white-space:normal;min-width:220px">
                    @if ($u->last_ip)
                        <div><b>{{ $u->last_ip }}</b></div>
                    @else
                        <span class="muted">-</span>
                    @endif
                    @if ($u->last_location_label)
                        <div class="muted" style="font-size:12.5px;margin-top:2px">{{ $u->last_location_label }}</div>
                    @endif
                    <div class="baris" style="gap:6px;margin-top:6px">
                        @if ($u->last_lat && $u->last_lng)
                            <a class="btn sek kecil" target="_blank" href="https://www.google.com/maps?q={{ $u->last_lat }},{{ $u->last_lng }}">Buka Maps</a>
                        @endif
                        @if ($u->last_ip)
                            <form method="POST" action="{{ route('admin.lokasi.cek_ip', $u) }}">
                                @csrf
                                <button class="sek kecil">Cek Lokasi IP</button>
                            </form>
                        @endif
                    </div>
                </td>
                <td style="white-space:normal;max-width:260px;font-size:12.5px" class="muted">
                    {{ $u->last_user_agent ?: '-' }}
                </td>
            </tr>
            @empty
            <tr><td colspan="5" class="muted" style="text-align:center;padding:18px">Tidak ada data pengguna.</td></tr>
            @endforelse
        </table>
    </div>

    <div class="pagination baris">
        @if ($users->previousPageUrl())<a class="btn sek kecil" href="{{ $users->previousPageUrl() }}">&laquo; Sebelumnya</a>@endif
        @if ($users->nextPageUrl())<a class="btn sek kecil" href="{{ $users->nextPageUrl() }}">Berikutnya &raquo;</a>@endif
    </div>
</div>
@endsection
