@extends(request()->boolean('modal') ? 'layouts.modal-fragment' : 'layouts.dashboard')

@section('title', 'Detail Karyawan - SIMPEKA')

@section('content')
    <div class="welcome">
        <h2>Detail Karyawan</h2>
        <p>Informasi dan seluruh catatan kepegawaian {{ $karyawan->nama }}.</p>
    </div>

    <div class="panel" style="margin-bottom:20px;">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:16px;flex-wrap:wrap;">
            <div>
                <h3 style="margin:0 0 8px;">{{ $karyawan->nama }}</h3>
                <div style="color:#64748b;">{{ $karyawan->email }}</div>
                <div style="margin-top:6px;color:#64748b;font-size:13px;">{{ $karyawan->jabatan ?: "Jabatan belum diisi" }} · {{ $karyawan->no_telp ?: "Nomor telepon belum diisi" }}</div>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                @if (request()->boolean('modal'))
                    <button type="button" data-employee-modal-url="{{ route('admin.karyawan.edit', $karyawan) }}" data-modal-title="Ubah Karyawan" style="background:#2563eb;color:white;padding:10px 16px;border:0;border-radius:8px;cursor:pointer;">Edit Karyawan</button>
                    <button type="button" data-close-employee-modal style="background:#e2e8f0;color:#334155;padding:10px 16px;border:0;border-radius:8px;cursor:pointer;">Kembali</button>
                @else
                                    <a href="{{ route('admin.karyawan.edit', $karyawan) }}" style="background:#2563eb;color:white;padding:10px 16px;border-radius:8px;text-decoration:none;">Edit Karyawan</a>
                <a href="{{ route('admin.karyawan.index') }}" style="background:#e2e8f0;color:#334155;padding:10px 16px;border-radius:8px;text-decoration:none;">Kembali</a>
                @endif
            </div>
        </div>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:16px;margin-top:22px;">
            <div style="padding:14px;background:#f8fafc;border-radius:8px;"><small style="display:block;color:#64748b;margin-bottom:6px;">Jabatan</small><strong>{{ $karyawan->jabatan ?: "Belum diisi" }}</strong></div>
            <div style="padding:14px;background:#f8fafc;border-radius:8px;"><small style="display:block;color:#64748b;margin-bottom:6px;">Nomor Telepon</small><strong>{{ $karyawan->no_telp ?: "Belum diisi" }}</strong></div>
            <div style="padding:14px;background:#f8fafc;border-radius:8px;"><small style="display:block;color:#64748b;margin-bottom:6px;">Peran</small><strong>{{ ucfirst($karyawan->role) }}</strong></div>
            <div style="padding:14px;background:#f8fafc;border-radius:8px;">
                <small style="display:block;color:#64748b;margin-bottom:6px;">Status Kepegawaian</small>
                <strong>{{ $karyawan->status_kepegawaian ?? 'Aktif' }}</strong>
            </div>
            <div style="padding:14px;background:#f8fafc;border-radius:8px;">
                <small style="display:block;color:#64748b;margin-bottom:6px;">Status Akun</small>
                <strong>{{ $karyawan->status_akun }}</strong>
            </div>
            <div style="padding:14px;background:#f8fafc;border-radius:8px;">
                <small style="display:block;color:#64748b;margin-bottom:6px;">Total Presensi</small>
                <strong>{{ $totalPresensi }}</strong>
            </div>
            <div style="padding:14px;background:#f8fafc;border-radius:8px;">
                <small style="display:block;color:#64748b;margin-bottom:6px;">Total Pengajuan Cuti</small>
                <strong>{{ $totalCuti }}</strong>
            </div>
            @if ($karyawan->tanggal_keluar)
                <div style="padding:14px;background:#f8fafc;border-radius:8px;">
                    <small style="display:block;color:#64748b;margin-bottom:6px;">Tanggal Keluar</small>
                    <strong>{{ $karyawan->tanggal_keluar->format('d M Y') }}</strong>
                </div>
            @endif
        </div>
    </div>

    <div class="panel" style="margin-bottom:20px;">
        <h3 style="margin:0 0 5px;">Riwayat Status Kepegawaian</h3>
        <p style="margin:0 0 18px;color:#64748b;font-size:14px;">Perubahan status, termasuk saat karyawan diaktifkan kembali.</p>
        @forelse ($riwayatStatus as $riwayat)
            <div style="padding:14px;border:1px solid #e2e8f0;border-radius:9px;margin-bottom:10px;">
                <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:7px;">
                    <strong>{{ $riwayat->status_sebelumnya ?? 'Awal' }} → {{ $riwayat->status_baru }}</strong>
                    <small style="color:#64748b;">{{ $riwayat->created_at->format('d M Y, H:i') }}</small>
                </div>
                <div style="color:#475569;">{{ $riwayat->keterangan ?: 'Tidak ada keterangan.' }}</div>
                <small style="display:block;color:#64748b;margin-top:7px;">
                    {{ $riwayat->admin ? 'Diubah oleh '.$riwayat->admin->nama : 'Dicatat oleh sistem' }}
                </small>
            </div>
        @empty
            <div style="padding:22px;text-align:center;background:#f8fafc;border-radius:8px;color:#64748b;">Belum ada riwayat perubahan status.</div>
        @endforelse
    </div>

    <div class="panel" style="margin-bottom:20px;">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:16px;">
            <div>
                <h3 style="margin:0 0 5px;">Riwayat Presensi</h3>
                <p style="margin:0;color:#64748b;font-size:14px;">Menampilkan maksimal 30 catatan presensi terbaru.</p>
            </div>
            <strong>{{ $totalPresensi }} catatan</strong>
        </div>
        <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;min-width:650px;">
                <thead><tr style="text-align:left;background:#f8fafc;">
                    <th style="padding:11px;">Tanggal</th><th style="padding:11px;">Masuk</th><th style="padding:11px;">Pulang</th><th style="padding:11px;">Status</th><th style="padding:11px;">Terlambat</th>
                </tr></thead>
                <tbody>
                    @forelse ($riwayatPresensi as $presensi)
                        <tr style="border-top:1px solid #e2e8f0;">
                            <td style="padding:11px;">{{ $presensi->tanggal?->format('d M Y') ?? '-' }}</td>
                            <td style="padding:11px;">{{ $presensi->waktu_masuk?->format('H:i') ?? '-' }}</td>
                            <td style="padding:11px;">{{ $presensi->waktu_pulang?->format('H:i') ?? '-' }}</td>
                            <td style="padding:11px;">{{ $presensi->status_kehadiran }}</td>
                            <td style="padding:11px;">{{ (int) $presensi->menit_terlambat }} menit</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" style="padding:22px;text-align:center;color:#64748b;">Belum ada data presensi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="panel" style="margin-bottom:20px;">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:16px;">
            <div>
                <h3 style="margin:0 0 5px;">Riwayat Cuti</h3>
                <p style="margin:0;color:#64748b;font-size:14px;">Menampilkan maksimal 30 pengajuan cuti terbaru.</p>
            </div>
            <strong>{{ $totalCuti }} pengajuan</strong>
        </div>
        @forelse ($riwayatCuti as $cuti)
            <div style="padding:14px;border:1px solid #e2e8f0;border-radius:9px;margin-bottom:10px;">
                <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:8px;">
                    <strong>{{ $cuti->tanggal_mulai?->format('d M Y') }} – {{ $cuti->tanggal_selesai?->format('d M Y') }}</strong>
                    <span style="font-size:13px;color:#475569;">{{ $cuti->status }}</span>
                </div>
                <div style="color:#334155;white-space:pre-line;">{{ $cuti->alasan }}</div>
                @if ($cuti->catatan_admin)
                    <div style="margin-top:9px;padding:10px;background:#f8fafc;border-radius:7px;color:#475569;">
                        <strong>Catatan admin:</strong> {{ $cuti->catatan_admin }}
                    </div>
                @endif
                <small style="display:block;color:#64748b;margin-top:8px;">
                    Diajukan {{ $cuti->tanggal_diajukan?->format('d M Y, H:i') ?? '-' }}
                    @if ($cuti->peninjau) · Ditinjau oleh {{ $cuti->peninjau->nama }} @endif
                </small>
            </div>
        @empty
            <div style="padding:22px;text-align:center;background:#f8fafc;border-radius:8px;color:#64748b;">Belum ada pengajuan cuti.</div>
        @endforelse
    </div>

    <div class="panel">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:16px;">
            <div>
                <h3 style="margin:0 0 5px;">Riwayat Skors</h3>
                <p style="margin:0;color:#64748b;font-size:14px;">Periode dan alasan skors yang pernah diberikan.</p>
            </div>
            <strong>{{ $riwayatSkors->count() }} catatan</strong>
        </div>
        @forelse ($riwayatSkors as $riwayat)
            <div style="padding:14px;border:1px solid #e2e8f0;border-radius:9px;margin-bottom:10px;">
                <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:10px;">
                    <strong>Periode {{ $riwayatSkors->count() - $loop->index }}</strong>
                    <small style="color:#64748b;">Dicatat {{ $riwayat->created_at->format('d M Y, H:i') }}</small>
                </div>
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin-bottom:10px;">
                    <div><small style="display:block;color:#64748b;">Mulai Skors</small><strong>{{ $riwayat->tanggal_mulai->format('d M Y') }}</strong></div>
                    <div><small style="display:block;color:#64748b;">Akhir Skors</small><strong>{{ $riwayat->tanggal_akhir->format('d M Y') }}</strong></div>
                </div>
                <small style="display:block;color:#64748b;margin-bottom:5px;">Alasan</small>
                <div style="white-space:pre-line;color:#334155;">{{ $riwayat->alasan }}</div>
            </div>
        @empty
            <div style="padding:22px;text-align:center;background:#f8fafc;border-radius:8px;color:#64748b;">Belum ada riwayat skors.</div>
        @endforelse
    </div>
@endsection
