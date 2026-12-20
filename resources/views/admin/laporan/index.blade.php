@extends('layouts.dashboard')

@section('title', 'Laporan - SIMPEKA')
@section('page-title', 'Laporan')

@section('content')
    <link rel="stylesheet" href="{{ asset('css/admin-form-controls.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin-action-buttons.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin-data-tables.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin-laporan.css') }}">
    @include('admin.partials.page-intro', [
        'title' => 'Laporan Presensi Karyawan',
        'description' => 'Lihat dan unduh rekap kehadiran karyawan berdasarkan periode dan nama karyawan.',
    ])

    <nav class="report-tabs" aria-label="Jenis laporan">
        <a class="active" href="{{ route('admin.laporan.index') }}">Laporan Presensi</a>
        <a href="{{ route('admin.laporan.cuti') }}">Laporan Cuti</a>
    </nav>

    <section class="panel">
        <h3 class="report-filter-title">Filter laporan</h3>
        <form method="GET" action="{{ route('admin.laporan.index') }}" class="report-filters report-filters-attendance">
            <label>Tanggal mulai
                <input type="date" name="tanggal_mulai" value="{{ $filters['tanggal_mulai'] ?? '' }}">
            </label>
            <label>Tanggal selesai
                <input type="date" name="tanggal_selesai" value="{{ $filters['tanggal_selesai'] ?? '' }}">
            </label>
            <label>Karyawan
                <select name="pengguna_id">
                    <option value="">Semua karyawan</option>
                    @foreach ($karyawan as $item)
                        <option value="{{ $item->id }}" @selected(($filters['pengguna_id'] ?? '') == $item->id)>{{ $item->nama }}</option>
                    @endforeach
                </select>
            </label>
            <div class="report-actions">
                <button type="submit" class="report-button">Terapkan</button>
                <a class="report-reset" href="{{ route('admin.laporan.index') }}">Reset</a>
                <a class="report-button report-export report-export-attendance" href="{{ route('admin.laporan.export', request()->query()) }}">Unduh CSV</a>
            </div>
        </form>
        @include('admin.partials.flash-alerts', ['errorClass' => 'report-error', 'errorMode' => 'first'])
        <p class="report-hint">File CSV menggunakan UTF-8 dan pemisah titik koma, sehingga dapat dibuka di Microsoft Excel.</p>
    </section>

    <section class="report-summary report-summary-attendance">
        @include('admin.partials.summary-stat', ['label' => 'Total catatan', 'value' => $ringkasan['total']])
        @include('admin.partials.summary-stat', ['label' => 'Hadir tepat waktu', 'value' => $ringkasan['hadir']])
        @include('admin.partials.summary-stat', ['label' => 'Terlambat', 'value' => $ringkasan['terlambat']])
    </section>

    <section class="panel">
        <h3 class="report-detail-title">Detail presensi</h3>
        <div class="report-table-wrap">
            <table class="report-table report-table-attendance">
                <thead><tr><th>Tanggal</th><th>Nama karyawan</th><th>Jam masuk</th><th>Jam pulang</th><th>Status</th><th>Terlambat</th><th>Verifikator</th><th>Catatan verifikasi</th></tr></thead>
                <tbody>
                    @forelse ($presensi as $item)
                        <tr>
                            <td>{{ $item->tanggal?->format('d-m-Y') }}</td>
                            <td>{{ $item->pengguna?->nama ?? 'Pengguna tidak ditemukan' }}</td>
                            <td>{{ $item->waktu_masuk?->format('H:i') ?? '-' }}</td>
                            <td>{{ $item->waktu_pulang?->format('H:i') ?? '-' }}</td>
                            <td>
                                @php
                                    $statusClass = $item->status_kehadiran === 'Tidak Hadir'
                                        ? 'report-absent'
                                        : ($item->menit_terlambat > 0 ? 'report-late' : 'report-on-time');
                                @endphp
                                <span class="report-status {{ $statusClass }}">{{ $item->status_kehadiran }}</span>
                            </td>
                            <td>{{ $item->menit_terlambat }} menit</td>
                            <td>{{ $item->verifikator?->nama ?? '-' }}</td>
                            <td class="report-note">{{ $item->catatan_verifikasi ?: '-' }}</td>
                        </tr>
                    @empty
                        @include('admin.partials.table-empty-row', ['colspan' => 8, 'class' => 'report-empty', 'message' => 'Belum ada data presensi untuk filter ini.'])
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('admin.partials.pagination', ['paginator' => $presensi, 'class' => 'report-pagination'])
    </section>
@endsection

