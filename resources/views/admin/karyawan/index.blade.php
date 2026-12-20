@extends('layouts.dashboard')

@section('title', 'Data Karyawan - SIMPEKA')

@section('content')
    <div class="welcome">
        <h2>Data Karyawan</h2>
        <p>Kelola data dan status kepegawaian yang terdaftar di SIMPEKA.</p>
    </div>
    <div class="panel">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:20px;">
            <h3 style="margin:0;">Daftar Karyawan</h3>
            <a href="{{ route('admin.karyawan.create') }}" style="background:#2563eb;color:white;padding:10px 16px;border-radius:8px;text-decoration:none;">+ Tambah Karyawan</a>
        </div>
        @if (session('success'))
            <div style="padding:12px;margin-bottom:16px;background:#dcfce7;color:#166534;border-radius:8px;">{{ session('success') }}</div>
        @endif
        <form method="GET" action="{{ route('admin.karyawan.index') }}" style="display:grid;grid-template-columns:minmax(220px,2fr) repeat(2,minmax(160px,1fr)) auto auto;gap:10px;align-items:end;margin-bottom:18px;">
            <label style="display:grid;gap:6px;color:#475569;font-size:12px;font-weight:600;">Cari karyawan
                <input type="search" name="search" value="{{ $search }}" placeholder="Nama atau email..." aria-label="Cari nama atau email karyawan"
                       style="width:100%;min-width:0;padding:11px 12px;border:1px solid #cbd5e1;border-radius:8px;">
            </label>
            <label style="display:grid;gap:6px;color:#475569;font-size:12px;font-weight:600;">Status kepegawaian
                <select name="status_kepegawaian" style="width:100%;padding:11px 12px;border:1px solid #cbd5e1;border-radius:8px;background:white;">
                    <option value="">Semua status</option>
                    @foreach (['Aktif', 'Skors', 'Resign', 'Diberhentikan', 'Kontrak Berakhir'] as $status)
                        <option value="{{ $status }}" @selected($statusKepegawaian === $status)>{{ $status }}</option>
                    @endforeach
                </select>
            </label>
            <label style="display:grid;gap:6px;color:#475569;font-size:12px;font-weight:600;">Status akun
                <select name="status_akun" style="width:100%;padding:11px 12px;border:1px solid #cbd5e1;border-radius:8px;background:white;">
                    <option value="">Semua status</option>
                    <option value="Aktif" @selected($statusAkun === 'Aktif')>Aktif</option>
                    <option value="Nonaktif" @selected($statusAkun === 'Nonaktif')>Nonaktif</option>
                </select>
            </label>
            <button type="submit" style="background:#2563eb;color:white;border:0;padding:11px 18px;border-radius:8px;cursor:pointer;">Terapkan</button>
            @if ($search !== '' || $statusKepegawaian || $statusAkun)
                <a href="{{ route('admin.karyawan.index') }}" style="background:#e2e8f0;color:#334155;padding:11px 16px;border-radius:8px;text-decoration:none;text-align:center;">Reset</a>
            @endif
        </form>
        <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;min-width:820px;">
                <thead><tr style="background:#f1f5f9;text-align:left;">
                    <th style="padding:12px;">No.</th><th style="padding:12px;">Nama</th><th style="padding:12px;">Email</th>
                    <th style="padding:12px;">Status Kepegawaian</th><th style="padding:12px;">Status Akun</th><th style="padding:12px;">Aksi</th>
                </tr></thead>
                <tbody>
                @forelse ($karyawan as $item)
                    <tr style="border-bottom:1px solid #e2e8f0;">
                        <td style="padding:12px;">{{ $karyawan->firstItem() + $loop->index }}</td>
                        <td style="padding:12px;">{{ $item->nama }}</td>
                        <td style="padding:12px;">{{ $item->email }}</td>
                        <td style="padding:12px;">
                            <span style="padding:5px 10px;border-radius:20px;background:{{ ($item->status_kepegawaian ?? 'Aktif') === 'Aktif' ? '#dcfce7' : (($item->status_kepegawaian ?? '') === 'Skors' ? '#fef3c7' : '#fee2e2') }};color:{{ ($item->status_kepegawaian ?? 'Aktif') === 'Aktif' ? '#166534' : (($item->status_kepegawaian ?? '') === 'Skors' ? '#92400e' : '#991b1b') }};">
                                {{ $item->status_kepegawaian ?? 'Aktif' }}
                            </span>
                            @if ($item->status_kepegawaian === 'Skors' && $item->tanggal_mulai_skors && $item->tanggal_akhir_skors)
                                <small style="display:block;margin-top:5px;color:#64748b;">{{ $item->tanggal_mulai_skors->format('d/m/Y') }} – {{ $item->tanggal_akhir_skors->format('d/m/Y') }}</small>
                            @elseif ($item->tanggal_keluar)
                                <small style="display:block;margin-top:5px;color:#64748b;">Keluar: {{ $item->tanggal_keluar->format('d/m/Y') }}</small>
                            @endif
                        </td>
                        <td style="padding:12px;">
                            <span style="padding:5px 10px;border-radius:20px;background:{{ $item->status_akun === 'Aktif' ? '#dcfce7' : '#fee2e2' }};color:{{ $item->status_akun === 'Aktif' ? '#166534' : '#991b1b' }};">{{ $item->status_akun }}</span>
                        </td>
                        <td style="padding:12px;white-space:nowrap;"><a href="{{ route('admin.karyawan.show', $item->id) }}" style="color:#0f766e;text-decoration:none;margin-right:10px;">Detail</a><a href="{{ route('admin.karyawan.edit', $item->id) }}" style="color:#2563eb;text-decoration:none;">Edit</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="padding:24px;text-align:center;color:#64748b;">{{ $search !== '' || $statusKepegawaian || $statusAkun ? 'Tidak ada karyawan yang sesuai dengan filter.' : 'Belum ada data karyawan.' }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top:20px;">{{ $karyawan->links() }}</div>
    </div>
@endsection
