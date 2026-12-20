<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard SIMPEKA')</title>

    <style>
        * {
            box-sizing: border-box;
        }

        :root {
            --navy: #172554;
            --blue: #2563eb;
            --blue-light: #eff6ff;
            --background: #f4f7fc;
            --text: #1e293b;
            --muted: #64748b;
            --border: #e2e8f0;
            --white: #ffffff;
        }

        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            color: var(--text);
            background: var(--background);
        }

        button, a {
            font: inherit;
        }

        a {
            text-decoration: none;
        }

        /* SIDEBAR ADMIN */
        .admin-sidebar{position:fixed;inset:0 auto 0 0;width:210px;padding:24px 12px 16px;background:#fff;color:#334155;border-right:1px solid #e8edf3;display:flex;flex-direction:column;z-index:10}
        .sidebar-brand{padding:0 10px 34px;color:#2563eb;font-size:25px;font-weight:800;letter-spacing:-.7px}
        .sidebar-brand small{display:block;margin-top:4px;color:#94a3b8;font-size:10px;font-weight:400;letter-spacing:0}
        .sidebar-caption{margin:0 10px 12px;color:#94a3b8;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px}
        .sidebar-menu{display:flex;flex-direction:column;gap:5px}
        .sidebar-menu a{display:flex;align-items:center;gap:10px;padding:10px;border-radius:8px;color:#475569;font-size:12px;transition:background .2s,color .2s}
        .sidebar-menu a:hover,.sidebar-menu a.active{color:#2563eb;background:#eff6ff}
        .sidebar-menu a.active{box-shadow:inset 3px 0 #2563eb}
        .menu-icon{width:19px;text-align:center;font-size:16px}
        .sidebar-logout{margin-top:auto;padding:16px 8px 0;border-top:1px solid #eef2f6}
        .sidebar-logout button{display:flex;align-items:center;gap:10px;width:100%;padding:10px;border:0;border-radius:8px;background:transparent;color:#64748b;text-align:left;font-size:12px;cursor:pointer}
        .sidebar-logout button:hover{background:#f8fafc;color:#dc2626}

        /* AREA UTAMA ADMIN */
        .admin-main {
            min-height: 100vh;
            margin-left: 210px;
        }

        .topbar{min-height:60px;display:flex;justify-content:flex-end;align-items:center;gap:16px;padding:10px 22px;background:#fff;border-bottom:1px solid #e8edf3}
        .topbar-title{font-size:15px;font-weight:700;color:#1e293b}
        .topbar-meta{display:flex;align-items:center;justify-content:flex-end;gap:20px;margin-left:auto;color:#64748b;font-size:11px}
        .topbar-date{padding-right:20px;border-right:1px solid #e8edf3;white-space:nowrap}
        .topbar-user{display:grid;gap:3px;min-width:145px}
        .topbar-user strong{color:#1e293b;font-size:11px}
        .topbar-user span{color:#94a3b8;font-size:10px}

        .container {
            width: 100%;
            max-width: 1600px;
            margin: 0 auto;
            padding: 20px 22px 26px;
        }

        /* BANNER SAMBUTAN */
        .welcome {
            margin-bottom: 24px;
            padding: 28px 30px;
            border: none;
            border-radius: 14px;
            background: linear-gradient(120deg, #1d4ed8, #3b82f6);
            color: white;
            box-shadow: 0 5px 16px rgba(37, 99, 235, .12);
        }

        .welcome h1,
        .welcome h2 {
            margin: 0 0 12px;
        }

        .welcome h1 {
            font-size: 27px;
        }

        .welcome p {
            margin: 8px 0;
            line-height: 1.6;
        }

        .welcome .muted {
            color: #e0ecff;
        }

        /* KARTU STATISTIK */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 24px;
        }

        .stat-card {
            min-width: 0;
            padding: 23px;
            border: 1px solid var(--border);
            border-radius: 12px;
            background: white;
            box-shadow: 0 3px 10px rgba(15, 23, 42, .035);
        }

        .stat-card p {
            margin: 0 0 14px;
            color: var(--muted);
            font-size: 14px;
            line-height: 1.5;
        }

        .stat-card h2 {
            margin: 0;
            color: var(--navy);
            font-size: 30px;
        }

        /* PANEL GRAFIK DAN DATA */
        .panel {
            min-width: 0;
            margin-bottom: 24px;
            padding: 24px;
            border: 1px solid var(--border);
            border-radius: 12px;
            background: white;
            box-shadow: 0 3px 10px rgba(15, 23, 42, .035);
        }

        .panel h2 {
            margin: 0 0 22px;
            font-size: 18px;
        }

        .chart-list {
            display: flex;
            flex-direction: column;
            gap: 18px;
        }

        .chart-item {
            display: grid;
            grid-template-columns: 55px minmax(0, 1fr) 35px;
            align-items: center;
            gap: 12px;
            font-size: 13px;
        }

        .chart-track {
            height: 12px;
            overflow: hidden;
            border-radius: 20px;
            background: #e8eef8;
        }

        .chart-bar {
            height: 100%;
            min-width: 0;
            border-radius: 20px;
            background: var(--blue);
        }

        .list-item {
            padding: 15px 0;
            border-bottom: 1px solid #edf0f5;
            line-height: 1.6;
            overflow-wrap: anywhere;
        }

        .list-item:last-child {
            border-bottom: none;
        }

        .list-item strong {
            font-size: 14px;
        }

        .list-item p {
            margin: 5px 0;
            color: var(--muted);
            font-size: 13px;
        }

        .list-item span {
            display: inline-block;
            margin-top: 4px;
            padding: 4px 9px;
            border-radius: 20px;
            background: var(--blue-light);
            color: #1d4ed8;
            font-size: 12px;
        }

        .muted {
            color: var(--muted);
        }

        /* KONSISTENSI HALAMAN ADMIN */
        .admin-main .container {
            max-width: 1800px;
            padding: 26px 30px 38px;
        }

        .admin-main .welcome {
            margin-bottom: 20px;
            padding: 26px 30px;
            border-radius: 12px;
        }

        .admin-main .welcome h1,
        .admin-main .welcome h2 {
            margin-bottom: 8px;
            font-size: 23px;
            line-height: 1.3;
        }

        .admin-main .welcome p {
            margin: 0;
            font-size: 13px;
            line-height: 1.65;
        }

        .admin-main .panel {
            padding: 22px;
            margin-bottom: 20px;
            border-radius: 12px;
        }

        .admin-main .panel h2 {
            margin-bottom: 14px;
        }

        .admin-main .stats-grid {
            gap: 16px;
            margin-bottom: 20px;
        }

        .admin-main .stat-card {
            padding: 20px;
        }

        .admin-main .stat-card p {
            margin-bottom: 10px;
            font-size: 13px;
        }

        .admin-main .stat-card h2 {
            font-size: 28px;
        }

        /* HEADING HALAMAN ADMIN TANPA BANNER */
        .admin-main .page-intro {
            margin: 0 0 22px;
            padding: 0;
            background: transparent;
            color: var(--text);
        }
        .admin-main .page-intro h1 {
            margin: 0 0 6px;
            color: #172554;
            font-size: 24px;
            font-weight: 700;
            line-height: 1.3;
            letter-spacing: -.45px;
        }
        .admin-main .page-intro p {
            margin: 0;
            color: #64748b;
            font-size: 13px;
            line-height: 1.6;
        }
        @media (max-width: 700px) {
            .admin-main .page-intro { margin-bottom: 18px; }
            .admin-main .page-intro h1 { font-size: 21px; }
            .admin-main .page-intro p { font-size: 12px; }
        }

        /* TAMPILAN KARYAWAN */
        /* TAMPILAN KARYAWAN */
        .employee-header {
            min-height: 76px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 24px;
            padding: 14px clamp(22px, 4vw, 64px);
            background: #fff;
            border-bottom: 1px solid var(--border);
        }

        .employee-header .brand {
            flex: 0 0 auto;
            color: var(--navy);
            font-size: 23px;
            font-weight: 800;
            letter-spacing: -.5px;
        }

        .employee-header .brand small {
            display: block;
            margin-top: 4px;
            color: var(--muted);
            font-size: 12px;
            font-weight: 500;
            letter-spacing: 0;
        }

        .employee-header .user-info {
            display: flex;
            flex: 0 1 auto;
            align-items: center;
            justify-content: flex-end;
            gap: 16px;
            min-width: 0;
            margin-left: auto;
            font-size: 14px;
        }

        .employee-header .user-info form {
            flex: 0 0 auto;
            margin: 0;
        }

        .employee-header .user-name {
            display: block;
            max-width: min(320px, 28vw);
            overflow: hidden;
            color: #334155;
            font-size: 14px;
            font-weight: 600;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .employee-header .logout-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 40px;
            padding: 9px 16px;
            border: 1px solid #dbeafe;
            border-radius: 8px;
            background: var(--blue-light);
            color: var(--blue);
            font-size: 13px;
            font-weight: 700;
            white-space: nowrap;
            cursor: pointer;
            transition: background .2s, color .2s;
        }

        .employee-header .logout-button:hover {
            background: var(--blue);
            color: #fff;
        }

        .employee-main .container {
            width: 100%;
            max-width: 1440px;
            margin: 0 auto;
            padding: 30px clamp(22px, 4vw, 64px) 42px;
        }

        /* RESPONSIVE */
        @media (max-width: 1100px) {
            .stats-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .container {
                padding: 24px 20px 32px;
            }

            .topbar {
                padding: 16px 20px;
            }
        }

        @media (max-width: 700px) {
            .employee-header {
                min-height: 0;
                align-items: flex-start;
                flex-direction: column;
                gap: 14px;
                padding: 16px 18px;
            }

            .employee-header .brand { font-size: 21px; }
            .employee-header .brand small { font-size: 11px; }
            .employee-header .user-info {
                width: 100%;
                justify-content: space-between;
                gap: 12px;
                margin-left: 0;
            }
            .employee-header .user-name {
                max-width: calc(100vw - 130px);
                font-size: 13px;
            }
            .employee-header .logout-button {
                min-height: 38px;
                padding: 8px 13px;
                font-size: 12px;
            }
            .employee-main .container {
                padding: 22px 18px 30px;
            }

            .admin-sidebar{position:static;width:100%;min-height:auto;padding:14px;display:block}
            .sidebar-brand{padding:4px 8px 14px;font-size:22px}
            .sidebar-logout{margin-top:12px;padding:8px 0 0}
            .sidebar-logout form{display:flex;justify-content:flex-start}
            .sidebar-logout button{width:auto}

            .sidebar-caption {
                display: none;
            }

            .sidebar-menu {
                flex-direction: row;
                gap: 8px;
                overflow-x: auto;
                padding-bottom: 4px;
            }

            .sidebar-menu a {
                flex: 0 0 auto;
                padding: 10px 12px;
            }

            .admin-main {
                margin-left: 0;
            }

            .topbar {
                min-height: 64px;
                padding: 14px 16px;
            }

            .topbar-title {
                font-size: 16px;
            }

            .user-info {
                gap: 9px;
                font-size: 12px;
            }

            .logout-button {
                padding: 8px 10px;
                font-size: 12px;
            }

            .admin-main .container {
                padding: 20px 18px 30px;
            }

            .admin-main .welcome {
                padding: 22px;
                margin-bottom: 16px;
            }

            .admin-main .panel {
                padding: 18px;
                margin-bottom: 16px;
            }

            .welcome {
                padding: 22px;
            }

            .welcome h1 {
                font-size: 23px;
            }

            .stats-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 12px;
            }

            .stat-card {
                padding: 17px;
            }

            .stat-card h2 {
                font-size: 25px;
            }

            .stat-card p {
                font-size: 12px;
            }

            .panel {
                padding: 18px;
            }
        }

        @media (max-width: 380px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }

            .user-name {
                max-width: 100px;
                overflow-wrap: anywhere;
            }
        }
    </style>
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