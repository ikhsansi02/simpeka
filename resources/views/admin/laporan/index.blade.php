@extends('layouts.dashboard')

@section('title', 'Laporan - SIMPEKA')
@section('page-title', 'Laporan')

@section('content')
    <header class="page-intro">
        <h1>Laporan Presensi Karyawan</h1>
        <p>Lihat dan unduh rekap kehadiran karyawan berdasarkan periode dan nama karyawan.</p>
    </header>

    <nav class="report-tabs" aria-label="Jenis laporan">
        <a class="active" href="{{ route('admin.laporan.index') }}">Laporan Presensi</a>
        <a href="{{ route('admin.laporan.cuti') }}">Laporan Cuti</a>
    </nav>

    <section class="panel">
        <h3 style="margin:0 0 18px;">Filter laporan</h3>
        <form method="GET" action="{{ route('admin.laporan.index') }}" class="report-filters">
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
                <a class="report-button report-export" href="{{ route('admin.laporan.export', request()->query()) }}">Unduh CSV</a>
            </div>
        </form>
        @if ($errors->any()) <div class="report-error">{{ $errors->first() }}</div> @endif
        <p class="report-hint">File CSV menggunakan UTF-8 dan pemisah titik koma, sehingga dapat dibuka di Microsoft Excel.</p>
    </section>

    <section class="report-summary">
        <article><span>Total catatan</span><strong>{{ $ringkasan['total'] }}</strong></article>
        <article><span>Hadir tepat waktu</span><strong>{{ $ringkasan['hadir'] }}</strong></article>
        <article><span>Terlambat</span><strong>{{ $ringkasan['terlambat'] }}</strong></article>
    </section>

    <section class="panel">
        <h3 style="margin:0 0 16px;">Detail presensi</h3>
        <div class="report-table-wrap">
            <table class="report-table">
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
                        <tr><td colspan="8" class="report-empty">Belum ada data presensi untuk filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top:18px;">{{ $presensi->links() }}</div>
    </section>
@endsection

<style>
.report-tabs{display:flex;gap:8px;margin:0 0 18px;border-bottom:1px solid #dbe3ef}
.report-tabs a{padding:11px 16px;color:#52627b;font-size:13px;font-weight:700;border-bottom:2px solid transparent}
.report-tabs a.active{color:#1d4ed8;border-color:#2563eb}
.report-filters{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;align-items:end}
.report-filters label{display:grid;gap:7px;color:#52627b;font-size:12px;font-weight:600}
.report-filters input,.report-filters select{width:100%;min-width:0;padding:10px 11px;border:1px solid #d8e1ed;border-radius:8px;background:#fff;color:#172554;font:inherit}
.report-actions{grid-column:1/-1;display:flex;align-items:center;flex-wrap:wrap;gap:9px}
.report-button,.report-reset{display:inline-flex;align-items:center;justify-content:center;padding:10px 14px;border:0;border-radius:8px;background:#2563eb;color:#fff;font-size:12px;font-weight:700;cursor:pointer}
.report-reset{background:#eef2f7;color:#475569}.report-export{background:#2563eb}
.report-hint{margin:13px 0 0;color:#8290a5;font-size:11px}.report-error{margin-top:12px;color:#b91c1c;font-size:12px}
.report-summary{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin-bottom:20px}
.report-summary article{display:flex;flex-direction:column;gap:8px;padding:18px;border:1px solid #e2e8f0;border-radius:12px;background:#fff}
.report-summary span{color:#64748b;font-size:12px}.report-summary strong{color:#172554;font-size:25px}
.report-table-wrap{overflow-x:auto}.report-table{width:100%;border-collapse:collapse;min-width:1000px}
.report-table th,.report-table td{padding:12px;text-align:left;vertical-align:top;border-bottom:1px solid #e8edf4;font-size:12px;white-space:nowrap}
.report-table th{background:#f1f5f9;color:#475569;font-size:11px}
.report-status{display:inline-block;padding:5px 9px;border-radius:20px;font-size:10px;font-weight:700}
.report-on-time{background:#ecfdf5;color:#047857}.report-late{background:#fffbeb;color:#b45309}.report-absent{background:#fef2f2;color:#b91c1c}
.report-note{min-width:180px;max-width:280px;white-space:normal!important;overflow-wrap:anywhere}
.report-empty{text-align:center!important;color:#8290a5;padding:25px!important}
@media(max-width:800px){.report-filters{grid-template-columns:1fr 1fr}}
@media(max-width:520px){.report-filters,.report-summary{grid-template-columns:1fr}.report-actions>*{flex:1}.report-tabs a{padding:10px 11px;font-size:12px}}
</style>
