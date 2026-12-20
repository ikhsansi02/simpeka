<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard SIMPEKA')</title>

    <link rel="stylesheet" href="{{ asset('css/dashboard-layout.css') }}">
</head>

<body>
    @if (auth()->user()->role === 'admin')
        <aside class="admin-sidebar">
            <div class="sidebar-brand">SIMPEKA<small>Administrasi presensi</small></div>

            <div class="sidebar-caption">Menu Utama</div>

            <nav class="sidebar-menu">
                <a href="{{ route('admin.dashboard') }}"
                   class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                    <span class="menu-icon">▦</span>
                    Dashboard
                </a>

                <a href="{{ route('admin.monitoring-presensi') }}"
                   class="{{ request()->routeIs('admin.monitoring-presensi') ? 'active' : '' }}">
                    <span class="menu-icon">◷</span>
                    Monitoring Presensi
                </a>

                <a href="{{ route('admin.rekam-presensi') }}"
                   class="{{ request()->routeIs('admin.rekam-presensi') ? 'active' : '' }}">
                    <span class="menu-icon">▤</span>
                    Rekam Presensi
                </a>

                <a href="{{ route('admin.karyawan.index') }}"
                   class="{{ request()->routeIs('admin.karyawan.*') ? 'active' : '' }}">
                    <span class="menu-icon">♙</span>
                    Data Karyawan
                </a>

                <a href="{{ route('admin.cuti.index') }}"
                   class="{{ request()->routeIs('admin.cuti.*') ? 'active' : '' }}">
                    <span class="menu-icon">▤</span>
                    Pengajuan Cuti
                </a>

                <a href="{{ route('admin.pengaturan.index') }}"
                   class="{{ request()->routeIs('admin.pengaturan.*') ? 'active' : '' }}">
                    <span class="menu-icon">⚙</span>
                    Pengaturan Kantor
                </a>

                <a href="{{ route('admin.laporan.index') }}"
                   class="{{ request()->routeIs('admin.laporan.*') ? 'active' : '' }}">
                    <span class="menu-icon">▥</span>
                    Laporan
                </a>
            </nav>
            <div class="sidebar-logout">
                <form method="POST" action="{{ route('logout') }}" onsubmit="return confirm('Apakah kamu yakin ingin logout?');">
                    @csrf
                    <button type="submit"><span class="menu-icon">↪</span>Keluar</button>
                </form>
            </div>
        </aside>

        <div class="admin-main">
            <header class="topbar">
                <div class="topbar-meta">
                    <div class="topbar-date">{{ now()->locale('id')->translatedFormat('l, d F Y') }}</div>
                    <div class="topbar-user"><strong>{{ auth()->user()->nama }}</strong><span>Administrator</span></div>
                </div>
            </header>

            <main class="container">
                @yield('content')
            </main>
        </div>
    @else
        <header class="employee-header">
            <div class="brand">SIMPEKA<small>Sistem Informasi Presensi Karyawan</small></div>

            <div class="user-info">
                <span class="user-name">{{ auth()->user()->nama }}</span>

                <form method="POST"
                      action="{{ route('logout') }}"
                      onsubmit="return confirm('Apakah kamu yakin ingin logout?');">
                    @csrf
                    <button type="submit" class="logout-button">
                        Logout
                    </button>
                </form>
            </div>
        </header>

        <main class="employee-main">
            <div class="container">
                @yield('content')
            </div>
        </main>
    @endif
</body>
</html>