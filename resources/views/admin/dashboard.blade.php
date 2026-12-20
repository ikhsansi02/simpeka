@extends('layouts.dashboard')

@section('title', 'Dashboard Admin - SIMPEKA')

@section('content')
<div class="admin-dashboard">
    @include('admin.partials.page-intro', [
        'title' => 'Dashboard Admin',
        'description' => 'Ringkasan aktivitas, kehadiran, dan informasi operasional SIMPEKA hari ini.',
    ])

    <section class="dashboard-section">
        @include('admin.partials.section-heading', ['title' => 'Ringkasan Karyawan', 'description' => 'Informasi akun karyawan yang terdaftar.', 'url' => route('admin.karyawan.index'), 'linkText' => 'Kelola karyawan <span>→</span>'])
        <div class="dashboard-stats">
            @include('admin.partials.dashboard-stat', ['icon' => '♙', 'color' => 'blue', 'label' => 'Karyawan Aktif', 'value' => $jumlahKaryawan])
            @include('admin.partials.dashboard-stat', ['icon' => '♙', 'color' => 'slate', 'label' => 'Akun Nonaktif', 'value' => $jumlahAkunNonaktif])
        </div>
    </section>

    <section class="dashboard-section">
        @include('admin.partials.section-heading', ['title' => 'Presensi Hari Ini', 'description' => 'Ringkasan kehadiran berdasarkan catatan presensi.', 'url' => route('admin.monitoring-presensi'), 'linkText' => 'Buka monitoring <span>→</span>'])
        <div class="dashboard-stats attendance-stats">
            @include('admin.partials.dashboard-stat', ['icon' => '✓', 'color' => 'blue', 'label' => 'Sudah Presensi Masuk', 'value' => $hadirHariIni])
            @include('admin.partials.dashboard-stat', ['icon' => '◷', 'color' => 'amber', 'label' => 'Terlambat', 'value' => $terlambatHariIni])
            @include('admin.partials.dashboard-stat', ['icon' => '!', 'color' => 'red', 'label' => 'Tidak Hadir', 'value' => $tidakHadirHariIni])
            @include('admin.partials.dashboard-stat', ['icon' => '▤', 'color' => 'amber', 'label' => 'Pengajuan Cuti Menunggu', 'value' => $cutiMenunggu])
        </div>
    </section>

    <div class="dashboard-main-grid">
        <section class="panel dashboard-chart-panel">
            @include('admin.partials.section-heading', ['title' => 'Tren Presensi', 'description' => 'Jumlah karyawan yang melakukan presensi masuk selama 7 hari terakhir.'])
            <div class="chart-wrap"><canvas id="chartPresensi" height="115" data-labels='@json($grafikPresensi->pluck('label'))' data-values='@json($grafikPresensi->pluck('total'))'></canvas></div>
        </section>
        <section class="panel">
            @include('admin.partials.section-heading', ['title' => 'Pengajuan Cuti Terbaru', 'description' => 'Permohonan yang terakhir diajukan.', 'url' => route('admin.cuti.index'), 'linkText' => 'Lihat semua →'])
            <div class="dashboard-list">
                @forelse($cutiTerbaru as $cuti)
                    <div class="dashboard-list-item">
                        <div class="list-avatar">{{ strtoupper(substr($cuti->pengguna?->nama ?? '?', 0, 1)) }}</div>
                        <div class="list-content"><strong>{{ $cuti->pengguna?->nama ?? 'Akun tidak tersedia' }}</strong><p>{{ $cuti->jenis_cuti ?? 'Permohonan' }} · {{ $cuti->tanggal_mulai->format('d/m/Y') }} – {{ $cuti->tanggal_selesai->format('d/m/Y') }}</p><small>{{ $cuti->alasan }}</small></div>
                        @include('admin.partials.status-pill', ['status' => $cuti->status])
                    </div>
                @empty <p class="dashboard-empty">Belum ada pengajuan cuti.</p> @endforelse
            </div>
        </section>
    </div>

    <section class="panel dashboard-table-panel">
        @include('admin.partials.section-heading', ['title' => 'Aktivitas Presensi Hari Ini', 'description' => 'Catatan presensi terbaru dari seluruh karyawan.', 'url' => route('admin.rekam-presensi'), 'linkText' => 'Buka rekam presensi →'])
        <div class="dashboard-table-wrap">
            <table class="dashboard-table">
                <thead><tr><th>Karyawan</th><th>Jam Masuk</th><th>Jam Pulang</th><th>Status</th><th>Keterlambatan</th></tr></thead>
                <tbody>
                @forelse($presensiTerbaru as $item)
                    <tr>
                        <td><strong>{{ $item->pengguna?->nama ?? 'Akun tidak tersedia' }}</strong></td>
                        <td>{{ $item->waktu_masuk?->format('H:i') ?? '—' }}</td>
                        <td>{{ $item->waktu_pulang?->format('H:i') ?? '—' }}</td>
                        <td>@include('admin.partials.status-pill', ['status' => $item->status_kehadiran])</td>
                        <td>{{ $item->menit_terlambat }} menit</td>
                    </tr>
                @empty <tr><td colspan="5" class="dashboard-empty">Belum ada catatan presensi hari ini.</td></tr> @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel dashboard-table-panel">
        @include('admin.partials.section-heading', ['title' => 'Karyawan Terbaru', 'description' => 'Akun karyawan yang terakhir ditambahkan.', 'url' => route('admin.karyawan.index'), 'linkText' => 'Lihat data karyawan →'])
        <div class="dashboard-table-wrap">
            <table class="dashboard-table">
                <thead><tr><th>Nama</th><th>Email</th><th>Status Akun</th></tr></thead>
                <tbody>
                @forelse($karyawanTerbaru as $karyawan)
                    <tr><td><strong>{{ $karyawan->nama }}</strong></td><td>{{ $karyawan->email }}</td><td>@include('admin.partials.status-pill', ['status' => $karyawan->status_akun])</td></tr>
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
