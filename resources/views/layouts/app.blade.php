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
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ @filemtime(public_path('css/app.css')) ?: 1 }}">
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
        @php
            $navIcons = [
                'doc' => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>',
                'mail' => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/></svg>',
                'users' => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
                'cal' => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>',
                'room' => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/></svg>',
                'user' => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>',
                'chat' => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>',
                'book' => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>',
                'log' => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 8v4l3 3"/><circle cx="12" cy="12" r="9"/></svg>',
            ];
        @endphp
        <aside class="sidebar role-{{ auth()->user()->role }}">
            @if (auth()->user()->isRole('superadmin'))
                <div class="sidebar-title">Menu Superadmin</div>
                <nav class="sidebar-nav">
                    <a href="{{ route('admin.mahasiswa') }}" @class(['aktif' => request()->routeIs('admin.mahasiswa', 'admin.show')])><span class="nav-ico c-teal">{!! $navIcons['users'] !!}</span>Daftar Mahasiswa</a>
                    <a href="{{ route('admin.ruangan') }}" @class(['aktif' => request()->routeIs('admin.ruangan')])><span class="nav-ico c-amber">{!! $navIcons['room'] !!}</span>Daftar Ruangan</a>
                    <a href="{{ route('admin.pengguna') }}" @class(['aktif' => request()->routeIs('admin.pengguna')])><span class="nav-ico c-biru">{!! $navIcons['users'] !!}</span>Akun Petugas &amp; Dosen</a>
                    <a href="{{ route('admin.pengaturan') }}" @class(['aktif' => request()->routeIs('admin.pengaturan')])><span class="nav-ico c-slate">{!! $navIcons['mail'] !!}</span>Pengaturan Email</a>
                    <a href="{{ route('admin.audit_log') }}" @class(['aktif' => request()->routeIs('admin.audit_log')])><span class="nav-ico c-indigo">{!! $navIcons['log'] !!}</span>Audit Log</a>
                    <a href="{{ route('akun.password') }}" @class(['aktif' => request()->routeIs('akun.password')])><span class="nav-ico c-slate">{!! $navIcons['user'] !!}</span>Profil &amp; Password</a>
                    <a href="{{ route('chat.index') }}" @class(['aktif' => request()->routeIs('chat.*')])><span class="nav-ico c-indigo">{!! $navIcons['chat'] !!}</span>Chat @if($chatUnread > 0)<span class="badge b-merah" style="margin-left:auto">{{ $chatUnread }}</span>@endif</a>
                </nav>
            @elseif (auth()->user()->isRole('admin'))
                <div class="sidebar-title">Menu Admin</div>
                <nav class="sidebar-nav">
                    <a href="{{ route('admin.index') }}" @class(['aktif' => request()->routeIs('admin.index', 'admin.show')])><span class="nav-ico c-biru">{!! $navIcons['doc'] !!}</span>Verifikasi Berkas</a>
                    <a href="{{ route('admin.surat.index') }}" @class(['aktif' => request()->routeIs('admin.surat.*')])><span class="nav-ico c-amber">{!! $navIcons['mail'] !!}</span>Surat Pengantar</a>
                    <a href="{{ route('admin.mahasiswa') }}" @class(['aktif' => request()->routeIs('admin.mahasiswa')])><span class="nav-ico c-teal">{!! $navIcons['users'] !!}</span>Daftar Mahasiswa</a>
                    <a href="{{ route('admin.informasi') }}" @class(['aktif' => request()->routeIs('admin.informasi')])><span class="nav-ico c-amber">{!! $navIcons['cal'] !!}</span>Tanggal Penting</a>
                    <a href="{{ route('admin.pengguna') }}" @class(['aktif' => request()->routeIs('admin.pengguna')])><span class="nav-ico c-teal">{!! $navIcons['users'] !!}</span>Akun Petugas &amp; Dosen</a>
                    <a href="{{ route('admin.audit_log') }}" @class(['aktif' => request()->routeIs('admin.audit_log')])><span class="nav-ico c-indigo">{!! $navIcons['log'] !!}</span>Audit Log</a>
                    <a href="{{ route('akun.password') }}" @class(['aktif' => request()->routeIs('akun.password')])><span class="nav-ico c-slate">{!! $navIcons['user'] !!}</span>Profil &amp; Password</a>
                    <a href="{{ route('chat.index') }}" @class(['aktif' => request()->routeIs('chat.*')])><span class="nav-ico c-indigo">{!! $navIcons['chat'] !!}</span>Chat @if($chatUnread > 0)<span class="badge b-merah" style="margin-left:auto">{{ $chatUnread }}</span>@endif</a>
                </nav>
            @elseif (auth()->user()->isRole('kaprodi'))
                <div class="sidebar-title">Menu Kaprodi</div>
                <nav class="sidebar-nav">
                    <a href="{{ route('kaprodi.index') }}" @class(['aktif' => request()->routeIs('kaprodi.index', 'kaprodi.jadwal')])><span class="nav-ico c-biru">{!! $navIcons['cal'] !!}</span>Jadwal Ujian</a>
                    <a href="{{ route('kaprodi.bimbingan') }}" @class(['aktif' => request()->routeIs('kaprodi.bimbingan')])><span class="nav-ico c-teal">{!! $navIcons['users'] !!}</span>Bimbingan Dosen</a>
                    <a href="{{ route('kaprodi.pedoman') }}" @class(['aktif' => request()->routeIs('kaprodi.pedoman')])><span class="nav-ico c-amber">{!! $navIcons['book'] !!}</span>Pedoman Seminar</a>
                    <a href="{{ route('kaprodi.dosen') }}" @class(['aktif' => request()->routeIs('kaprodi.dosen')])><span class="nav-ico c-hijau">{!! $navIcons['users'] !!}</span>Data Dosen</a>
                    <a href="{{ route('akun.password') }}" @class(['aktif' => request()->routeIs('akun.password')])><span class="nav-ico c-slate">{!! $navIcons['user'] !!}</span>Profil &amp; Password</a>
                    <a href="{{ route('chat.index') }}" @class(['aktif' => request()->routeIs('chat.*')])><span class="nav-ico c-indigo">{!! $navIcons['chat'] !!}</span>Chat @if($chatUnread > 0)<span class="badge b-merah" style="margin-left:auto">{{ $chatUnread }}</span>@endif</a>
                </nav>
                @if (auth()->user()->effectiveDosenId())
                    <div class="sidebar-title" style="margin-top:14px">Menu Pembimbing</div>
                    <nav class="sidebar-nav">
                        <a href="{{ route('dosen.index', ['tab' => 'bimbingan']) }}" @class(['aktif' => request()->routeIs('dosen.index') && request()->query('tab', 'bimbingan') !== 'menguji'])><span class="nav-ico c-hijau">{!! $navIcons['users'] !!}</span>Mahasiswa Bimbingan</a>
                        <a href="{{ route('dosen.index', ['tab' => 'menguji']) }}" @class(['aktif' => request()->routeIs('dosen.index') && request()->query('tab') === 'menguji'])><span class="nav-ico c-biru">{!! $navIcons['cal'] !!}</span>Jadwal Menguji</a>
                    </nav>
                @endif
            @elseif (auth()->user()->isRole('dosen'))
                <div class="sidebar-title">Menu Pembimbing</div>
                <nav class="sidebar-nav">
                    <a href="{{ route('dosen.index', ['tab' => 'bimbingan']) }}" @class(['aktif' => request()->routeIs('dosen.index') && request()->query('tab', 'bimbingan') !== 'menguji'])><span class="nav-ico c-hijau">{!! $navIcons['users'] !!}</span>Mahasiswa Bimbingan</a>
                    <a href="{{ route('dosen.index', ['tab' => 'menguji']) }}" @class(['aktif' => request()->routeIs('dosen.index') && request()->query('tab') === 'menguji'])><span class="nav-ico c-biru">{!! $navIcons['cal'] !!}</span>Jadwal Menguji</a>
                    <a href="{{ route('akun.password') }}" @class(['aktif' => request()->routeIs('akun.password')])><span class="nav-ico c-slate">{!! $navIcons['user'] !!}</span>Profil &amp; Password</a>
                    <a href="{{ route('chat.index') }}" @class(['aktif' => request()->routeIs('chat.*')])><span class="nav-ico c-indigo">{!! $navIcons['chat'] !!}</span>Chat @if($chatUnread > 0)<span class="badge b-merah" style="margin-left:auto">{{ $chatUnread }}</span>@endif</a>
                </nav>
            @else
                <div class="sidebar-title">Menu Mahasiswa</div>
                <nav class="sidebar-nav">
                    <a href="{{ route('mahasiswa.index') }}" @class(['aktif' => request()->routeIs('mahasiswa.index')])><span class="nav-ico c-biru">{!! $navIcons['doc'] !!}</span>Pendaftaran Seminar</a>
                    <a href="{{ route('mahasiswa.surat.index') }}" @class(['aktif' => request()->routeIs('mahasiswa.surat.*')])><span class="nav-ico c-amber">{!! $navIcons['mail'] !!}</span>Surat Pengantar</a>
                    @if (auth()->user()->pendaftarans()->where('status', 'terjadwal')->whereNotNull('dokumen_jadwal')->exists())
                        <a href="{{ route('mahasiswa.cetak.jadwal') }}" target="_blank"><span class="nav-ico c-teal">{!! $navIcons['cal'] !!}</span>Cetak Jadwal</a>
                    @endif
                    <a href="{{ route('mahasiswa.email') }}" @class(['aktif' => request()->routeIs('mahasiswa.email')])><span class="nav-ico c-slate">{!! $navIcons['mail'] !!}</span>Ubah Email</a>
                    <a href="{{ route('mahasiswa.password') }}" @class(['aktif' => request()->routeIs('mahasiswa.password')])><span class="nav-ico c-slate">{!! $navIcons['user'] !!}</span>Profil &amp; Password</a>
                    <a href="{{ route('chat.index') }}" @class(['aktif' => request()->routeIs('chat.*')])><span class="nav-ico c-indigo">{!! $navIcons['chat'] !!}</span>Chat @if($chatUnread > 0)<span class="badge b-merah" style="margin-left:auto">{{ $chatUnread }}</span>@endif</a>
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
</body>
</html>
