@extends('layouts.dashboard')

@section('title', 'Monitoring Presensi - SIMPEKA')
@section('page-title', 'Monitoring Presensi')

@section('content')
<link rel="stylesheet" href="{{ asset('css/admin-monitoring-presensi.css') }}">
<script src="{{ asset('js/admin-monitoring-presensi.js') }}" defer></script>

@include('admin.partials.page-intro', [
        'title' => 'Monitoring Presensi',
        'description' => 'Pantau kehadiran karyawan dan status presensi pada ' . $tanggalTampilan . '.',
    ])

@include('admin.partials.flash-alerts', [
    'successClass' => 'admin-monitoring-alert admin-monitoring-alert--success',
    'errorClass' => 'admin-monitoring-alert admin-monitoring-alert--error',
])

<div class="stats-grid">
    @include('admin.partials.monitoring-stat', ['label' => 'Total Presensi', 'value' => $totalPresensi])
    @include('admin.partials.monitoring-stat', ['label' => 'Terlambat', 'value' => $totalTerlambat])
    @include('admin.partials.monitoring-stat', ['label' => 'Belum Pulang', 'value' => $belumPulang])
</div>

<div class="panel admin-monitoring-panel admin-monitoring-panel--spaced">
    <div class="admin-monitoring-section-heading">
        <div>
            <h2>Perlu Verifikasi</h2>
            <p class="muted">Karyawan yang belum memiliki presensi setelah batas akhir presensi pulang.</p>
        </div>
        @if ($jamPulang)
            <span class="admin-monitoring-time">Jam pulang {{ $jamPulang->format('H:i') }} · Batas {{ $batasPresensiPulang->format('H:i') }}</span>
        @endif
    </div>

    @if (!$pengaturan)
        <p class="muted">Pengaturan jam kerja belum tersedia.</p>
    @elseif (!$hariKerja)
        <p class="muted">Hari ini bukan jadwal kerja kantor. Tidak ada karyawan yang perlu diverifikasi.</p>
    @elseif (!$sudahLewatJamPulang)
        <p class="muted">
            Daftar ini akan muncul setelah batas presensi pulang berakhir pada pukul {{ $batasPresensiPulang->format('H:i') }}.
        </p>
    @elseif ($perluVerifikasi->isEmpty())
        <p class="muted">Tidak ada karyawan yang perlu diverifikasi hari ini.</p>
    @else
        <div class="admin-monitoring-table-wrap">
            <table class="admin-monitoring-table admin-monitoring-table--verification">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Karyawan</th>
                        <th>Status</th>
                        <th>Tindakan Admin</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($perluVerifikasi as $karyawan)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $karyawan->nama }}</td>
                            <td>
                                <span class="admin-monitoring-status admin-monitoring-status--warning">Perlu Verifikasi</span>
                                @if ($karyawan->cuti->isNotEmpty())
                                    <p class="admin-monitoring-pending-note">
                                        Ada pengajuan cuti/izin yang masih menunggu keputusan.
                                    </p>
                                @endif
                            </td>
                            <td>
                                @if ($karyawan->cuti->isNotEmpty())
                                    <span class="muted admin-monitoring-help-text">Tinjau pengajuan cuti terlebih dahulu.</span>
                                @else
                                    <form action="{{ route('admin.monitoring-presensi.tidak-hadir', $karyawan) }}" method="POST"
                                          data-confirm="Tetapkan karyawan ini sebagai Tidak Hadir hari ini?">
                                        @csrf
                                        <input type="text" name="catatan_verifikasi" maxlength="2000"
                                               placeholder="Catatan admin (opsional)"
                                               class="admin-monitoring-note-input">
                                        <button type="submit" class="admin-monitoring-button admin-monitoring-button--danger">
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

<div class="panel admin-monitoring-panel admin-monitoring-panel--spaced">
    <div class="admin-monitoring-subheading">
        <h2>Belum Presensi Pulang</h2>
        <p class="muted">Karyawan yang sudah presensi masuk tetapi belum mencatat presensi pulang setelah batas akhir presensi pulang.</p>
    </div>
    @if (!$sudahLewatJamPulang)
        <p class="muted">Verifikasi tersedia setelah batas presensi pulang {{ $batasPresensiPulang?->format('H:i') ?? '' }}.</p>
    @elseif ($perluVerifikasiPulang->isEmpty())
        <p class="muted">Tidak ada presensi pulang yang perlu diverifikasi.</p>
    @else
        <div class="admin-monitoring-table-wrap">
            <table class="admin-monitoring-table admin-monitoring-table--forgotten">
                <thead>
                    <tr>
                        <th>Nama Karyawan</th>
                        <th>Jam Masuk</th>
                        <th>Status</th>
                        <th>Verifikasi Admin</th>
                    </tr>
                </thead>
                <tbody>
                @foreach ($perluVerifikasiPulang as $item)
                    <tr>
                        <td>{{ $item->pengguna?->nama ?? 'Akun tidak tersedia' }}</td>
                        <td>{{ $item->waktu_masuk?->format('H:i') ?? '—' }}</td>
                        <td><span class="admin-monitoring-status admin-monitoring-status--warning">Belum Presensi Pulang</span></td>
                        <td>
                            <form action="{{ route('admin.monitoring-presensi.verifikasi-lupa-pulang', $item) }}" method="POST"
                                  data-confirm="Konfirmasi bahwa karyawan ini lupa presensi pulang?">
                                @csrf
                                <input type="text" name="catatan_verifikasi" maxlength="2000"
                                       placeholder="Catatan admin (opsional)" class="admin-monitoring-note-input">
                                <button type="submit" class="admin-monitoring-button admin-monitoring-button--review">
                                    Verifikasi Lupa Pulang
                                </button>
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<div class="panel admin-monitoring-panel">
    <div class="admin-monitoring-list-heading">
        <div>
            <h2>Daftar Presensi Hari Ini</h2>
            <p class="muted">Data berdasarkan waktu server SIMPEKA.</p>
        </div>
        <a href="{{ route('admin.monitoring-presensi') }}" class="admin-monitoring-refresh">Muat ulang</a>
    </div>

    @if($presensi->isEmpty())
        <p class="muted">Belum ada catatan presensi hari ini.</p>
    @else
        <div class="admin-monitoring-table-wrap">
            <table class="admin-monitoring-table admin-monitoring-table--attendance">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Karyawan</th>
                        <th>Jam Masuk</th>
                        <th>Jam Pulang</th>
                        <th>Status</th>
                        <th>Terlambat</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($presensi as $item)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $item->pengguna?->nama ?? 'Akun tidak tersedia' }}</td>
                            <td>{{ $item->waktu_masuk?->format('H:i') ?? '-' }}</td>
                            <td>{{ $item->waktu_pulang?->format('H:i') ?? '-' }}</td>
                            <td>
                                {{ $item->status_kehadiran }}
                                @if (in_array($item->status_kehadiran, ['Tidak Hadir', 'Lupa Presensi Pulang'], true) && $item->verifikator)
                                    <div class="muted admin-monitoring-verification-meta">
                                        Diverifikasi {{ $item->verifikator->nama }}@if($item->diverifikasi_pada) · {{ $item->diverifikasi_pada->format('H:i') }}@endif
                                    </div>
                                @endif
                            </td>
                            <td>{{ $item->menit_terlambat > 0 ? $item->menit_terlambat.' menit' : '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
