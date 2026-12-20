@extends('layouts.dashboard')

@section('title', 'Laporan Cuti - SIMPEKA')
@section('page-title', 'Laporan Cuti')

@section('content')
    <link rel="stylesheet" href="{{ asset('css/admin-form-controls.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin-action-buttons.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin-data-tables.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin-laporan.css') }}">
    @include('admin.partials.page-intro', [
        'title' => 'Laporan Cuti Karyawan',
        'description' => 'Lihat rekap pengajuan cuti, status persetujuan, dan catatan administrator.',
    ])

    <nav class="report-tabs" aria-label="Jenis laporan">
        <a href="{{ route('admin.laporan.index') }}">Laporan Presensi</a>
        <a class="active" href="{{ route('admin.laporan.cuti') }}">Laporan Cuti</a>
    </nav>

    <section class="panel">
        <h3 class="report-filter-title">Filter laporan</h3>
        <form method="GET" action="{{ route('admin.laporan.cuti') }}" class="report-filters report-filters-leave">
            <label>Tanggal pengajuan mulai
                <input type="date" name="tanggal_mulai" value="{{ $filters['tanggal_mulai'] ?? '' }}">
            </label>
            <label>Tanggal pengajuan selesai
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
            <label>Status pengajuan
                <select name="status">
                    <option value="">Semua status</option>
                    @foreach (['Menunggu', 'Disetujui', 'Ditolak'] as $status)
                        <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $status }}</option>
                    @endforeach
                </select>
            </label>
            <div class="report-actions">
                <button type="submit" class="report-button">Terapkan</button>
                <a class="report-reset" href="{{ route('admin.laporan.cuti') }}">Reset</a>
                <a class="report-button report-export report-export-leave" href="{{ route('admin.laporan.cuti.export', request()->query()) }}">Unduh CSV</a>
            </div>
        </form>
        @include('admin.partials.flash-alerts', ['errorClass' => 'report-error', 'errorMode' => 'first'])
        <p class="report-hint">Rentang tanggal memfilter tanggal pengajuan cuti. File CSV dapat dibuka di Microsoft Excel.</p>
    </section>

    <section class="report-summary report-summary-leave">
        @include('admin.partials.summary-stat', ['label' => 'Total pengajuan', 'value' => $ringkasan['total']])
        @include('admin.partials.summary-stat', ['label' => 'Menunggu', 'value' => $ringkasan['menunggu']])
        @include('admin.partials.summary-stat', ['label' => 'Disetujui', 'value' => $ringkasan['disetujui']])
        @include('admin.partials.summary-stat', ['label' => 'Ditolak', 'value' => $ringkasan['ditolak']])
    </section>

    <section class="panel">
        <h3 class="report-detail-title">Detail pengajuan cuti</h3>
        <div class="report-table-wrap">
            <table class="report-table report-table-leave">
                <thead><tr><th>Tanggal diajukan</th><th>Nama karyawan</th><th>Periode cuti</th><th>Alasan</th><th>Status</th><th>Catatan admin</th></tr></thead>
                <tbody>
                    @forelse ($cuti as $item)
                        <tr>
                            <td>{{ $item->tanggal_diajukan?->format('d-m-Y H:i') ?? '-' }}</td>
                            <td>{{ $item->pengguna?->nama ?? 'Pengguna tidak ditemukan' }}</td>
                            <td>{{ $item->tanggal_mulai?->format('d-m-Y') }} s.d. {{ $item->tanggal_selesai?->format('d-m-Y') }}</td>
                            <td class="report-reason">{{ $item->alasan }}</td>
                            <td><span class="report-status report-{{ strtolower($item->status) }}">{{ $item->status }}</span></td>
                            <td>{{ $item->catatan_admin ?: '-' }}</td>
                        </tr>
                    @empty
                        @include('admin.partials.table-empty-row', ['colspan' => 6, 'class' => 'report-empty', 'message' => 'Belum ada pengajuan cuti untuk filter ini.'])
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('admin.partials.pagination', ['paginator' => $cuti, 'class' => 'report-pagination'])
    </section>
@endsection

