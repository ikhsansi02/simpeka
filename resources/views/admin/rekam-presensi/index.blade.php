@extends('layouts.dashboard')

@section('title', 'Rekam Presensi - SIMPEKA')
@section('page-title', 'Rekam Presensi')

@section('content')
    <link rel="stylesheet" href="{{ asset('css/admin-form-controls.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin-action-buttons.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin-data-tables.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin-rekam-presensi.css') }}">
    @include('admin.partials.page-intro', [
        'title' => 'Rekam Presensi Karyawan',
        'description' => 'Telusuri riwayat kehadiran karyawan berdasarkan nama dan rentang tanggal.',
    ])

    <section class="panel">
        <h2 class="record-filter-title">Filter Rekam Presensi</h2>
        <form method="GET" action="{{ route('admin.rekam-presensi') }}" class="record-filters">
            <label>Karyawan
                <select name="pengguna_id">
                    <option value="">Semua karyawan</option>
                    @foreach ($karyawan as $item)
                        <option value="{{ $item->id }}" @selected(($filters['pengguna_id'] ?? '') == $item->id)>
                            {{ $item->nama }} — {{ $item->email }}
                        </option>
                    @endforeach
                </select>
            </label>
            <label>Tanggal mulai
                <input type="date" name="tanggal_mulai" value="{{ $filters['tanggal_mulai'] }}">
            </label>
            <label>Tanggal selesai
                <input type="date" name="tanggal_selesai" value="{{ $filters['tanggal_selesai'] }}">
            </label>
            <div class="record-actions">
                <button type="submit">Tampilkan</button>
                <a href="{{ route('admin.rekam-presensi') }}">Reset</a>
            </div>
        </form>
    </section>

    <section class="record-summary">
        @include('admin.partials.summary-stat', ['label' => 'Total catatan', 'value' => $ringkasan['total']])
        @include('admin.partials.summary-stat', ['label' => 'Hadir', 'value' => $ringkasan['hadir']])
        @include('admin.partials.summary-stat', ['label' => 'Terlambat', 'value' => $ringkasan['terlambat']])
        @include('admin.partials.summary-stat', ['label' => 'Tidak hadir', 'value' => $ringkasan['tidak_hadir']])
        @include('admin.partials.summary-stat', ['label' => 'Total keterlambatan', 'value' => $ringkasan['menit_terlambat'], 'suffix' => 'menit'])
    </section>

    <section class="panel">
        <div class="record-heading">
            <div>
                <h2 class="record-history-title">Riwayat Presensi</h2>
                <p class="muted record-period">
                    Periode {{ \Illuminate\Support\Carbon::parse($filters['tanggal_mulai'])->format('d-m-Y') }}
                    sampai {{ \Illuminate\Support\Carbon::parse($filters['tanggal_selesai'])->format('d-m-Y') }}
                </p>
            </div>
            <span class="record-count">{{ $presensi->total() }} data</span>
        </div>

        <div class="record-table-wrap">
            <table class="record-table">
                <thead>
                    <tr>
                        <th>Tanggal</th><th>Nama Karyawan</th><th>Jam Masuk</th><th>Jam Pulang</th>
                        <th>Status</th><th>Terlambat</th><th>Verifikasi Admin</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($presensi as $item)
                        <tr>
                            <td>{{ $item->tanggal?->format('d-m-Y') ?? '-' }}</td>
                            <td>
                                <strong>{{ $item->pengguna?->nama ?? 'Pengguna tidak ditemukan' }}</strong>
                                @if ($item->pengguna?->email)
                                    <small>{{ $item->pengguna->email }}</small>
                                @endif
                            </td>
                            <td>{{ $item->waktu_masuk?->format('H:i') ?? '-' }}</td>
                            <td>{{ $item->waktu_pulang?->format('H:i') ?? '-' }}</td>
                            <td><span class="record-status">{{ $item->status_kehadiran }}</span></td>
                            <td>{{ $item->menit_terlambat }} menit</td>
                            <td>
                                @if ($item->diverifikasi_pada)
                                    <strong>{{ $item->verifikator?->nama ?? 'Admin' }}</strong>
                                    <small>{{ $item->diverifikasi_pada->format('d-m-Y H:i') }}</small>
                                    @if ($item->catatan_verifikasi)
                                        <small>{{ $item->catatan_verifikasi }}</small>
                                    @endif
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @empty
                        @include('admin.partials.table-empty-row', ['colspan' => 7, 'class' => 'record-empty', 'message' => 'Tidak ada rekam presensi pada periode dan filter ini.'])
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('admin.partials.pagination', ['paginator' => $presensi, 'class' => 'record-pagination'])
    </section>
@endsection

