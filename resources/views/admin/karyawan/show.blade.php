@extends(request()->boolean('modal') ? 'layouts.modal-fragment' : 'layouts.dashboard')

@section('title', 'Detail Karyawan - SIMPEKA')

@section('content')
    <div class="welcome">
        <h2>Detail Karyawan</h2>
        <p>Informasi dan seluruh catatan kepegawaian {{ $karyawan->nama }}.</p>
    </div>

    <section class="panel employee-detail-panel">
        <div class="employee-detail-header">
            <div>
                <h3 class="employee-detail-name">{{ $karyawan->nama }}</h3>
                <div class="employee-detail-muted">{{ $karyawan->email }}</div>
                <div class="employee-detail-subtitle">{{ $karyawan->jabatan ?: "Jabatan belum diisi" }} · {{ $karyawan->no_telp ?: "Nomor telepon belum diisi" }}</div>
            </div>
            <div class="employee-detail-actions">
                @if (request()->boolean('modal'))
                    <button type="button" class="employee-button employee-button-primary" data-employee-modal-url="{{ route('admin.karyawan.edit', $karyawan) }}" data-modal-title="Ubah Karyawan">Edit Karyawan</button>
                    <button type="button" class="employee-button employee-button-light" data-close-employee-modal>Kembali</button>
                @else
                    <a class="employee-button employee-button-primary" href="{{ route('admin.karyawan.edit', $karyawan) }}">Edit Karyawan</a>
                    <a class="employee-button employee-button-light" href="{{ route('admin.karyawan.index') }}">Kembali</a>
                @endif
            </div>
        </div>

        <div class="employee-detail-stats">
            <div class="employee-detail-stat"><small>Jabatan</small><strong>{{ $karyawan->jabatan ?: "Belum diisi" }}</strong></div>
            <div class="employee-detail-stat"><small>Nomor Telepon</small><strong>{{ $karyawan->no_telp ?: "Belum diisi" }}</strong></div>
            <div class="employee-detail-stat"><small>Peran</small><strong>{{ ucfirst($karyawan->role) }}</strong></div>
            <div class="employee-detail-stat"><small>Status Kepegawaian</small><strong>{{ $karyawan->status_kepegawaian ?? 'Aktif' }}</strong></div>
            <div class="employee-detail-stat"><small>Status Akun</small><strong>{{ $karyawan->status_akun }}</strong></div>
            <div class="employee-detail-stat"><small>Total Presensi</small><strong>{{ $totalPresensi }}</strong></div>
            <div class="employee-detail-stat"><small>Total Pengajuan Cuti</small><strong>{{ $totalCuti }}</strong></div>
            @if ($karyawan->tanggal_keluar)
                <div class="employee-detail-stat"><small>Tanggal Keluar</small><strong>{{ $karyawan->tanggal_keluar->format('d M Y') }}</strong></div>
            @endif
        </div>
    </section>

    <section class="panel employee-detail-panel">
        <h3 class="employee-history-title">Riwayat Status Kepegawaian</h3>
        <p class="employee-history-description">Perubahan status, termasuk saat karyawan diaktifkan kembali.</p>
        @forelse ($riwayatStatus as $riwayat)
            <article class="employee-history-card">
                <div class="employee-history-card-header">
                    <strong>{{ $riwayat->status_sebelumnya ?? 'Awal' }} → {{ $riwayat->status_baru }}</strong>
                    <small>{{ $riwayat->created_at->format('d M Y, H:i') }}</small>
                </div>
                <div class="employee-history-copy">{{ $riwayat->keterangan ?: 'Tidak ada keterangan.' }}</div>
                <small class="employee-history-meta">{{ $riwayat->admin ? 'Diubah oleh '.$riwayat->admin->nama : 'Dicatat oleh sistem' }}</small>
            </article>
        @empty
            @include('admin.karyawan.partials.empty-state', ['message' => 'Belum ada riwayat perubahan status.'])
        @endforelse
    </section>

    <section class="panel employee-detail-panel">
        <div class="employee-history-section-heading">
            <div>
                <h3 class="employee-history-title">Riwayat Presensi</h3>
                <p class="employee-history-description">Menampilkan maksimal 30 catatan presensi terbaru.</p>
            </div>
            <strong>{{ $totalPresensi }} catatan</strong>
        </div>
        <div class="employee-history-table-wrap">
            <table class="employee-history-table">
                <thead><tr>
                    <th>Tanggal</th><th>Masuk</th><th>Pulang</th><th>Status</th><th>Terlambat</th>
                </tr></thead>
                <tbody>
                    @forelse ($riwayatPresensi as $presensi)
                        <tr>
                            <td>{{ $presensi->tanggal?->format('d M Y') ?? '-' }}</td>
                            <td>{{ $presensi->waktu_masuk?->format('H:i') ?? '-' }}</td>
                            <td>{{ $presensi->waktu_pulang?->format('H:i') ?? '-' }}</td>
                            <td>{{ $presensi->status_kehadiran }}</td>
                            <td>{{ (int) $presensi->menit_terlambat }} menit</td>
                        </tr>
                    @empty
                        <tr><td colspan="5">@include('admin.karyawan.partials.empty-state', ['message' => 'Belum ada data presensi.'])</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel employee-detail-panel">
        <div class="employee-history-section-heading">
            <div>
                <h3 class="employee-history-title">Riwayat Cuti</h3>
                <p class="employee-history-description">Menampilkan maksimal 30 pengajuan cuti terbaru.</p>
            </div>
            <strong>{{ $totalCuti }} pengajuan</strong>
        </div>
        @forelse ($riwayatCuti as $cuti)
            <article class="employee-history-card">
                <div class="employee-history-card-header">
                    <strong>{{ $cuti->tanggal_mulai?->format('d M Y') }} – {{ $cuti->tanggal_selesai?->format('d M Y') }}</strong>
                    <span class="employee-history-status">{{ $cuti->status }}</span>
                </div>
                <div class="employee-history-copy employee-history-preline">{{ $cuti->alasan }}</div>
                @if ($cuti->catatan_admin)
                    <div class="employee-history-admin-note"><strong>Catatan admin:</strong> {{ $cuti->catatan_admin }}</div>
                @endif
                <small class="employee-history-meta">
                    Diajukan {{ $cuti->tanggal_diajukan?->format('d M Y, H:i') ?? '-' }}
                    @if ($cuti->peninjau) · Ditinjau oleh {{ $cuti->peninjau->nama }} @endif
                </small>
            </article>
        @empty
            @include('admin.karyawan.partials.empty-state', ['message' => 'Belum ada pengajuan cuti.'])
        @endforelse
    </section>

    <section class="panel employee-detail-panel">
        <div class="employee-history-section-heading">
            <div>
                <h3 class="employee-history-title">Riwayat Skors</h3>
                <p class="employee-history-description">Periode dan alasan skors yang pernah diberikan.</p>
            </div>
            <strong>{{ $riwayatSkors->count() }} catatan</strong>
        </div>
        @forelse ($riwayatSkors as $riwayat)
            <article class="employee-history-card">
                <div class="employee-history-card-header">
                    <strong>Periode {{ $riwayatSkors->count() - $loop->index }}</strong>
                    <small>Dicatat {{ $riwayat->created_at->format('d M Y, H:i') }}</small>
                </div>
                <div class="employee-detail-suspension-dates">
                    <div><small>Mulai Skors</small><strong>{{ $riwayat->tanggal_mulai->format('d M Y') }}</strong></div>
                    <div><small>Akhir Skors</small><strong>{{ $riwayat->tanggal_akhir->format('d M Y') }}</strong></div>
                </div>
                <small class="employee-history-label">Alasan</small>
                <div class="employee-history-copy employee-history-preline">{{ $riwayat->alasan }}</div>
            </article>
        @empty
            @include('admin.karyawan.partials.empty-state', ['message' => 'Belum ada riwayat skors.'])
        @endforelse
    </section>
@endsection
