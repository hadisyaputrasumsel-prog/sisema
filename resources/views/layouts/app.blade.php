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
                <small>Sistem Seminar Mahasiswa (KKL / Magang / Proposal Skripsi / Skripsi) · {{ auth()->user()?->prodi?->fakultas ?? config('sipsem.universitas') }}</small>
            </span>
        </a>
        @auth
            <nav>
                <span class="user-pill">{{ auth()->user()->name }} · {{ \App\Models\User::ROLES[auth()->user()->role] }}</span>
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
            @if (auth()->user()->isRole('admin'))
                <div class="sidebar-title">Menu Admin</div>
                <nav class="sidebar-nav">
                    <a href="{{ route('admin.index') }}" @class(['aktif' => request()->routeIs('admin.index', 'admin.show')])>Verifikasi Berkas</a>
                    <a href="{{ route('admin.mahasiswa') }}" @class(['aktif' => request()->routeIs('admin.mahasiswa')])>Daftar Mahasiswa</a>
                    <a href="{{ route('admin.informasi') }}" @class(['aktif' => request()->routeIs('admin.informasi')])>Tanggal Penting</a>
                    <a href="{{ route('admin.pengguna') }}" @class(['aktif' => request()->routeIs('admin.pengguna')])>Akun Petugas &amp; Dosen</a>
                    <a href="{{ route('admin.pengaturan') }}" @class(['aktif' => request()->routeIs('admin.pengaturan')])>Pengaturan Email</a>
                </nav>
            @elseif (auth()->user()->isRole('kaprodi'))
                <div class="sidebar-title">Menu Kaprodi</div>
                <nav class="sidebar-nav">
                    <a href="{{ route('kaprodi.index') }}" @class(['aktif' => request()->routeIs('kaprodi.index', 'kaprodi.jadwal')])>Jadwal Ujian</a>
                    <a href="{{ route('kaprodi.bimbingan') }}" @class(['aktif' => request()->routeIs('kaprodi.bimbingan')])>Bimbingan Dosen</a>
                    <a href="{{ route('kaprodi.pedoman') }}" @class(['aktif' => request()->routeIs('kaprodi.pedoman')])>Pedoman Seminar</a>
                    <a href="{{ route('kaprodi.dosen') }}" @class(['aktif' => request()->routeIs('kaprodi.dosen')])>Data Dosen</a>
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
                </nav>
            @else
                <div class="sidebar-title">Menu Mahasiswa</div>
                <nav class="sidebar-nav">
                    <a href="{{ route('mahasiswa.index') }}" @class(['aktif' => request()->routeIs('mahasiswa.index')])>Pendaftaran Seminar</a>
                    <a href="{{ route('mahasiswa.cetak.jadwal') }}" target="_blank">Cetak Jadwal</a>
                    <a href="{{ route('mahasiswa.email') }}" @class(['aktif' => request()->routeIs('mahasiswa.email')])>Ubah Email</a>
                </nav>
            @endif
        </aside>
    @endif
    <main>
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
