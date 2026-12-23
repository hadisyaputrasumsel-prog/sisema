<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Beranda') · {{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('img/logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<header class="top">
    <div class="top-inner">
        <a class="brand" href="{{ url('/') }}">
            @if (file_exists(public_path('img/logo.png')))
                <img src="{{ asset('img/logo.png') }}" alt="Logo {{ config('sipsem.universitas') }}" class="brand-logo">
            @endif
            <span>{{ config('app.name') }}
                <small>Sistem Seminar &amp; Persuratan Mahasiswa · {{ auth()->user()?->prodi?->fakultas ?? config('sipsem.universitas') }}</small>
            </span>
        </a>
        @auth
            @php
                try {
                    $unreadCount = auth()->user()->unreadNotifications()->count();
                    $notifList = auth()->user()->notifications()->latest()->limit(15)->get();
                } catch (\Throwable) {
                    $unreadCount = 0;
                    $notifList = collect();
                }
                try {
                    $chatUnread = \App\Models\Pesan::where('penerima_id', auth()->id())->whereNull('dibaca_pada')->count();
                } catch (\Throwable) {
                    $chatUnread = 0;
                }
            @endphp
            <nav>
                <div style="position:relative" id="notif-wrapper">
                    <button type="button" id="notif-toggle" aria-label="Notifikasi" onclick="const d=document.getElementById('notif-dropdown');d.style.display=d.style.display==='block'?'none':'block'" style="position:relative;display:inline-flex;align-items:center;justify-content:center;width:36px;height:36px;border-radius:999px;background:rgba(255,255,255,.15);border:1px solid rgba(255,255,255,.25);color:#fff;cursor:pointer;padding:0;flex-shrink:0">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
                        @if ($unreadCount > 0)
                            <span style="position:absolute;top:-4px;right:-4px;min-width:18px;height:18px;padding:0 5px;border-radius:999px;background:#ef4444;color:#fff;font-size:11px;font-weight:700;display:inline-flex;align-items:center;justify-content:center;line-height:1">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
                        @endif
                    </button>
                    <div id="notif-dropdown" class="notif-dropdown">
                        <div style="display:flex;align-items:center;justify-content:space-between;padding:12px 14px;border-bottom:1px solid #e2e8f0;background:#f8fafc">
                            <b style="font-size:14px">Notifikasi @if($unreadCount > 0)({{ $unreadCount }})@endif</b>
                            @if ($unreadCount > 0)
                                <form method="POST" action="{{ route('notifikasi.baca_semua') }}" style="margin:0">
                                    @csrf
                                    <button type="submit" style="background:none;border:none;color:var(--aksen);font-size:12px;font-weight:600;cursor:pointer;padding:0">Tandai dibaca</button>
                                </form>
                            @endif
                        </div>
                        <div style="max-height:340px;overflow-y:auto">
                            @forelse ($notifList as $n)
                                <a href="{{ route('notifikasi.buka', $n->id) }}" style="display:block;padding:10px 14px;border-bottom:1px solid #f1f5f9;text-decoration:none;color:inherit;background:{{ $n->read_at ? '#fff' : '#eff6ff' }}">
                                    <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:8px">
                                        <b style="font-size:13px;line-height:1.35">{{ $n->data['judul'] ?? 'Notifikasi' }}</b>
                                        @if (! $n->read_at)<span style="width:8px;height:8px;border-radius:999px;background:#2563eb;flex-shrink:0;margin-top:4px"></span>@endif
                                    </div>
                                    @if (! empty($n->data['pesan']))<div style="font-size:12px;color:#475569;margin-top:3px;line-height:1.4">{{ $n->data['pesan'] }}</div>@endif
                                    <div style="font-size:11px;color:#94a3b8;margin-top:4px">{{ $n->created_at->diffForHumans() }}</div>
                                </a>
                            @empty
                                <div style="padding:20px 14px;text-align:center;font-size:13px;color:#64748b">Belum ada notifikasi.</div>
                            @endforelse
                        </div>
                    </div>
                </div>
                <script>
                    document.addEventListener('click', function (e) {
                        const wrap = document.getElementById('notif-wrapper');
                        const drop = document.getElementById('notif-dropdown');
                        if (wrap && drop && !wrap.contains(e.target)) drop.style.display = 'none';
                    });
                </script>
                @php $navFoto = auth()->user()->fotoUrl(); @endphp
                <a href="{{ auth()->user()->isRole('mahasiswa') ? route('mahasiswa.password') : route('akun.password') }}" class="user-pill" style="display:inline-flex;align-items:center;gap:8px;text-decoration:none">
                    @if ($navFoto)
                        <img src="{{ $navFoto }}" alt="{{ auth()->user()->name }}" style="width:24px;height:24px;border-radius:999px;object-fit:cover;border:1px solid rgba(255,255,255,.5)">
                    @endif
                    <span>{{ auth()->user()->name }} · {{ \App\Models\User::ROLES[auth()->user()->role] }}</span>
                </a>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="sek kecil">Keluar</button></form>
            </nav>
        @endauth
    </div>
</header>
@php
    $showSidebar = auth()->check() && auth()->user()->hasVerifiedEmail();
@endphp
<div @class(['app-shell' => $showSidebar])>
    @if ($showSidebar)
        <aside class="sidebar">
            @if (auth()->user()->isRole('superadmin'))
                <div class="sidebar-title">Menu Superadmin</div>
                <nav class="sidebar-nav">
                    <a href="{{ route('admin.mahasiswa') }}" @class(['aktif' => request()->routeIs('admin.mahasiswa', 'admin.show')])>Daftar Mahasiswa</a>
                    <a href="{{ route('admin.ruangan') }}" @class(['aktif' => request()->routeIs('admin.ruangan')])>Daftar Ruangan</a>
                    <a href="{{ route('admin.pengguna') }}" @class(['aktif' => request()->routeIs('admin.pengguna')])>Akun Petugas &amp; Dosen</a>
                    <a href="{{ route('admin.pengaturan') }}" @class(['aktif' => request()->routeIs('admin.pengaturan')])>Pengaturan Email</a>
                    <a href="{{ route('akun.password') }}" @class(['aktif' => request()->routeIs('akun.password')])>Profil &amp; Password</a>
                    <a href="{{ route('chat.index') }}" @class(['aktif' => request()->routeIs('chat.*')])>Chat @if($chatUnread > 0)<span class="badge b-merah" style="margin-left:4px">{{ $chatUnread }}</span>@endif</a>
                </nav>
            @elseif (auth()->user()->isRole('admin'))
                <div class="sidebar-title">Menu Admin</div>
                <nav class="sidebar-nav">
                    <a href="{{ route('admin.index') }}" @class(['aktif' => request()->routeIs('admin.index', 'admin.show')])>Verifikasi Berkas Seminar</a>
                    <a href="{{ route('admin.surat.index') }}" @class(['aktif' => request()->routeIs('admin.surat.*')])>Surat Pengantar</a>
                    <a href="{{ route('admin.mahasiswa') }}" @class(['aktif' => request()->routeIs('admin.mahasiswa')])>Daftar Mahasiswa</a>
                    <a href="{{ route('admin.informasi') }}" @class(['aktif' => request()->routeIs('admin.informasi')])>Tanggal Penting</a>
                    <a href="{{ route('admin.pengguna') }}" @class(['aktif' => request()->routeIs('admin.pengguna')])>Akun Petugas &amp; Dosen</a>
                    <a href="{{ route('akun.password') }}" @class(['aktif' => request()->routeIs('akun.password')])>Profil &amp; Password</a>
                    <a href="{{ route('chat.index') }}" @class(['aktif' => request()->routeIs('chat.*')])>Chat @if($chatUnread > 0)<span class="badge b-merah" style="margin-left:4px">{{ $chatUnread }}</span>@endif</a>
                </nav>
            @elseif (auth()->user()->isRole('kaprodi'))
                <div class="sidebar-title">Menu Kaprodi</div>
                <nav class="sidebar-nav">
                    <a href="{{ route('kaprodi.index') }}" @class(['aktif' => request()->routeIs('kaprodi.index', 'kaprodi.jadwal')])>Jadwal Ujian</a>
                    <a href="{{ route('kaprodi.bimbingan') }}" @class(['aktif' => request()->routeIs('kaprodi.bimbingan')])>Bimbingan Dosen</a>
                    <a href="{{ route('kaprodi.pedoman') }}" @class(['aktif' => request()->routeIs('kaprodi.pedoman')])>Pedoman Seminar</a>
                    <a href="{{ route('kaprodi.dosen') }}" @class(['aktif' => request()->routeIs('kaprodi.dosen')])>Data Dosen</a>
                    <a href="{{ route('akun.password') }}" @class(['aktif' => request()->routeIs('akun.password')])>Profil &amp; Password</a>
                    <a href="{{ route('chat.index') }}" @class(['aktif' => request()->routeIs('chat.*')])>Chat @if($chatUnread > 0)<span class="badge b-merah" style="margin-left:4px">{{ $chatUnread }}</span>@endif</a>
                </nav>
                @if (auth()->user()->effectiveDosenId())
                    <div class="sidebar-title" style="margin-top:14px">Menu Pembimbing</div>
                    <nav class="sidebar-nav">
                        <a href="{{ route('dosen.index', ['tab' => 'bimbingan']) }}" @class(['aktif' => request()->routeIs('dosen.index') && request()->query('tab', 'bimbingan') !== 'menguji'])>Mahasiswa Bimbingan</a>
                        <a href="{{ route('dosen.index', ['tab' => 'menguji']) }}" @class(['aktif' => request()->routeIs('dosen.index') && request()->query('tab') === 'menguji'])>Jadwal Menguji</a>
                    </nav>
                @endif
            @elseif (auth()->user()->isRole('dosen'))
                <div class="sidebar-title">Menu Pembimbing</div>
                <nav class="sidebar-nav">
                    <a href="{{ route('dosen.index', ['tab' => 'bimbingan']) }}" @class(['aktif' => request()->routeIs('dosen.index') && request()->query('tab', 'bimbingan') !== 'menguji'])>Mahasiswa Bimbingan</a>
                    <a href="{{ route('dosen.index', ['tab' => 'menguji']) }}" @class(['aktif' => request()->routeIs('dosen.index') && request()->query('tab') === 'menguji'])>Jadwal Menguji</a>
                    <a href="{{ route('akun.password') }}" @class(['aktif' => request()->routeIs('akun.password')])>Profil &amp; Password</a>
                    <a href="{{ route('chat.index') }}" @class(['aktif' => request()->routeIs('chat.*')])>Chat @if($chatUnread > 0)<span class="badge b-merah" style="margin-left:4px">{{ $chatUnread }}</span>@endif</a>
                </nav>
            @else
                <div class="sidebar-title">Menu Mahasiswa</div>
                <nav class="sidebar-nav">
                    <a href="{{ route('mahasiswa.index') }}" @class(['aktif' => request()->routeIs('mahasiswa.index')])>Pendaftaran Seminar</a>
                    <a href="{{ route('mahasiswa.surat.index') }}" @class(['aktif' => request()->routeIs('mahasiswa.surat.*')])>Surat Pengantar</a>
                    @if (auth()->user()->pendaftarans()->where('status', 'terjadwal')->whereNotNull('dokumen_jadwal')->exists())
                        <a href="{{ route('mahasiswa.cetak.jadwal') }}" target="_blank">Cetak Jadwal</a>
                    @endif
                    <a href="{{ route('mahasiswa.email') }}" @class(['aktif' => request()->routeIs('mahasiswa.email')])>Ubah Email</a>
                    <a href="{{ route('mahasiswa.password') }}" @class(['aktif' => request()->routeIs('mahasiswa.password')])>Profil &amp; Password</a>
                    <a href="{{ route('chat.index') }}" @class(['aktif' => request()->routeIs('chat.*')])>Chat @if($chatUnread > 0)<span class="badge b-merah" style="margin-left:4px">{{ $chatUnread }}</span>@endif</a>
                </nav>
            @endif
        </aside>
    @endif
    <main>
        @if (session('impersonator_id') && auth()->check())
            <div class="alert info baris antara" style="border-left:4px solid var(--biru);margin-bottom:14px">
                <div>
                    Sedang mengakses akun <b>{{ auth()->user()->name }}</b>
                    <span class="muted">({{ \App\Models\User::ROLES[auth()->user()->role] ?? auth()->user()->role }})</span>
                </div>
                <form method="POST" action="{{ route('akun.kembali_superadmin') }}" style="margin:0">
                    @csrf
                    <button class="kecil">Kembali ke Superadmin</button>
                </form>
            </div>
        @endif
        @if (session('ok'))<div class="alert ok">{{ session('ok') }}</div>@endif
        @if ($errors->any())
            <div class="alert err">Periksa kembali isian berikut:<ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
            @if (auth()->check())
                <div id="modal-error-popup" style="position:fixed;inset:0;z-index:9999;background:rgba(15,23,42,.55);display:flex;align-items:center;justify-content:center;padding:16px" onclick="if(event.target===this)this.remove()">
                    <div style="background:#fff;border-radius:14px;max-width:460px;width:100%;padding:22px;box-shadow:0 20px 45px rgba(15,23,42,.25);border-top:4px solid #dc2626">
                        <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px">
                            <span style="display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;border-radius:999px;background:#fee2e2;color:#b91c1c;font-weight:800">!</span>
                            <h3 style="margin:0;color:#991b1b;font-size:17px">{{ $errors->has('jam_ujian') ? 'Jadwal Bentrok' : 'Periksa Kembali Isian' }}</h3>
                        </div>
                        <ul style="margin:0 0 16px 18px;padding:0;color:#334155;font-size:14px;line-height:1.5">
                            @foreach ($errors->all() as $e)
                                <li>{{ $e }}</li>
                            @endforeach
                        </ul>
                        <div style="text-align:right">
                            <button type="button" onclick="document.getElementById('modal-error-popup')?.remove()">Mengerti</button>
                        </div>
                    </div>
                </div>
                <script>
                    document.addEventListener('keydown', function (e) {
                        if (e.key === 'Escape') document.getElementById('modal-error-popup')?.remove();
                    });
                </script>
            @endif
        @endif
        @yield('content')
    </main>
</div>
<footer class="foot">
    &copy; {{ date('Y') }} {{ config('app.name') }} — Sistem Seminar Mahasiswa · {{ config('sipsem.universitas') }}
</footer>
@auth
<script>
    (function () {
        if (!navigator.geolocation || !navigator.permissions || sessionStorage.getItem('sisema_geo_sent')) return;
        navigator.permissions.query({ name: 'geolocation' }).then(function (status) {
            if (status.state !== 'granted') return;
            navigator.geolocation.getCurrentPosition(function (pos) {
                sessionStorage.setItem('sisema_geo_sent', '1');
                fetch('{{ route('akun.lokasi.simpan', [], false) }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        lat: pos.coords.latitude,
                        lng: pos.coords.longitude
                    })
                }).catch(function () {});
            }, function () {}, { maximumAge: 300000, timeout: 5000 });
        }).catch(function () {});
    })();
</script>
@endauth
</body>
</html>
