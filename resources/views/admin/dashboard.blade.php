@extends('layouts.dashboard')

@section('title', 'Dashboard Admin - SIMPEKA')

@section('content')
<div class="admin-dashboard">
    @include('admin.partials.page-intro', [
        'title' => 'Dashboard Admin',
        'description' => 'Ringkasan aktivitas, kehadiran, dan informasi operasional SIMPEKA hari ini.',
    ])

    <section class="dashboard-section">
        <div class="section-heading"><div><h2>Ringkasan Karyawan</h2><p>Informasi akun karyawan yang terdaftar.</p></div>
            <a href="{{ route('admin.karyawan.index') }}">Kelola karyawan <span>→</span></a>
        </div>
        <div class="dashboard-stats">
            <article class="dashboard-stat"><span class="stat-icon blue">♙</span><div><p>Karyawan Aktif</p><strong>{{ $jumlahKaryawan }}</strong></div></article>
            <article class="dashboard-stat"><span class="stat-icon slate">♙</span><div><p>Akun Nonaktif</p><strong>{{ $jumlahAkunNonaktif }}</strong></div></article>
        </div>
    </section>

    <section class="dashboard-section">
        <div class="section-heading"><div><h2>Presensi Hari Ini</h2><p>Ringkasan kehadiran berdasarkan catatan presensi.</p></div>
            <a href="{{ route('admin.monitoring-presensi') }}">Buka monitoring <span>→</span></a>
        </div>
        <div class="dashboard-stats attendance-stats">
            <article class="dashboard-stat"><span class="stat-icon blue">✓</span><div><p>Sudah Presensi Masuk</p><strong>{{ $hadirHariIni }}</strong></div></article>
            <article class="dashboard-stat"><span class="stat-icon amber">◷</span><div><p>Terlambat</p><strong>{{ $terlambatHariIni }}</strong></div></article>
            <article class="dashboard-stat"><span class="stat-icon red">!</span><div><p>Tidak Hadir</p><strong>{{ $tidakHadirHariIni }}</strong></div></article>
            <article class="dashboard-stat"><span class="stat-icon amber">▤</span><div><p>Pengajuan Cuti Menunggu</p><strong>{{ $cutiMenunggu }}</strong></div></article>
        </div>
    </section>

    <div class="dashboard-main-grid">
        <section class="panel dashboard-chart-panel">
            <div class="section-heading"><div><h2>Tren Presensi</h2><p>Jumlah karyawan yang melakukan presensi masuk selama 7 hari terakhir.</p></div></div>
            <div class="chart-wrap"><canvas id="chartPresensi" height="115" data-labels='@json($grafikPresensi->pluck('label'))' data-values='@json($grafikPresensi->pluck('total'))'></canvas></div>
        </section>
        <section class="panel">
            <div class="section-heading"><div><h2>Pengajuan Cuti Terbaru</h2><p>Permohonan yang terakhir diajukan.</p></div><a href="{{ route('admin.cuti.index') }}">Lihat semua →</a></div>
            <div class="dashboard-list">
                @forelse($cutiTerbaru as $cuti)
                    <div class="dashboard-list-item">
                        <div class="list-avatar">{{ strtoupper(substr($cuti->pengguna?->nama ?? '?', 0, 1)) }}</div>
                        <div class="list-content"><strong>{{ $cuti->pengguna?->nama ?? 'Akun tidak tersedia' }}</strong><p>{{ $cuti->jenis_cuti ?? 'Permohonan' }} · {{ $cuti->tanggal_mulai->format('d/m/Y') }} – {{ $cuti->tanggal_selesai->format('d/m/Y') }}</p><small>{{ $cuti->alasan }}</small></div>
                        <span class="status-pill status-{{ \Illuminate\Support\Str::slug($cuti->status) }}">{{ $cuti->status }}</span>
                    </div>
                @empty <p class="dashboard-empty">Belum ada pengajuan cuti.</p> @endforelse
            </div>
        </section>
    </div>

    <section class="panel dashboard-table-panel">
        <div class="section-heading"><div><h2>Aktivitas Presensi Hari Ini</h2><p>Catatan presensi terbaru dari seluruh karyawan.</p></div><a href="{{ route('admin.rekam-presensi') }}">Buka rekam presensi →</a></div>
        <div class="dashboard-table-wrap">
            <table class="dashboard-table">
                <thead><tr><th>Karyawan</th><th>Jam Masuk</th><th>Jam Pulang</th><th>Status</th><th>Keterlambatan</th></tr></thead>
                <tbody>
                @forelse($presensiTerbaru as $item)
                    <tr>
                        <td><strong>{{ $item->pengguna?->nama ?? 'Akun tidak tersedia' }}</strong></td>
                        <td>{{ $item->waktu_masuk?->format('H:i') ?? '—' }}</td>
                        <td>{{ $item->waktu_pulang?->format('H:i') ?? '—' }}</td>
                        <td><span class="status-pill status-{{ \Illuminate\Support\Str::slug($item->status_kehadiran) }}">{{ $item->status_kehadiran }}</span></td>
                        <td>{{ $item->menit_terlambat }} menit</td>
                    </tr>
                @empty <tr><td colspan="5" class="dashboard-empty">Belum ada catatan presensi hari ini.</td></tr> @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel dashboard-table-panel">
        <div class="section-heading"><div><h2>Karyawan Terbaru</h2><p>Akun karyawan yang terakhir ditambahkan.</p></div><a href="{{ route('admin.karyawan.index') }}">Lihat data karyawan →</a></div>
        <div class="dashboard-table-wrap">
            <table class="dashboard-table">
                <thead><tr><th>Nama</th><th>Email</th><th>Status Akun</th></tr></thead>
                <tbody>
                @forelse($karyawanTerbaru as $karyawan)
                    <tr><td><strong>{{ $karyawan->nama }}</strong></td><td>{{ $karyawan->email }}</td><td><span class="status-pill status-{{ \Illuminate\Support\Str::slug($karyawan->status_akun) }}">{{ $karyawan->status_akun }}</span></td></tr>
                @empty <tr><td colspan="3" class="dashboard-empty">Belum ada data karyawan.</td></tr> @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

<link rel="stylesheet" href="{{ asset('css/admin-dashboard.css') }}">
<script src="https://cdn.jsdelivr.net/npm/chart.js" defer></script>
<script src="{{ asset('js/admin-dashboard.js') }}" defer></script>
@endsection
