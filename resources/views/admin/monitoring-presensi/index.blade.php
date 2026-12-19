@extends('layouts.dashboard')

@section('title', 'Monitoring Presensi - SIMPEKA')
@section('page-title', 'Monitoring Presensi')

@section('content')
<div class="welcome">
    <h1>Monitoring Presensi</h1>
    <p>Pemantauan presensi karyawan hari ini, {{ now()->translatedFormat('d F Y') }}.</p>
</div>

<div class="stats-grid">
    <div class="stat-card"><p>Total Presensi</p><h2>{{ $totalPresensi }}</h2></div>
    <div class="stat-card"><p>Terlambat</p><h2>{{ $totalTerlambat }}</h2></div>
    <div class="stat-card"><p>Belum Pulang</p><h2>{{ $belumPulang }}</h2></div>
</div>

<div class="panel">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:18px;">
        <div>
            <h2 style="margin-bottom:5px;">Daftar Presensi Hari Ini</h2>
            <p class="muted" style="margin:0;font-size:13px;">Data berdasarkan waktu server SIMPEKA.</p>
        </div>
        <a href="{{ route('admin.monitoring-presensi') }}" style="padding:9px 14px;border:1px solid #cbd5e1;border-radius:8px;color:#1e40af;">Muat ulang</a>
    </div>

    @if($presensi->isEmpty())
        <p class="muted">Belum ada karyawan yang melakukan presensi hari ini.</p>
    @else
        <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;min-width:680px;">
                <thead>
                    <tr style="background:#f8fafc;text-align:left;">
                        <th style="padding:12px;">No.</th>
                        <th style="padding:12px;">Nama Karyawan</th>
                        <th style="padding:12px;">Jam Masuk</th>
                        <th style="padding:12px;">Jam Pulang</th>
                        <th style="padding:12px;">Status</th>
                        <th style="padding:12px;">Terlambat</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($presensi as $item)
                        <tr style="border-top:1px solid #e2e8f0;">
                            <td style="padding:12px;">{{ $loop->iteration }}</td>
                            <td style="padding:12px;">{{ $item->pengguna?->nama ?? 'Akun tidak tersedia' }}</td>
                            <td style="padding:12px;">{{ $item->waktu_masuk?->format('H:i') ?? '-' }}</td>
                            <td style="padding:12px;">{{ $item->waktu_pulang?->format('H:i') ?? 'Belum pulang' }}</td>
                            <td style="padding:12px;">{{ $item->status_kehadiran }}</td>
                            <td style="padding:12px;">{{ $item->menit_terlambat > 0 ? $item->menit_terlambat.' menit' : '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
