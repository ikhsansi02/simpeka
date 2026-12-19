@extends('layouts.dashboard')

@section('title', 'Detail Karyawan - SIMPEKA')

@section('content')
    <div class="welcome">
        <h2>Detail Karyawan</h2>
        <p>Informasi kepegawaian dan catatan riwayat skors {{ $karyawan->nama }}.</p>
    </div>

    <div class="panel" style="margin-bottom:20px;">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:16px;flex-wrap:wrap;">
            <div>
                <h3 style="margin:0 0 8px;">{{ $karyawan->nama }}</h3>
                <div style="color:#64748b;">{{ $karyawan->email }}</div>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <a href="{{ route('admin.karyawan.edit', $karyawan) }}" style="background:#2563eb;color:white;padding:10px 16px;border-radius:8px;text-decoration:none;">Edit Karyawan</a>
                <a href="{{ route('admin.karyawan.index') }}" style="background:#e2e8f0;color:#334155;padding:10px 16px;border-radius:8px;text-decoration:none;">Kembali</a>
            </div>
        </div>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:16px;margin-top:22px;">
            <div style="padding:14px;background:#f8fafc;border-radius:8px;">
                <small style="display:block;color:#64748b;margin-bottom:6px;">Status Kepegawaian</small>
                <strong>{{ $karyawan->status_kepegawaian ?? 'Aktif' }}</strong>
            </div>
            <div style="padding:14px;background:#f8fafc;border-radius:8px;">
                <small style="display:block;color:#64748b;margin-bottom:6px;">Status Akun</small>
                <strong>{{ $karyawan->status_akun }}</strong>
            </div>
            @if ($karyawan->tanggal_keluar)
                <div style="padding:14px;background:#f8fafc;border-radius:8px;">
                    <small style="display:block;color:#64748b;margin-bottom:6px;">Tanggal Keluar</small>
                    <strong>{{ $karyawan->tanggal_keluar->format('d M Y') }}</strong>
                </div>
            @endif
        </div>
    </div>

    <div class="panel">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:18px;">
            <div>
                <h3 style="margin:0 0 5px;">Riwayat Skors</h3>
                <p style="margin:0;color:#64748b;font-size:14px;">Catatan setiap periode skors yang pernah diberikan kepada karyawan.</p>
            </div>
            <span style="padding:6px 10px;background:#f1f5f9;color:#334155;border-radius:20px;font-size:13px;">{{ $riwayatSkors->count() }} catatan</span>
        </div>

        @forelse ($riwayatSkors as $riwayat)
            <div style="padding:16px;border:1px solid #e2e8f0;border-radius:10px;margin-bottom:12px;">
                <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:10px;">
                    <strong>Periode {{ $riwayatSkors->count() - $loop->index }}</strong>
                    <span style="color:#64748b;font-size:13px;">Dicatat {{ $riwayat->created_at->format('d M Y, H:i') }}</span>
                </div>
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin-bottom:12px;">
                    <div>
                        <small style="display:block;color:#64748b;margin-bottom:4px;">Mulai Skors</small>
                        <strong>{{ $riwayat->tanggal_mulai->format('d M Y') }}</strong>
                    </div>
                    <div>
                        <small style="display:block;color:#64748b;margin-bottom:4px;">Akhir Skors</small>
                        <strong>{{ $riwayat->tanggal_akhir->format('d M Y') }}</strong>
                    </div>
                </div>
                <small style="display:block;color:#64748b;margin-bottom:5px;">Alasan</small>
                <div style="white-space:pre-line;color:#334155;">{{ $riwayat->alasan }}</div>
            </div>
        @empty
            <div style="padding:28px;text-align:center;background:#f8fafc;border-radius:8px;color:#64748b;">
                Belum ada riwayat skors untuk karyawan ini.
            </div>
        @endforelse
    </div>
@endsection
