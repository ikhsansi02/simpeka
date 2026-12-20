@extends('layouts.dashboard')

@section('title', 'Dashboard Admin - SIMPEKA')

@section('content')
<div class="admin-dashboard">
    <div class="welcome">
        <div>
            <span class="dashboard-eyebrow">RINGKASAN SISTEM</span>
            <h1>Dashboard Admin</h1>
            <p>Selamat datang, {{ auth()->user()->nama }}. Berikut ringkasan aktivitas SIMPEKA hari ini.</p>
        </div>
        <div class="dashboard-date">{{ now()->translatedFormat('l, d F Y') }}</div>
    </div>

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
            <div class="chart-wrap"><canvas id="chartPresensi" height="115"></canvas></div>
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

<style>
.admin-dashboard{display:grid;gap:22px}
.admin-dashboard .welcome{display:flex;justify-content:space-between;align-items:flex-end;gap:16px;margin-bottom:0;background:linear-gradient(120deg,#1e40af 0%,#2563eb 58%,#3b82f6 100%);color:#fff}
.admin-dashboard .welcome h1{margin:5px 0;color:#fff}
.admin-dashboard .welcome p{margin:0;color:#dbeafe;font-size:13px;line-height:1.6}
.dashboard-eyebrow{font-size:10px;letter-spacing:1.3px;font-weight:800;color:#dbeafe}
.dashboard-date{padding:9px 12px;border:1px solid rgba(255,255,255,.3);border-radius:9px;background:rgba(255,255,255,.14);color:#fff;font-size:12px;white-space:nowrap}
.dashboard-section{display:grid;gap:12px}
.section-heading{display:flex;justify-content:space-between;align-items:center;gap:12px}
.section-heading h2{margin:0 0 4px;color:#172554;font-size:16px}
.section-heading p{margin:0;color:#8491a5;font-size:11px}
.section-heading>a{color:#2563eb;font-size:11px;font-weight:700;text-decoration:none;white-space:nowrap}
.section-heading>a:hover{color:#1d4ed8;text-decoration:underline}
.dashboard-stats{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:13px}
.attendance-stats{grid-template-columns:repeat(4,minmax(0,1fr))}
.dashboard-stat{display:flex;align-items:center;gap:13px;min-width:0;padding:17px;border:1px solid #e5eaf1;border-radius:12px;background:#fff}
.dashboard-stat p{margin:0 0 5px;color:#718096;font-size:11px}
.dashboard-stat strong{color:#172554;font-size:25px;line-height:1}
.stat-icon{display:grid;place-items:center;flex:0 0 38px;width:38px;height:38px;border-radius:10px;font-size:18px;font-weight:700}
.stat-icon.blue{background:#eff6ff;color:#2563eb}
.stat-icon.slate{background:#f1f5f9;color:#64748b}
.stat-icon.amber{background:#fffbeb;color:#b45309}
.stat-icon.red{background:#fef2f2;color:#dc2626}
.dashboard-main-grid{display:grid;grid-template-columns:1.15fr 1fr;gap:18px}
.admin-dashboard .panel{min-width:0;padding:19px;border:1px solid #e5eaf1;border-radius:12px;background:#fff;box-shadow:0 2px 8px rgba(15,23,42,.025)}
.chart-wrap{margin-top:18px;min-height:190px}
.dashboard-list{margin-top:12px}
.dashboard-list-item{display:flex;align-items:flex-start;gap:10px;padding:12px 0;border-bottom:1px solid #edf1f5}
.dashboard-list-item:last-child{border-bottom:0}
.list-avatar{display:grid;place-items:center;flex:0 0 32px;width:32px;height:32px;border-radius:50%;background:#eff6ff;color:#2563eb;font-size:12px;font-weight:800}
.list-content{flex:1;min-width:0}
.list-content strong{color:#24334d;font-size:12px}
.list-content p,.list-content small{display:block;margin:3px 0 0;color:#8290a5;font-size:10px;overflow-wrap:anywhere}
.status-pill{display:inline-block;padding:5px 8px;border-radius:20px;background:#f1f5f9;color:#475569;font-size:10px;font-weight:700;white-space:nowrap}
.status-pill.status-disetujui,.status-pill.status-aktif,.status-pill.status-hadir{background:#ecfdf5;color:#047857}
.status-pill.status-menunggu,.status-pill.status-terlambat{background:#fffbeb;color:#b45309}
.status-pill.status-ditolak,.status-pill.status-tidak-hadir,.status-pill.status-nonaktif{background:#fef2f2;color:#b91c1c}
.dashboard-table-wrap{overflow-x:auto;margin-top:14px}
.dashboard-table{width:100%;min-width:600px;border-collapse:collapse}
.dashboard-table th,.dashboard-table td{padding:12px;text-align:left;border-bottom:1px solid #edf1f5;font-size:11px}
.dashboard-table th{background:#f8fafc;color:#718096;font-size:10px}
.dashboard-table td{color:#475569}
.dashboard-table td strong{color:#24334d}
.dashboard-empty{padding:20px!important;text-align:center;color:#94a3b8;font-size:11px}
.dashboard-table-panel{overflow:hidden}
@media(max-width:1050px){.attendance-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.dashboard-main-grid{grid-template-columns:1fr}}
@media(max-width:650px){.admin-dashboard{gap:17px}.admin-dashboard .welcome{align-items:flex-start;flex-direction:column}.dashboard-date{white-space:normal}.dashboard-stats,.attendance-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.dashboard-stat{padding:13px;gap:9px}.stat-icon{flex-basis:32px;width:32px;height:32px}.dashboard-stat strong{font-size:21px}.admin-dashboard .panel{padding:14px}.section-heading{align-items:flex-start}.section-heading>a{white-space:normal;text-align:right}}
</style>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const chartElement = document.getElementById('chartPresensi');
if (chartElement) {
    new Chart(chartElement, {
        type: 'bar',
        data: {
            labels: @json($grafikPresensi->pluck('label')),
            datasets: [{ label: 'Presensi masuk', data: @json($grafikPresensi->pluck('total')), backgroundColor: '#4f83e5', borderRadius: 6, maxBarThickness: 38 }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } }, x: { grid: { display: false } } }
        }
    });
}
</script>
@endsection
