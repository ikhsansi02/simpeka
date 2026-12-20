@extends('layouts.dashboard')

@section('title', 'Rekam Presensi - SIMPEKA')
@section('page-title', 'Rekam Presensi')

@section('content')
    <header class="page-intro">
        <h1>Rekam Presensi Karyawan</h1>
        <p>Telusuri riwayat kehadiran karyawan berdasarkan nama dan rentang tanggal.</p>
    </header>

    <section class="panel">
        <h2 style="margin:0 0 18px;">Filter Rekam Presensi</h2>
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
        <article><span>Total catatan</span><strong>{{ $ringkasan['total'] }}</strong></article>
        <article><span>Hadir</span><strong>{{ $ringkasan['hadir'] }}</strong></article>
        <article><span>Terlambat</span><strong>{{ $ringkasan['terlambat'] }}</strong></article>
        <article><span>Tidak hadir</span><strong>{{ $ringkasan['tidak_hadir'] }}</strong></article>
        <article><span>Total keterlambatan</span><strong>{{ $ringkasan['menit_terlambat'] }} <small>menit</small></strong></article>
    </section>

    <section class="panel">
        <div class="record-heading">
            <div>
                <h2 style="margin:0 0 5px;">Riwayat Presensi</h2>
                <p class="muted" style="margin:0;font-size:12px;">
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
                        <tr><td colspan="7" class="record-empty">Tidak ada rekam presensi pada periode dan filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top:18px;">{{ $presensi->links() }}</div>
    </section>
@endsection

<style>
.record-filters{display:grid;grid-template-columns:1.4fr 1fr 1fr;gap:14px;align-items:end}
.record-filters label{display:grid;gap:7px;color:#52627b;font-size:12px;font-weight:600}
.record-filters input,.record-filters select{width:100%;min-width:0;padding:10px 11px;border:1px solid #d8e1ed;border-radius:8px;background:#fff;color:#172554;font:inherit}
.record-actions{grid-column:1/-1;display:flex;gap:9px}
.record-actions button,.record-actions a{display:inline-flex;align-items:center;justify-content:center;padding:10px 16px;border:0;border-radius:8px;background:#2563eb;color:#fff;font-size:12px;font-weight:700;cursor:pointer}
.record-actions a{background:#eef2f7;color:#475569}
.record-summary{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:12px;margin-bottom:20px}
.record-summary article{display:flex;flex-direction:column;gap:8px;min-width:0;padding:17px;border:1px solid #e2e8f0;border-radius:12px;background:#fff}
.record-summary span{color:#64748b;font-size:12px}.record-summary strong{color:#172554;font-size:25px;overflow-wrap:anywhere}
.record-summary strong small{font-size:11px;font-weight:500;color:#64748b}
.record-heading{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:18px}
.record-count{padding:6px 10px;border-radius:20px;background:#eff6ff;color:#1d4ed8;font-size:11px;font-weight:700}
.record-table-wrap{overflow-x:auto}.record-table{width:100%;border-collapse:collapse;min-width:950px}
.record-table th,.record-table td{padding:12px;text-align:left;vertical-align:top;border-bottom:1px solid #e8edf4;font-size:12px}
.record-table th{background:#f1f5f9;color:#475569;font-size:11px;white-space:nowrap}
.record-table td small{display:block;margin-top:4px;color:#64748b;white-space:normal;max-width:220px;overflow-wrap:anywhere}
.record-status{display:inline-block;padding:5px 9px;border-radius:20px;background:#eff6ff;color:#1d4ed8;font-size:10px;font-weight:700;white-space:nowrap}
.record-empty{text-align:center!important;color:#8290a5;padding:25px!important}
@media(max-width:1000px){.record-summary{grid-template-columns:repeat(3,minmax(0,1fr))}.record-filters{grid-template-columns:1fr 1fr}}
@media(max-width:600px){.record-summary,.record-filters{grid-template-columns:repeat(2,minmax(0,1fr))}.record-filters label:first-child{grid-column:1/-1}.record-summary article:last-child{grid-column:1/-1}.record-actions>*{flex:1}.record-heading{align-items:flex-start;flex-direction:column}}
</style>
