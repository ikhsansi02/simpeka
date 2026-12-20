@extends('layouts.dashboard')

@section('title', 'Data Karyawan - SIMPEKA')
@section('page-title', 'Data Karyawan')

@section('content')
    <div class="welcome">
        <h2>Data Karyawan</h2>
        <p>Kelola informasi, peran, dan status kepegawaian seluruh karyawan.</p>
    </div>

    @if (session('success'))
        <div class="employee-alert employee-alert-success">{{ session('success') }}</div>
    @endif

    <section class="employee-toolbar">
        <div>
            <h3>Daftar Karyawan</h3>
            <p>Informasi karyawan yang terdaftar dalam sistem SIMPEKA.</p>
        </div>
        <a class="employee-button employee-button-primary" href="{{ route('admin.karyawan.create') }}">＋ Tambah Karyawan</a>
    </section>

    <section class="panel employee-list-panel">
        <form method="GET" action="{{ route('admin.karyawan.index') }}" class="employee-filters">
            <label class="employee-field employee-search-field">
                <span>Pencarian</span>
                <input type="search" name="search" value="{{ $search }}" placeholder="Cari nama, email, jabatan, atau no. telepon...">
            </label>
            <label class="employee-field">
                <span>Status Kepegawaian</span>
                <select name="status_kepegawaian">
                    <option value="">Semua status</option>
                    @foreach (['Aktif', 'Skors', 'Resign', 'Diberhentikan', 'Kontrak Berakhir'] as $status)
                        <option value="{{ $status }}" @selected($statusKepegawaian === $status)>{{ $status }}</option>
                    @endforeach
                </select>
            </label>
            <label class="employee-field">
                <span>Status Akun</span>
                <select name="status_akun">
                    <option value="">Semua status</option>
                    <option value="Aktif" @selected($statusAkun === 'Aktif')>Aktif</option>
                    <option value="Nonaktif" @selected($statusAkun === 'Nonaktif')>Nonaktif</option>
                </select>
            </label>
            <div class="employee-filter-actions">
                <button class="employee-button employee-button-primary" type="submit">Terapkan</button>
                @if ($search !== '' || $statusKepegawaian || $statusAkun)
                    <a class="employee-button employee-button-light" href="{{ route('admin.karyawan.index') }}">Reset</a>
                @endif
            </div>
        </form>

        <div class="employee-table-wrap">
            <table class="employee-table">
                <thead>
                    <tr>
                        <th class="employee-number">No.</th>
                        <th>Nama Karyawan</th>
                        <th>Jabatan</th>
                        <th>No. Telepon</th>
                        <th>Peran</th>
                        <th>Status</th>
                        <th>Status Akun</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($karyawan as $item)
                        <tr>
                            <td class="employee-number">{{ $karyawan->firstItem() + $loop->index }}</td>
                            <td>
                                <div class="employee-name">{{ $item->nama }}</div>
                                <div class="employee-secondary">{{ $item->email }}</div>
                            </td>
                            <td>{{ $item->jabatan ?: '—' }}</td>
                            <td>
                                @if ($item->no_telp)
                                    <a class="employee-phone" href="tel:{{ preg_replace('/[^0-9+]/', '', $item->no_telp) }}">{{ $item->no_telp }}</a>
                                @else
                                    <span class="employee-secondary">Belum diisi</span>
                                @endif
                            </td>
                            <td><span class="employee-role">{{ ucfirst($item->role) }}</span></td>
                            <td>
                                @php
                                    $employmentTone = ($item->status_kepegawaian ?? 'Aktif') === 'Aktif' ? 'success' : (($item->status_kepegawaian ?? '') === 'Skors' ? 'warning' : 'danger');
                                @endphp
                                <span class="employee-status employee-status-{{ $employmentTone }}">{{ $item->status_kepegawaian ?? 'Aktif' }}</span>
                                @if ($item->status_kepegawaian === 'Skors' && $item->tanggal_mulai_skors && $item->tanggal_akhir_skors)
                                    <div class="employee-secondary employee-status-note">{{ $item->tanggal_mulai_skors->format('d/m/Y') }} – {{ $item->tanggal_akhir_skors->format('d/m/Y') }}</div>
                                @elseif ($item->tanggal_keluar)
                                    <div class="employee-secondary employee-status-note">Keluar: {{ $item->tanggal_keluar->format('d/m/Y') }}</div>
                                @endif
                            </td>
                            <td><span class="employee-status employee-status-{{ $item->status_akun === 'Aktif' ? 'success' : 'danger' }}">{{ $item->status_akun }}</span></td>
                            <td>
                                <div class="employee-row-actions">
                                    <a href="{{ route('admin.karyawan.show', $item->id) }}">Detail</a>
                                    <a href="{{ route('admin.karyawan.edit', $item->id) }}">Edit</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="employee-empty">
                                {{ $search !== '' || $statusKepegawaian || $statusAkun ? 'Tidak ada karyawan yang sesuai dengan filter.' : 'Belum ada data karyawan.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="employee-pagination">
            <span class="employee-secondary">
                Menampilkan {{ $karyawan->firstItem() ?? 0 }}–{{ $karyawan->lastItem() ?? 0 }} dari {{ $karyawan->total() }} karyawan
            </span>
            {{ $karyawan->links() }}
        </div>
    </section>

    <style>
        .employee-toolbar{display:flex;justify-content:space-between;align-items:center;gap:18px;margin:0 0 18px}
        .employee-toolbar h3{margin:0 0 5px;font-size:18px}.employee-toolbar p{margin:0;color:#64748b;font-size:13px}
        .employee-button{display:inline-flex;justify-content:center;align-items:center;min-height:40px;padding:10px 15px;border:0;border-radius:8px;font-size:13px;font-weight:600;text-decoration:none;cursor:pointer;white-space:nowrap}
        .employee-button-primary{background:#2563eb;color:#fff}.employee-button-primary:hover{background:#1d4ed8}
        .employee-button-light{background:#f1f5f9;color:#475569}
        .employee-alert{padding:13px 16px;margin-bottom:18px;border-radius:9px;font-size:14px}.employee-alert-success{background:#ecfdf5;color:#047857;border:1px solid #a7f3d0}
        .employee-list-panel{padding:22px}
        .employee-filters{display:grid;grid-template-columns:minmax(220px,1.6fr) minmax(170px,1fr) minmax(150px,.8fr) auto;gap:12px;align-items:end;margin-bottom:22px}
        .employee-field{display:grid;gap:7px;min-width:0}.employee-field span{font-size:12px;font-weight:600;color:#475569}
        .employee-field input,.employee-field select{width:100%;height:42px;padding:0 12px;border:1px solid #dbe2ea;border-radius:8px;background:#fff;color:#1e293b;font:inherit;font-size:13px;outline:none}
        .employee-field input:focus,.employee-field select:focus{border-color:#60a5fa;box-shadow:0 0 0 3px #dbeafe}
        .employee-filter-actions{display:flex;gap:8px;align-items:center}
        .employee-table-wrap{overflow-x:auto;border:1px solid #e8edf3;border-radius:10px}
        .employee-table{width:100%;min-width:1080px;border-collapse:separate;border-spacing:0;text-align:left;font-size:13px}
        .employee-table th{padding:14px 13px;background:#f8fafc;color:#64748b;font-size:11px;font-weight:700;letter-spacing:.035em;text-transform:uppercase;border-bottom:1px solid #e8edf3;white-space:nowrap}
        .employee-table td{padding:14px 13px;border-bottom:1px solid #eef2f6;color:#334155;vertical-align:middle}
        .employee-table tbody tr:last-child td{border-bottom:0}.employee-table tbody tr:hover{background:#fbfdff}
        .employee-number{width:48px;color:#94a3b8!important}
        .employee-name{font-weight:650;color:#1e293b;margin-bottom:4px}.employee-secondary{font-size:11px;color:#94a3b8}
        .employee-phone{color:#2563eb;text-decoration:none}.employee-phone:hover{text-decoration:underline}
        .employee-role{display:inline-flex;padding:5px 9px;border-radius:6px;background:#eff6ff;color:#1d4ed8;font-size:11px;font-weight:650}
        .employee-status{display:inline-flex;padding:5px 9px;border-radius:20px;font-size:11px;font-weight:650;white-space:nowrap}
        .employee-status-success{background:#ecfdf5;color:#047857}.employee-status-warning{background:#fffbeb;color:#b45309}.employee-status-danger{background:#fef2f2;color:#b91c1c}
        .employee-status-note{margin-top:6px;white-space:nowrap}
        .employee-row-actions{display:flex;gap:12px;white-space:nowrap}.employee-row-actions a{font-size:12px;font-weight:600;color:#2563eb}.employee-row-actions a:first-child{color:#0f766e}
        .employee-empty{text-align:center!important;padding:35px!important;color:#94a3b8!important}
        .employee-pagination{display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;margin-top:18px;font-size:12px}
        @media(max-width:900px){.employee-filters{grid-template-columns:repeat(2,minmax(0,1fr))}.employee-search-field{grid-column:1/-1}.employee-filter-actions{grid-column:1/-1}}
        @media(max-width:600px){.employee-toolbar{align-items:flex-start;flex-direction:column}.employee-toolbar .employee-button{width:100%}.employee-list-panel{padding:15px}.employee-filters{grid-template-columns:1fr}.employee-search-field,.employee-filter-actions{grid-column:auto}.employee-filter-actions .employee-button{flex:1}.employee-pagination{align-items:flex-start;flex-direction:column}}
    </style>
@endsection