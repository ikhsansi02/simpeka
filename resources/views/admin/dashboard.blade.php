@extends('layouts.dashboard')

@section('title', 'Dashboard Admin - SIMPEKA')

@section('content')
<div class="welcome"><h1>Dashboard Admin</h1><p>Selamat datang, {{ auth()->user()->nama }}!</p></div>
<div class="stats-grid">
    <div class="stat-card"><p>Karyawan Aktif</p><h2>{{ $jumlahKaryawan }}</h2></div>
    <div class="stat-card"><p>Presensi Hari Ini</p><h2>{{ $hadirHariIni }}</h2></div>
    <div class="stat-card"><p>Terlambat Hari Ini</p><h2>{{ $terlambatHariIni }}</h2></div>
    <div class="stat-card"><p>Cuti Menunggu</p><h2>{{ $cutiMenunggu }}</h2></div>
</div>
<div class="panel"><h2>Grafik Presensi 7 Hari Terakhir</h2><canvas id="chartPresensi" height="90"></canvas></div>
<div class="dashboard-columns">
    <div class="panel"><h2>Pengajuan Cuti Terbaru</h2>
        @forelse($cutiTerbaru as $cuti)
            <div class="list-item"><strong>{{ $cuti->pengguna?->nama ?? 'Akun tidak tersedia' }}</strong><p>{{ $cuti->tanggal_mulai->format('d/m/Y') }} - {{ $cuti->tanggal_selesai->format('d/m/Y') }}</p><p>{{ $cuti->alasan }}</p><span>{{ $cuti->status }}</span></div>
        @empty <p class="muted">Belum ada pengajuan cuti.</p> @endforelse
    </div>
    <div class="panel" id="monitoring-presensi"><h2>Presensi Hari Ini</h2>
        @forelse($presensiTerbaru as $presensi)
            <div class="list-item"><strong>{{ $presensi->pengguna?->nama ?? 'Akun tidak tersedia' }}</strong><p>Masuk {{ $presensi->waktu_masuk?->format('H:i') ?? '--:--' }}</p><span>{{ $presensi->status_kehadiran }}</span></div>
        @empty <p class="muted">Belum ada presensi hari ini.</p> @endforelse
    </div>
</div>
<div class="panel"><h2>Karyawan Terbaru</h2><div style="overflow-x:auto;">
<table style="width:100%;border-collapse:collapse;"><thead><tr style="background:#f8fafc;"><th style="padding:10px;text-align:left;">Nama</th><th style="padding:10px;text-align:left;">Email</th><th style="padding:10px;text-align:left;">Status</th></tr></thead><tbody>
@forelse($karyawanTerbaru as $karyawan)
<tr style="border-top:1px solid #e2e8f0;"><td style="padding:10px;">{{ $karyawan->nama }}</td><td style="padding:10px;">{{ $karyawan->email }}</td><td style="padding:10px;">{{ $karyawan->status_akun }}</td></tr>
@empty <tr><td colspan="3" style="padding:15px;text-align:center;">Belum ada data karyawan.</td></tr> @endforelse
</tbody></table></div></div>
<style>.dashboard-columns{display:grid;grid-template-columns:1fr 1fr;gap:20px}@media(max-width:800px){.dashboard-columns{grid-template-columns:1fr}}</style>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
new Chart(document.getElementById('chartPresensi'),{type:'bar',data:{labels:@json($grafikPresensi->pluck('label')),datasets:[{data:@json($grafikPresensi->pluck('total')),backgroundColor:'#2563eb',borderRadius:6,maxBarThickness:38}]},options:{responsive:true,plugins:{legend:{display:false}},scales:{y:{beginAtZero:true,ticks:{precision:0}}}}});
</script>
@endsection
