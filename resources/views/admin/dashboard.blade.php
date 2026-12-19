@extends('layouts.dashboard')

@section('title', 'Dashboard Admin - SIMPEKA')

@section('content')

<div class="welcome">
    <h1>Dashboard Admin</h1>
    <p>Selamat datang, {{ auth()->user()->nama }}!</p>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <p>Total Karyawan</p>
        <h2>{{ $jumlahKaryawan }}</h2>
    </div>

    <div class="stat-card">
        <p>Hadir Hari Ini</p>
        <h2>{{ $hadirHariIni }}</h2>
    </div>

    <div class="stat-card">
        <p>Terlambat</p>
        <h2>{{ $terlambatHariIni }}</h2>
    </div>

    <div class="stat-card">
        <p>Cuti Menunggu</p>
        <h2>{{ $cutiMenunggu }}</h2>
    </div>
</div>

<div class="panel">
    <h2>Grafik Presensi 7 Hari Terakhir</h2>

    <canvas id="chartPresensi" height="90"></canvas>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">

    <div class="panel">
        <h2>Pengajuan Cuti</h2>

        @forelse($cutiTerbaru as $cuti)
            <div class="list-item">
                <strong>{{ $cuti->pengguna->nama }}</strong>
                <p>{{ $cuti->tanggal_mulai->format('d/m/Y') }} - {{ $cuti->tanggal_selesai->format('d/m/Y') }}</p>
                <span>{{ $cuti->status }}</span>
            </div>
        @empty
            <p class="muted">Belum ada data.</p>
        @endforelse
    </div>

    <div class="panel">
        <h2>Presensi Hari Ini</h2>

        @forelse($presensiTerbaru as $presensi)
            <div class="list-item">
                <strong>{{ $presensi->pengguna->nama }}</strong>
                <p>{{ $presensi->waktu_masuk->format('H:i') }}</p>
                <span>{{ $presensi->status_kehadiran }}</span>
            </div>
        @empty
            <p class="muted">Belum ada data.</p>
        @endforelse
    </div>

</div>

<div class="panel">
    <h2>Karyawan Terbaru</h2>

    <table style="width:100%;border-collapse:collapse;">
        <thead>
            <tr style="background:#f8fafc;">
                <th style="padding:10px;text-align:left;">Nama</th>
                <th style="padding:10px;text-align:left;">Status</th>
            </tr>
        </thead>

        <tbody>
        @forelse($karyawanTerbaru as $karyawan)
            <tr style="border-top:1px solid #e2e8f0;">
                <td style="padding:10px;">{{ $karyawan->nama }}</td>
                <td style="padding:10px;">{{ $karyawan->status_akun }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="2" style="padding:15px;text-align:center;">Belum ada data.</td>
            </tr>
        @endforelse
        </tbody>
    </table>

</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
const ctx=document.getElementById('chartPresensi');

new Chart(ctx,{
    type:'bar',
    data:{
        labels:[
            @foreach($grafikPresensi as $g)
                "{{ $g['label'] }}",
            @endforeach
        ],
        datasets:[{
            data:[
                @foreach($grafikPresensi as $g)
                    {{ $g['total'] }},
                @endforeach
            ],
            backgroundColor:'#2563eb'
        }]
    },
    options:{
        plugins:{
            legend:{
                display:false
            }
        },
        scales:{
            y:{
                beginAtZero:true,
                ticks:{
                    precision:0
                }
            }
        }
    }
});
</script>

@endsection