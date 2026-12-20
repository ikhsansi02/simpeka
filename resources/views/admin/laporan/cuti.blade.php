@extends('layouts.dashboard')

@section('title', 'Laporan Cuti - SIMPEKA')
@section('page-title', 'Laporan Cuti')

@section('content')
    <header class="page-intro">
        <h1>Laporan Cuti Karyawan</h1>
        <p>Lihat rekap pengajuan cuti, status persetujuan, dan catatan administrator.</p>
    </header>

    <nav class="report-tabs" aria-label="Jenis laporan">
        <a href="{{ route('admin.laporan.index') }}">Laporan Presensi</a>
        <a class="active" href="{{ route('admin.laporan.cuti') }}">Laporan Cuti</a>
    </nav>

    <section class="panel">
        <h3 style="margin:0 0 18px;">Filter laporan</h3>
        <form method="GET" action="{{ route('admin.laporan.cuti') }}" class="report-filters">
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
                <a class="report-button report-export" href="{{ route('admin.laporan.cuti.export', request()->query()) }}">Unduh CSV</a>
            </div>
        </form>
        @if ($errors->any()) <div class="report-error">{{ $errors->first() }}</div> @endif
        <p class="report-hint">Rentang tanggal memfilter tanggal pengajuan cuti. File CSV dapat dibuka di Microsoft Excel.</p>
    </section>

    <section class="report-summary">
        <article><span>Total pengajuan</span><strong>{{ $ringkasan['total'] }}</strong></article>
        <article><span>Menunggu</span><strong>{{ $ringkasan['menunggu'] }}</strong></article>
        <article><span>Disetujui</span><strong>{{ $ringkasan['disetujui'] }}</strong></article>
        <article><span>Ditolak</span><strong>{{ $ringkasan['ditolak'] }}</strong></article>
    </section>

    <section class="panel">
        <h3 style="margin:0 0 16px;">Detail pengajuan cuti</h3>
        <div class="report-table-wrap">
            <table class="report-table">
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
                        <tr><td colspan="6" class="report-empty">Belum ada pengajuan cuti untuk filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top:18px;">{{ $cuti->links() }}</div>
    </section>
@endsection

<style>
.report-tabs{display:flex;gap:8px;margin:0 0 18px;border-bottom:1px solid #dbe3ef}
.report-tabs a{padding:11px 16px;color:#52627b;font-size:13px;font-weight:700;border-bottom:2px solid transparent}
.report-tabs a.active{color:#1d4ed8;border-color:#2563eb}
.report-filters{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;align-items:end}
.report-filters label{display:grid;gap:7px;color:#52627b;font-size:12px;font-weight:600}
.report-filters input,.report-filters select{width:100%;min-width:0;padding:10px 11px;border:1px solid #d8e1ed;border-radius:8px;background:#fff;color:#172554;font:inherit}
.report-actions{grid-column:1/-1;display:flex;align-items:center;flex-wrap:wrap;gap:9px}
.report-button,.report-reset{display:inline-flex;align-items:center;justify-content:center;padding:10px 14px;border:0;border-radius:8px;background:#2563eb;color:#fff;font-size:12px;font-weight:700;cursor:pointer}
.report-reset{background:#eef2f7;color:#475569}.report-export{background:#16834a}
.report-hint{margin:13px 0 0;color:#8290a5;font-size:11px}.report-error{margin-top:12px;color:#b91c1c;font-size:12px}
.report-summary{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-bottom:20px}
.report-summary article{display:flex;flex-direction:column;gap:8px;padding:18px;border:1px solid #e2e8f0;border-radius:12px;background:#fff}
.report-summary span{color:#64748b;font-size:12px}.report-summary strong{color:#172554;font-size:25px}
.report-table-wrap{overflow-x:auto}.report-table{width:100%;border-collapse:collapse;min-width:900px}
.report-table th,.report-table td{padding:12px;text-align:left;vertical-align:top;border-bottom:1px solid #e8edf4;font-size:12px}
.report-table th{background:#f1f5f9;color:#475569;font-size:11px;white-space:nowrap}
.report-status{display:inline-block;padding:5px 9px;border-radius:20px;font-size:10px;font-weight:700;white-space:nowrap}
.report-menunggu{background:#fff7e6;color:#a16207}.report-disetujui{background:#e9f8ef;color:#16834a}.report-ditolak{background:#fff0f0;color:#c13b3b}
.report-reason{min-width:160px;max-width:260px;white-space:normal;overflow-wrap:anywhere}
.report-empty{text-align:center!important;color:#8290a5;padding:25px!important}
@media(max-width:1000px){.report-filters{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:520px){.report-filters,.report-summary{grid-template-columns:1fr}.report-actions>*{flex:1}.report-tabs a{padding:10px 11px;font-size:12px}}
</style>
