@extends('layouts.dashboard')

@section('title', 'Monitoring Presensi - SIMPEKA')
@section('page-title', 'Monitoring Presensi')

@section('content')
<header class="page-intro">
    <h1>Monitoring Presensi</h1>
    <p>Pantau kehadiran karyawan dan status presensi pada {{ $tanggalTampilan }}.</p>
</header>

@if (session('success'))
    <div style="padding:12px;margin-bottom:16px;background:#dcfce7;color:#166534;border-radius:8px;">
        {{ session('success') }}
    </div>
@endif

@if ($errors->any())
    <div style="padding:12px;margin-bottom:16px;background:#fee2e2;color:#991b1b;border-radius:8px;">
        <ul style="margin:0;padding-left:20px;">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="stats-grid">
    <div class="stat-card"><p>Total Presensi</p><h2>{{ $totalPresensi }}</h2></div>
    <div class="stat-card"><p>Terlambat</p><h2>{{ $totalTerlambat }}</h2></div>
    <div class="stat-card"><p>Belum Pulang</p><h2>{{ $belumPulang }}</h2></div>
</div>

<div class="panel" style="margin-bottom:20px;">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;margin-bottom:16px;">
        <div>
            <h2 style="margin-bottom:5px;">Perlu Verifikasi</h2>
            <p class="muted" style="margin:0;font-size:13px;">
                Karyawan yang belum memiliki presensi setelah jam kerja berakhir.
            </p>
        </div>
        @if ($jamPulang)
            <span style="padding:6px 10px;border-radius:20px;background:#f1f5f9;color:#475569;font-size:12px;">
                Jam pulang {{ $jamPulang->format('H:i') }}
            </span>
        @endif
    </div>

    @if (!$pengaturan)
        <p class="muted">Pengaturan jam kerja belum tersedia.</p>
    @elseif (!$hariKerja)
        <p class="muted" style="margin:0;">Hari ini bukan jadwal kerja kantor. Tidak ada karyawan yang perlu diverifikasi.</p>
    @elseif (!$sudahLewatJamPulang)
        <p class="muted" style="margin:0;">
            Daftar ini akan muncul setelah jam kerja selesai pada pukul {{ $jamPulang->format('H:i') }}.
        </p>
    @elseif ($perluVerifikasi->isEmpty())
        <p class="muted" style="margin:0;">Tidak ada karyawan yang perlu diverifikasi hari ini.</p>
    @else
        <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;min-width:650px;">
                <thead>
                    <tr style="background:#fff7ed;text-align:left;">
                        <th style="padding:12px;">No.</th>
                        <th style="padding:12px;">Nama Karyawan</th>
                        <th style="padding:12px;">Status</th>
                        <th style="padding:12px;">Tindakan Admin</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($perluVerifikasi as $karyawan)
                        <tr style="border-top:1px solid #e2e8f0;">
                            <td style="padding:12px;">{{ $loop->iteration }}</td>
                            <td style="padding:12px;">{{ $karyawan->nama }}</td>
                            <td style="padding:12px;">
                                <span style="display:inline-block;padding:5px 10px;border-radius:20px;background:#fef3c7;color:#92400e;white-space:nowrap;">
                                    Perlu Verifikasi
                                </span>
                                @if ($karyawan->cuti->isNotEmpty())
                                    <p style="margin:6px 0 0;color:#92400e;font-size:12px;">
                                        Ada pengajuan cuti/izin yang masih menunggu keputusan.
                                    </p>
                                @endif
                            </td>
                            <td style="padding:12px;">
                                @if ($karyawan->cuti->isNotEmpty())
                                    <span class="muted" style="font-size:12px;">Tinjau pengajuan cuti terlebih dahulu.</span>
                                @else
                                    <form action="{{ route('admin.monitoring-presensi.tidak-hadir', $karyawan) }}" method="POST"
                                          onsubmit="return confirm('Tetapkan karyawan ini sebagai Tidak Hadir hari ini?')">
                                        @csrf
                                        <input type="text" name="catatan_verifikasi" maxlength="2000"
                                               placeholder="Catatan admin (opsional)"
                                               style="display:block;width:220px;max-width:100%;padding:8px;border:1px solid #cbd5e1;border-radius:6px;margin-bottom:8px;">
                                        <button type="submit"
                                                style="background:#dc2626;color:white;border:0;padding:8px 12px;border-radius:6px;cursor:pointer;">
                                            Tetapkan Tidak Hadir
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<div class="panel" style="margin-bottom:20px;">
    <div style="margin-bottom:16px;">
        <h2 style="margin-bottom:5px;">Belum Presensi Pulang</h2>
        <p class="muted" style="margin:0;font-size:13px;">Karyawan yang sudah presensi masuk tetapi belum mencatat presensi pulang setelah jam kerja berakhir.</p>
    </div>
    @if (!$sudahLewatJamPulang)
        <p class="muted" style="margin:0;">Verifikasi tersedia setelah jam pulang {{ $jamPulang?->format('H:i') ?? '' }}.</p>
    @elseif ($perluVerifikasiPulang->isEmpty())
        <p class="muted" style="margin:0;">Tidak ada presensi pulang yang perlu diverifikasi.</p>
    @else
        <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;min-width:620px;">
                <thead><tr style="background:#fff7ed;text-align:left;">
                    <th style="padding:12px;">Nama Karyawan</th><th style="padding:12px;">Jam Masuk</th><th style="padding:12px;">Status</th><th style="padding:12px;">Verifikasi Admin</th>
                </tr></thead>
                <tbody>
                @foreach ($perluVerifikasiPulang as $item)
                    <tr style="border-top:1px solid #e2e8f0;">
                        <td style="padding:12px;">{{ $item->pengguna?->nama ?? 'Akun tidak tersedia' }}</td>
                        <td style="padding:12px;">{{ $item->waktu_masuk?->format('H:i') ?? '—' }}</td>
                        <td style="padding:12px;"><span style="display:inline-block;padding:5px 10px;border-radius:20px;background:#fef3c7;color:#92400e;">Belum Presensi Pulang</span></td>
                        <td style="padding:12px;">
                            <form action="{{ route('admin.monitoring-presensi.verifikasi-lupa-pulang', $item) }}" method="POST" onsubmit="return confirm('Konfirmasi bahwa karyawan ini lupa presensi pulang?')">
                                @csrf
                                <input type="text" name="catatan_verifikasi" maxlength="2000" placeholder="Catatan admin (opsional)" style="display:block;width:220px;max-width:100%;padding:8px;border:1px solid #cbd5e1;border-radius:6px;margin-bottom:8px;">
                                <button type="submit" style="background:#d97706;color:white;border:0;padding:8px 12px;border-radius:6px;cursor:pointer;">Verifikasi Lupa Pulang</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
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
        <p class="muted">Belum ada catatan presensi hari ini.</p>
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
                            <td style="padding:12px;">{{ $item->waktu_pulang?->format('H:i') ?? '-' }}</td>
                            <td style="padding:12px;">
                                {{ $item->status_kehadiran }}
                                @if (in_array($item->status_kehadiran, ['Tidak Hadir', 'Lupa Presensi Pulang'], true) && $item->verifikator)
                                    <div class="muted" style="font-size:11px;">
                                        Diverifikasi {{ $item->verifikator->nama }}@if($item->diverifikasi_pada) · {{ $item->diverifikasi_pada->format('H:i') }}@endif
                                    </div>
                                @endif
                            </td>
                            <td style="padding:12px;">{{ $item->menit_terlambat > 0 ? $item->menit_terlambat.' menit' : '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
