@extends('layouts.dashboard')

@section('title', (request()->routeIs('karyawan.presensi') ? 'Presensi' : (request()->routeIs('karyawan.riwayat') ? 'Riwayat Presensi' : (request()->routeIs('karyawan.cuti.index') ? 'Cuti dan Izin' : 'Beranda'))) . ' - SIMPEKA')

@section('content')
@php
    $presensiTidakHadir = $presensiHariIni?->status_kehadiran === 'Tidak Hadir';
    $sudahMasuk = (bool) $presensiHariIni && !$presensiTidakHadir;
    $sudahPulang = $sudahMasuk && $presensiHariIni?->waktu_pulang !== null;
    $lupaPresensiPulang = $presensiHariIni?->status_kehadiran === 'Lupa Presensi Pulang';
    $belumPresensiPulang = $sudahMasuk && !$sudahPulang && !$lupaPresensiPulang && ($sudahLewatJamPulangHariIni ?? false);
@endphp

<nav class="employee-mobile-nav" aria-label="Navigasi karyawan">
    <a href="{{ route('karyawan.dashboard') }}" class="{{ request()->routeIs('karyawan.dashboard') ? 'active' : '' }}"><span>⌂</span>Beranda</a>
    <a href="{{ route('karyawan.presensi') }}" class="{{ request()->routeIs('karyawan.presensi') ? 'active' : '' }}"><span>◎</span>Presensi</a>
    <a href="{{ route('karyawan.riwayat') }}" class="{{ request()->routeIs('karyawan.riwayat') ? 'active' : '' }}"><span>▣</span>Riwayat</a>
    <a href="{{ route('karyawan.cuti.index') }}" class="{{ request()->routeIs('karyawan.cuti.index') ? 'active' : '' }}"><span>▤</span>Cuti</a>
</nav>

<div class="employee-page" id="top">
    @php
        $halamanKaryawan = request()->routeIs('karyawan.presensi') ? 'presensi' : (request()->routeIs('karyawan.riwayat') ? 'riwayat' : (request()->routeIs('karyawan.cuti.index') ? 'cuti' : 'beranda'));
    @endphp
    @if ($halamanKaryawan !== 'beranda')
    <div class="employee-page-heading"><h1>{{ ['presensi' => 'Presensi', 'riwayat' => 'Riwayat Presensi', 'cuti' => 'Pengajuan Cuti'][$halamanKaryawan] }}</h1></div>
    @endif
    @if ($halamanKaryawan === 'beranda')
    <section class="employee-greeting">
        <p class="eyebrow">SELAMAT DATANG</p>
        <h1>Selamat pagi, {{ $pengguna->nama }}</h1>
        <p>{{ now()->translatedFormat('l, d F Y') }} · Semoga aktivitasmu lancar hari ini.</p>
    </section>
    <section class="dashboard-attendance-card">
        <div class="dashboard-card-heading">
            <div><p class="eyebrow">STATUS PRESENSI HARI INI</p><h2>{{ $presensiTidakHadir ? 'Status Tidak Hadir' : ($lupaPresensiPulang ? 'Lupa presensi pulang' : ($belumPresensiPulang ? 'Belum presensi pulang' : ($sudahPulang ? 'Presensi selesai' : ($sudahMasuk ? 'Kamu sudah hadir' : 'Belum melakukan presensi')))) }}</h2></div>
            <span class="status-pill {{ $presensiTidakHadir || $lupaPresensiPulang || $belumPresensiPulang ? 'late' : ($sudahPulang ? 'status-done' : ($sudahMasuk ? 'status-progress' : 'status-waiting')) }}">{{ $presensiTidakHadir ? 'Tidak Hadir' : ($lupaPresensiPulang ? 'Lupa Presensi Pulang' : ($belumPresensiPulang ? 'Belum Presensi Pulang' : ($sudahPulang ? 'Selesai' : ($sudahMasuk ? 'Hadir' : 'Belum hadir')))) }}</span>
        </div>
        <div class="dashboard-time-grid">
            <div><span>Jam masuk</span><strong>{{ $presensiHariIni?->waktu_masuk?->format('H:i') ?? '--:--' }}</strong></div>
            <div><span>Jam pulang</span><strong>{{ $presensiHariIni?->waktu_pulang?->format('H:i') ?? '--:--' }}</strong></div>
        </div>
        <a class="dashboard-primary-link" href="{{ route('karyawan.presensi') }}">Buka Presensi <span>›</span></a>
    </section>

    @endif

    @if ($halamanKaryawan === 'presensi')
    <section class="employee-attendance" id="presensi" data-timezone="{{ $jamKerja?->zona_waktu ?: config('app.timezone') }}" data-server-now="{{ now()->timestamp }}" data-office-lat="{{ $lokasiKantor?->latitude }}" data-office-lng="{{ $lokasiKantor?->longitude }}" data-office-radius="{{ $lokasiKantor?->radius_meter ?? 100 }}" data-office-name="{{ $lokasiKantor?->nama_lokasi ?? 'Lokasi kantor belum diatur' }}">
        <div class="attendance-heading">
            <div><p class="eyebrow">PRESENSI HARI INI</p><h2>Catat kehadiranmu</h2></div>
            <span class="status-pill {{ !$hariKerjaHariIni ? 'status-waiting' : ($presensiTidakHadir ? 'late' : ($sudahPulang ? 'status-done' : ($sudahMasuk ? 'status-progress' : 'status-waiting'))) }}">
                {{ !$hariKerjaHariIni ? 'Hari Libur' : ($presensiTidakHadir ? 'Tidak Hadir' : ($lupaPresensiPulang ? 'Lupa Presensi Pulang' : ($belumPresensiPulang ? 'Belum Presensi Pulang' : ($sudahPulang ? 'Selesai' : ($sudahMasuk ? 'Sudah Masuk' : 'Belum Presensi'))))) }}
            </span>
        </div>

        <div class="live-clock-card"><span>WAKTU</span><strong id="liveClock">--:--:--</strong><small id="liveDate">{{ now()->translatedFormat('l, d F Y') }}</small></div>
        <div class="location-status-card" id="locationStatusCard"><div class="location-status-icon">⌖</div><div class="location-status-copy"><strong id="locationStatusTitle">Lokasi belum diperiksa</strong><span id="locationStatusText">Lokasi GPS akan diperiksa saat kamu menekan tombol presensi.</span></div><span class="location-status-dot"></span>@if ($hariKerjaHariIni)<button type="button" class="location-check-button" onclick="periksaLokasi()">Periksa lokasi</button>@endif</div>
        <div class="location-detail-card"><div><span>Lokasi kantor</span><strong>{{ $lokasiKantor?->nama_lokasi ?? 'Belum diatur' }}</strong></div><div><span>Radius presensi</span><strong>{{ $lokasiKantor?->radius_meter ?? 100 }} meter</strong></div><div><span>Koordinat perangkat</span><strong id="deviceCoordinates">Belum tersedia</strong></div><div><span>Jarak dari kantor</span><strong id="officeDistance">Belum dihitung</strong></div></div>
        <div class="shift-info-card"><div><span>Shift reguler</span><strong>{{ $jamKerja?->nama_pengaturan ?? "Belum diatur" }}</strong></div><div><span>Jam kerja</span><strong>{{ $jamKerja?->jam_masuk ? substr($jamKerja->jam_masuk, 0, 5) : "--:--" }} – {{ $jamKerja?->jam_pulang ? substr($jamKerja->jam_pulang, 0, 5) : "--:--" }}</strong></div></div>
        <div class="time-cards">
            <div class="time-card"><span class="time-icon">↘</span><span class="time-label">Jam masuk</span><strong>{{ $presensiHariIni?->waktu_masuk?->format('H:i') ?? '--:--' }}</strong><small>{{ $presensiHariIni?->menit_terlambat ? $presensiHariIni->menit_terlambat.' menit terlambat' : ($sudahMasuk ? 'Tercatat' : 'Belum tercatat') }}</small></div>
            <div class="time-card"><span class="time-icon time-icon-out">↗</span><span class="time-label">Jam pulang</span><strong>{{ $presensiHariIni?->waktu_pulang?->format('H:i') ?? '--:--' }}</strong><small>{{ $sudahPulang ? 'Tercatat' : ($lupaPresensiPulang ? 'Diverifikasi admin' : ($belumPresensiPulang ? 'Menunggu verifikasi admin' : 'Belum tercatat')) }}</small>@if($lupaPresensiPulang)<small>Oleh {{ $presensiHariIni->verifikator?->nama ?? 'admin' }} · {{ $presensiHariIni->diverifikasi_pada?->format('H:i') ?? '—' }}</small>@endif</div>
        </div>

        <div class="attendance-action">
            @if (!$hariKerjaHariIni)
                <div class="attendance-message">Hari ini bukan jadwal kerja kantor. Kamu tidak perlu melakukan presensi.</div>
            @elseif ($presensiTidakHadir)
                <div class="attendance-message error">Status kehadiran hari ini sudah ditetapkan Tidak Hadir oleh admin. Jika ada kekeliruan, hubungi admin.</div>
            @elseif (!$sudahMasuk)
                <button type="button" class="primary-action" id="clockInButton" onclick="kirimPresensi('masuk')"><span>◎</span> Presensi Masuk</button>
            @elseif (!$sudahPulang && !$lupaPresensiPulang)
                <button type="button" class="primary-action" id="clockOutButton" onclick="kirimPresensi('pulang')"><span>◎</span> Presensi Pulang</button>
                @if ($belumPresensiPulang)
                    <div class="attendance-message error">Kamu belum melakukan presensi pulang. Status ini akan menunggu verifikasi admin.</div>
                @endif
            @elseif ($lupaPresensiPulang)
                <div class="attendance-message error">Admin telah memverifikasi bahwa kamu lupa melakukan presensi pulang. Waktu pulang tidak tercatat.</div>
            @else
                <div class="complete-message">Presensi hari ini sudah lengkap. Terima kasih!</div>
            @endif
            <p class="location-note">Lokasi GPS hanya diakses saat kamu menekan tombol presensi.</p>
            <div id="attendanceMessage" class="attendance-message" role="status" aria-live="polite"></div>
        </div>
    </section>

    @endif

    @if ($halamanKaryawan === 'beranda')
    <section class="employee-summary">
        <article class="summary-card"><span class="summary-symbol">▦</span><div><p>Total presensi</p><strong>{{ $totalPresensi }}</strong><small>Catatan kehadiran</small></div></article>
        <article class="summary-card"><span class="summary-symbol summary-orange">◷</span><div><p>Cuti menunggu</p><strong>{{ $jumlahCutiMenunggu }}</strong><small>Pengajuan diproses</small></div></article>
    </section>

    @endif

    @if ($halamanKaryawan === 'riwayat')
    <section class="employee-panel" id="riwayat">
        <div class="section-heading"><div><p class="eyebrow">AKTIVITAS</p><h2>Riwayat presensi</h2></div></div>
        @forelse ($riwayatPresensi as $presensi)
            <div class="history-row">
                <div class="history-date-icon">▣</div>
                <div class="history-main"><strong>{{ $presensi->tanggal->translatedFormat('d M Y') }}</strong><span>Masuk {{ $presensi->waktu_masuk?->format('H:i') ?? '--:--' }} · Pulang {{ $presensi->waktu_pulang?->format('H:i') ?? '--:--' }}</span>
                    @if ($presensi->status_kehadiran === 'Lupa Presensi Pulang')<span class="admin-note">Diverifikasi oleh {{ $presensi->verifikator?->nama ?? 'admin' }}{{ $presensi->diverifikasi_pada ? ' · '.$presensi->diverifikasi_pada->format('H:i') : '' }}</span>@endif
                </div>
                <span class="history-status {{ $presensi->status_kehadiran === 'Tidak Hadir' || $presensi->menit_terlambat > 0 ? 'late' : 'on-time' }}">{{ !in_array($presensi->status_kehadiran, ['Tidak Hadir', 'Lupa Presensi Pulang'], true) && !$presensi->waktu_pulang && $presensi->tanggal->isToday() && ($sudahLewatJamPulangHariIni ?? false) ? 'Belum Presensi Pulang' : $presensi->status_kehadiran }}</span>
            </div>
        @empty
            <div class="empty-state">Belum ada riwayat presensi.</div>
        @endforelse
    </section>

    @endif

    @if ($halamanKaryawan === 'cuti')
    @if (session('success'))
        <div class="employee-feedback success-feedback" role="status">{{ session('success') }}</div>
    @endif

    @forelse ($cutiSedangBerlangsung as $cutiAktif)
        @php
            $sisaHariCuti = now()->startOfDay()->diffInDays($cutiAktif->tanggal_selesai->copy()->startOfDay());
        @endphp
        <section class="active-leave-card" aria-live="polite">
            <div class="active-leave-icon">✓</div>
            <div class="active-leave-content">
                <p class="eyebrow">CUTI SEDANG BERLANGSUNG</p>
                <h2>{{ $cutiAktif->jenis_cuti ?? 'Cuti' }}</h2>
                <strong>{{ $sisaHariCuti > 0 ? 'Sisa masa cuti '.$sisaHariCuti.' hari lagi' : 'Hari terakhir cuti' }}</strong>
                <span>{{ $cutiAktif->tanggal_mulai->translatedFormat('d M Y') }} – {{ $cutiAktif->tanggal_selesai->translatedFormat('d M Y') }}</span>
            </div>
        </section>
    @empty
    @endforelse

    <section class="employee-panel" id="ajukan-cuti">
        <div class="section-heading"><div><p class="eyebrow">FORMULIR</p><h2>Ajukan cuti / izin</h2></div></div>
        <form method="POST" action="{{ route('karyawan.cuti.store') }}" class="leave-form">
            @csrf
            <label>Jenis cuti
                <select name="jenis_cuti" required>
                    <option value="Cuti tahunan" @selected(old('jenis_cuti', 'Cuti tahunan') === 'Cuti tahunan')>Cuti tahunan</option>
                    <option value="Izin" @selected(old('jenis_cuti') === 'Izin')>Izin</option>
                    <option value="Sakit" @selected(old('jenis_cuti') === 'Sakit')>Sakit</option>
                    <option value="Keperluan mendesak" @selected(old('jenis_cuti') === 'Keperluan mendesak')>Keperluan mendesak</option>
                </select>
                @error('jenis_cuti')<small class="field-error">{{ $message }}</small>@enderror
            </label>
            <div class="leave-date-fields">
                <label>Tanggal mulai
                    <input type="date" name="tanggal_mulai" min="{{ now()->toDateString() }}" value="{{ old('tanggal_mulai') }}" required>
                    @error('tanggal_mulai')<small class="field-error">{{ $message }}</small>@enderror
                </label>
                <label>Tanggal selesai
                    <input type="date" name="tanggal_selesai" min="{{ now()->toDateString() }}" value="{{ old('tanggal_selesai') }}" required>
                    @error('tanggal_selesai')<small class="field-error">{{ $message }}</small>@enderror
                </label>
            </div>
            <label>Alasan pengajuan
                <textarea name="alasan" rows="3" maxlength="2000" placeholder="Jelaskan alasan cuti atau izin..." required>{{ old('alasan') }}</textarea>
                @error('alasan')<small class="field-error">{{ $message }}</small>@enderror
            </label>
            <button type="button" class="leave-submit" onclick="bukaKonfirmasiCuti()">Kirim pengajuan</button>
        </form>
    </section>

    <section class="employee-panel" id="cuti">
        <div class="section-heading"><div><p class="eyebrow">PENGAJUAN</p><h2>Riwayat cuti</h2></div></div>
        @forelse ($cutiTerbaru as $cuti)
            <div class="history-row">
                <div class="history-date-icon leave-icon">▤</div>
                <div class="history-main">
                    <strong>{{ $cuti->jenis_cuti ?? 'Cuti tahunan' }} · {{ $cuti->tanggal_mulai->format('d M Y') }} – {{ $cuti->tanggal_selesai->format('d M Y') }}</strong>
                    <span>{{ $cuti->alasan }}</span>
                    @if ($cuti->catatan_admin)
                        <span class="admin-note"><strong>Catatan admin:</strong> {{ $cuti->catatan_admin }}</span>
                    @endif
                </div>
                <span class="history-status {{ $cuti->status === 'Disetujui' ? 'on-time' : ($cuti->status === 'Ditolak' ? 'late' : 'pending') }}">{{ $cuti->status }}</span>
            </div>
        @empty
            <div class="empty-state">Belum ada pengajuan cuti.</div>
        @endforelse
    </section>
    @endif
</div>

<div class="simpeka-modal" id="attendanceModal" aria-hidden="true"><div class="simpeka-modal-backdrop" onclick="tutupModal('attendanceModal')"></div><section class="simpeka-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="attendanceModalTitle" tabindex="-1"><div class="modal-success-mark">✓</div><h2 id="attendanceModalTitle">Presensi berhasil</h2><p id="attendanceModalMessage"></p><div class="modal-time" id="attendanceModalTime"></div><div class="modal-status" id="attendanceModalStatus"></div><button type="button" class="modal-primary" onclick="window.location.reload()">Selesai</button></section></div>
<div class="simpeka-modal" id="leaveConfirmModal" aria-hidden="true"><div class="simpeka-modal-backdrop" onclick="tutupModal('leaveConfirmModal')"></div><section class="simpeka-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="leaveConfirmTitle" aria-describedby="leaveConfirmDescription" tabindex="-1"><div class="modal-confirm-mark">?</div><h2 id="leaveConfirmTitle">Konfirmasi permohonan</h2><p id="leaveConfirmDescription">Apakah kamu yakin ingin mengirim permohonan cuti ini?</p><div class="leave-confirm-summary" id="leaveConfirmSummary"></div><div class="modal-actions"><button type="button" class="modal-secondary" onclick="tutupModal('leaveConfirmModal')">Batal</button><button type="button" class="modal-primary" onclick="document.querySelector('.leave-form').submit()">Konfirmasi</button></div></section></div>
<style>
.employee-page{width:100%;max-width:860px;margin:0 auto;color:#172554}
.employee-greeting{display:block;margin:0 0 14px;padding:5px 2px 10px;border:0;background:transparent;color:#172554}
.employee-greeting h1{margin:4px 0 6px;font-size:21px;font-weight:750;letter-spacing:-.5px}
.employee-greeting p{margin:0;color:#8793a5;font-size:11px;line-height:1.6}
.eyebrow{margin:0 0 6px!important;color:#8796ad!important;font-size:9px!important;font-weight:800;letter-spacing:1px}
.employee-page-heading{margin:0 0 16px}
.employee-page-heading h1{margin:0;color:#172554;font-size:20px;font-weight:750;letter-spacing:-.35px}
.dashboard-attendance-card{margin-bottom:14px;padding:17px;border:1px solid #e8edf5;border-radius:14px;background:#fff;box-shadow:0 3px 12px rgba(30,55,90,.035)}
.dashboard-card-heading{display:flex;align-items:flex-start;justify-content:space-between;gap:10px}
.dashboard-card-heading h2{margin:0;color:#172554;font-size:14px;font-weight:700}
.dashboard-time-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin:15px 0}
.dashboard-time-grid>div{display:flex;flex-direction:column;gap:5px;padding:11px 12px;border-radius:10px;background:#f6f8fc}
.dashboard-time-grid span{color:#8995a7;font-size:10px}
.dashboard-time-grid strong{color:#172554;font-size:18px;font-weight:750}
.dashboard-primary-link{display:flex;align-items:center;justify-content:center;gap:8px;width:100%;padding:11px 14px;border-radius:9px;background:#2864e8;color:#fff;font-size:12px;font-weight:700}
.dashboard-primary-link span{font-size:18px;line-height:10px}
.employee-attendance,.employee-panel{margin-bottom:14px;padding:18px;border:1px solid #e8edf5;border-radius:14px;background:#fff;box-shadow:0 3px 12px rgba(30,55,90,.035)}
.attendance-heading,.section-heading{display:flex;justify-content:space-between;align-items:center;gap:12px}
.attendance-heading h2,.section-heading h2{margin:0;font-size:15px;font-weight:750;letter-spacing:-.25px}
.status-pill,.history-status{display:inline-flex;align-items:center;padding:6px 10px;border-radius:20px;font-size:11px;font-weight:700;white-space:nowrap}
.status-waiting,.pending{background:#fff7e8;color:#a16207}.status-progress{background:#eaf2ff;color:#2458ad}.status-done,.on-time{background:#e9f8ef;color:#16834a}.late{background:#fff0f0;color:#c13b3b}
.time-cards{display:grid;grid-template-columns:1fr 1fr;gap:13px;margin:20px 0}
.time-card{display:flex;flex-direction:column;gap:7px;padding:13px;border:1px solid #edf1f7;border-radius:11px;background:#f8faff}
.time-icon{display:grid;place-items:center;width:30px;height:30px;border-radius:9px;background:#e7f0ff;color:#2563eb;font-size:18px}.time-icon-out{background:#e9f8ef;color:#16834a}
.time-label{margin-top:5px;color:#72819a;font-size:12px}.time-card strong{color:#172554;font-size:24px;letter-spacing:-.6px}.time-card small{color:#8290a5;font-size:11px}
.attendance-action{text-align:center}.primary-action{width:100%;display:flex;justify-content:center;align-items:center;gap:10px;padding:14px 18px;border:0;border-radius:11px;background:#2563eb;color:#fff;font-size:14px;font-weight:700;cursor:pointer}.primary-action:disabled{opacity:.65;cursor:wait}.primary-action span{font-size:18px}
.location-note{margin:10px 0 0;color:#8a98ad;font-size:11px}.attendance-message{margin-top:10px;font-size:12px;line-height:1.5}.attendance-message.error{color:#c13b3b}.attendance-message.success{color:#16834a}.complete-message{padding:13px;border-radius:10px;background:#e9f8ef;color:#16834a;font-size:13px;font-weight:700}
.employee-summary{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:14px}.summary-card{display:flex;align-items:center;gap:11px;padding:14px;border:1px solid #e8edf5;border-radius:12px;background:#fff}
.summary-symbol{display:grid;place-items:center;flex:0 0 40px;height:40px;border-radius:12px;background:#eaf2ff;color:#2563eb;font-size:20px}.summary-orange{background:#fff3e6;color:#d97706}
.summary-card p{margin:0 0 4px;color:#7b899e;font-size:11px}.summary-card strong{display:block;color:#172554;font-size:23px}.summary-card small{color:#9aa6b7;font-size:10px}
.employee-panel{padding:17px}.section-heading{margin-bottom:8px}.history-row{display:flex;align-items:center;gap:10px;padding:12px 0;border-bottom:1px solid #edf1f6}.history-row:last-child{border-bottom:0}
.history-date-icon{display:grid;place-items:center;flex:0 0 36px;height:36px;border-radius:10px;background:#edf3ff;color:#2860ba;font-size:16px}.leave-icon{background:#fff3e6;color:#c47a20}
.history-main{display:flex;flex:1;min-width:0;flex-direction:column;gap:5px}.history-main strong{color:#263957;font-size:12px}.history-main span{overflow:hidden;color:#8996a9;font-size:10px;text-overflow:ellipsis;white-space:nowrap}.history-main .admin-note{overflow:visible;white-space:normal;color:#52627b;line-height:1.5}.history-main .admin-note strong{color:#315b9d;font-size:10px}.empty-state{padding:22px 0;color:#8b98aa;text-align:center;font-size:12px}
.leave-form{display:grid;gap:13px;margin-top:16px}.leave-form label{display:grid;gap:7px;color:#52627b;font-size:12px;font-weight:650}.leave-date-fields{display:grid;grid-template-columns:1fr 1fr;gap:12px}.leave-form input,.leave-form textarea{width:100%;box-sizing:border-box;padding:12px;border:1px solid #e1e7f0;border-radius:9px;background:#fff;color:#172554;font:inherit;font-size:12px;font-weight:400}.leave-form textarea{resize:vertical;min-height:82px}.leave-submit{justify-self:start;padding:11px 17px;border:0;border-radius:9px;background:#2563eb;color:#fff;font-size:12px;font-weight:700;cursor:pointer}.field-error{color:#c13b3b;font-size:11px;font-weight:500}.employee-feedback{margin:0 0 13px;padding:12px 15px;border-radius:10px;font-size:12px}.success-feedback{background:#e9f8ef;color:#16834a}.active-leave-card{display:flex;align-items:center;gap:13px;margin:0 0 14px;padding:16px;border:1px solid #b8e7ca;border-radius:14px;background:#f5fcf7}.active-leave-icon{display:grid;place-items:center;flex:0 0 38px;height:38px;border-radius:11px;background:#e2f7e9;color:#16834a;font-size:20px;font-weight:800}.active-leave-content{display:flex;min-width:0;flex-direction:column;gap:5px}.active-leave-content .eyebrow{margin:0!important;color:#16834a!important}.active-leave-content h2{margin:0;color:#172554;font-size:14px}.active-leave-content strong{color:#16834a;font-size:13px}.active-leave-content span{color:#7b899e;font-size:11px}.employee-mobile-nav{display:flex;align-items:center;gap:8px;width:100%;max-width:860px;box-sizing:border-box;margin:0 auto 20px;padding:7px;border:1px solid #e4eaf3;border-radius:13px;background:#fff;box-shadow:0 5px 18px rgba(23,37,84,.035)}
.employee-mobile-nav a{display:flex;align-items:center;justify-content:center;gap:8px;min-width:112px;padding:10px 16px;border-radius:9px;color:#71819a;font-size:12px;font-weight:650;transition:background .15s,color .15s}
.employee-mobile-nav a span{font-size:17px;line-height:1;color:#52709e}
.employee-mobile-nav a.active{background:#eaf2ff;color:#2563eb}
.employee-mobile-nav a.active span{color:#2563eb}
.shift-info-card{display:flex;justify-content:space-between;gap:12px;margin-bottom:12px;padding:12px 14px;border:1px solid #e8edf5;border-radius:11px;background:#fff}.shift-info-card>div{display:flex;flex-direction:column;gap:5px}.shift-info-card span{color:#8996a9;font-size:10px}.shift-info-card strong{color:#263957;font-size:11px}.live-clock-card{display:flex;align-items:center;flex-direction:column;gap:5px;margin:16px 0 12px;padding:18px 12px;border:1px solid #e8edf5;border-radius:13px;background:#fff;text-align:center}.live-clock-card>span{color:#8290a5;font-size:9px;font-weight:800;letter-spacing:1px}.live-clock-card strong{color:#172554;font-size:34px;font-weight:800;letter-spacing:1px;font-variant-numeric:tabular-nums}.live-clock-card small{color:#8a98ad;font-size:10px}
.location-status-card{display:flex;align-items:center;gap:11px;margin-bottom:10px;padding:13px;border:1px solid #e8edf5;border-radius:12px;background:#fff}.location-status-icon{display:grid;place-items:center;flex:0 0 36px;height:36px;border-radius:50%;background:#eaf2ff;color:#2563eb;font-size:21px}.location-status-copy{display:flex;flex:1;min-width:0;flex-direction:column;gap:4px}.location-status-copy strong{color:#263957;font-size:12px}.location-status-copy span{color:#8794a7;font-size:10px;line-height:1.45}.location-check-button{flex:0 0 auto;padding:7px 9px;border:1px solid #dbe7fb;border-radius:8px;background:#f4f8ff;color:#2563eb;font-size:10px;font-weight:700;cursor:pointer}.location-status-dot{width:8px;height:8px;border-radius:50%;background:#f59e0b}.location-status-card.is-success{border-color:#b8e7ca;background:#f5fcf7}.location-status-card.is-success .location-status-icon{background:#e2f7e9;color:#16834a}.location-status-card.is-success .location-status-dot{background:#16a34a}.location-status-card.is-error{border-color:#fecaca;background:#fff8f8}.location-status-card.is-error .location-status-icon{background:#fee2e2;color:#c13b3b}.location-status-card.is-error .location-status-dot{background:#dc2626}
.location-detail-card{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:16px;padding:13px;border:1px solid #e8edf5;border-radius:12px;background:#fff}.location-detail-card>div{display:flex;min-width:0;flex-direction:column;gap:5px}.location-detail-card span{color:#8996a9;font-size:10px}.location-detail-card strong{overflow-wrap:anywhere;color:#263957;font-size:11px;font-weight:700}
.simpeka-modal{position:fixed;z-index:100;inset:0;display:none;align-items:center;justify-content:center;padding:20px}.simpeka-modal.is-open{display:flex}.simpeka-modal-backdrop{position:absolute;inset:0;background:rgba(15,23,42,.52);backdrop-filter:blur(2px)}.simpeka-modal-dialog{position:relative;width:min(100%,360px);max-height:calc(100dvh - 40px);overflow:auto;padding:25px 22px 22px;border-radius:18px;background:#fff;text-align:center;box-shadow:0 20px 60px rgba(15,23,42,.2)}.simpeka-modal-dialog h2{margin:13px 0 7px;color:#172554;font-size:18px}.simpeka-modal-dialog p{margin:0;color:#7b899e;font-size:12px;line-height:1.55}.modal-success-mark,.modal-confirm-mark{display:grid;place-items:center;width:52px;height:52px;margin:0 auto;border-radius:50%;background:#e5f8ec;color:#16834a;font-size:27px;font-weight:800}.modal-confirm-mark{background:#eaf2ff;color:#2563eb}.modal-time{margin:17px 0 5px;color:#172554;font-size:26px;font-weight:800}.modal-status{margin-bottom:18px;color:#16834a;font-size:12px;font-weight:700}.modal-primary,.modal-secondary{min-height:42px;padding:11px 18px;border:0;border-radius:9px;font-size:12px;font-weight:700;cursor:pointer}.modal-primary{background:#2563eb;color:#fff}.modal-secondary{background:#f1f5f9;color:#52627b}.simpeka-modal-dialog>.modal-primary{width:100%}.modal-actions{display:grid;grid-template-columns:1fr 1fr;gap:9px;margin-top:20px}.leave-confirm-summary{display:grid;gap:10px;margin-top:16px;padding:13px;border-radius:11px;background:#f6f8fc;text-align:left}.leave-confirm-summary div{display:flex;justify-content:space-between;gap:12px;color:#8290a5;font-size:11px}.leave-confirm-summary strong{color:#263957;text-align:right;font-size:11px}
.leave-form select{width:100%;box-sizing:border-box;padding:12px;border:1px solid #e1e7f0;border-radius:9px;background:#fff;color:#172554;font:inherit;font-size:12px;font-weight:400}
@media(min-width:701px){.employee-main .container{max-width:920px}.employee-header{padding-left:max(30px,calc((100% - 920px)/2));padding-right:max(30px,calc((100% - 920px)/2))}.employee-page{max-width:860px}.employee-mobile-nav{max-width:860px}.employee-panel,.employee-attendance,.dashboard-attendance-card{padding:22px}}
@media(max-width:700px){
.employee-main{padding-bottom:80px}.employee-main .container{padding:12px 12px 26px}.employee-page{width:100%}
.employee-greeting{display:block;margin:0 0 8px;padding:4px 2px 12px;border-radius:0}.employee-greeting h1{font-size:20px}.greeting-date{margin-top:12px;font-size:11px}
.employee-attendance,.employee-panel{margin-bottom:13px;padding:17px 15px;border-radius:14px}.attendance-heading h2,.section-heading h2{font-size:16px}.status-pill{padding:5px 8px;font-size:10px}
.time-cards{gap:9px;margin:16px 0}.time-card{padding:13px 11px}.time-card strong{font-size:22px}.time-label{font-size:11px}
.employee-summary{gap:9px;margin-bottom:13px}.summary-card{gap:9px;padding:13px 10px;border-radius:12px}.summary-symbol{flex-basis:32px;height:32px;font-size:16px}.summary-card p{font-size:10px}.summary-card strong{font-size:20px}.summary-card small{font-size:9px}
.employee-panel{padding:17px 14px}.leave-date-fields{grid-template-columns:1fr}.leave-submit{width:100%}.live-clock-card{margin:13px 0 10px;padding:16px 10px}.shift-info-card{padding:11px 12px}.live-clock-card strong{font-size:31px}.location-detail-card{gap:11px;padding:12px}.simpeka-modal{padding:14px}.simpeka-modal-dialog{padding:23px 18px 18px}.history-row{gap:9px;padding:12px 0}.history-status{padding:5px 7px;font-size:9px}
.employee-mobile-nav{position:fixed;z-index:30;right:0;bottom:0;left:0;display:grid;grid-template-columns:repeat(4,1fr);gap:0;margin:0;padding:8px 6px calc(8px + env(safe-area-inset-bottom));border:0;border-top:1px solid #e5eaf2;border-radius:0;background:rgba(255,255,255,.97);box-shadow:0 -5px 18px rgba(23,37,84,.06)}
.employee-mobile-nav a{display:flex;align-items:center;flex-direction:column;gap:3px;min-width:0;padding:4px 2px;border-radius:8px;color:#8290a5;font-size:10px;font-weight:600}.employee-mobile-nav a span{font-size:19px;line-height:1.2;color:#315b9d}.employee-mobile-nav a.active{background:transparent;color:#2563eb}.employee-mobile-nav a.active span{color:#2563eb}
}
@media(max-width:360px){.attendance-heading{align-items:flex-start;flex-direction:column}.summary-card{align-items:flex-start;flex-direction:column}}
</style>

<script>
const attendanceSection = document.querySelector('.employee-attendance');
const attendanceTimezone = attendanceSection?.dataset.timezone || 'Asia/Jakarta';
const serverTimeOffset = attendanceSection ? (Number(attendanceSection.dataset.serverNow) * 1000) - Date.now() : 0;
function updateLiveClock() {
    if (!attendanceSection) return;
    const now = new Date(Date.now() + serverTimeOffset);
    document.getElementById('liveClock').textContent = new Intl.DateTimeFormat('id-ID', {timeZone: attendanceTimezone, hour:'2-digit', minute:'2-digit', second:'2-digit', hour12:false}).format(now);
    document.getElementById('liveDate').textContent = new Intl.DateTimeFormat('id-ID', {timeZone: attendanceTimezone, weekday:'long', day:'2-digit', month:'long', year:'numeric'}).format(now);
}
updateLiveClock();
if (attendanceSection) window.setInterval(updateLiveClock, 1000);

const modalReturnFocus = new Map();
const modalFocusableSelector = 'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';
function bukaModal(id) {
    const modal = document.getElementById(id);
    if (!modal) return;
    modalReturnFocus.set(id, document.activeElement);
    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
    const dialog = modal.querySelector('[role="dialog"]');
    const first = dialog?.querySelector(modalFocusableSelector) || dialog;
    first?.focus();
}
function tutupModal(id) {
    const modal = document.getElementById(id);
    if (!modal) return;
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
    if (!document.querySelector('.simpeka-modal.is-open')) document.body.style.overflow = '';
    const previous = modalReturnFocus.get(id);
    modalReturnFocus.delete(id);
    if (previous?.isConnected && !previous.disabled) previous.focus();
}
function jagaFokusModal(event) {
    if (event.key !== 'Tab') return;
    const modal = [...document.querySelectorAll('.simpeka-modal.is-open')].at(-1);
    if (!modal) return;
    const dialog = modal.querySelector('[role="dialog"]');
    const items = [...dialog.querySelectorAll(modalFocusableSelector)].filter(item => item.getClientRects().length > 0);
    if (!items.length) {
        event.preventDefault();
        dialog?.focus();
        return;
    }
    const first = items[0], last = items[items.length - 1];
    if (event.shiftKey && (document.activeElement === first || !dialog.contains(document.activeElement))) {
        event.preventDefault();
        last.focus();
    } else if (!event.shiftKey && (document.activeElement === last || !dialog.contains(document.activeElement))) {
        event.preventDefault();
        first.focus();
    }
}
function updateLocationDisplay(latitude, longitude) {
    document.getElementById('deviceCoordinates').textContent = latitude.toFixed(6) + ', ' + longitude.toFixed(6);
    const officeLat = Number(attendanceSection.dataset.officeLat), officeLng = Number(attendanceSection.dataset.officeLng);
    const card = document.getElementById('locationStatusCard');
    if (attendanceSection.dataset.officeLat === '' || attendanceSection.dataset.officeLng === '' || !Number.isFinite(officeLat) || !Number.isFinite(officeLng)) {
        document.getElementById('officeDistance').textContent = 'Belum tersedia';
        document.getElementById('locationStatusTitle').textContent = 'Lokasi kantor belum diatur';
        document.getElementById('locationStatusText').textContent = 'Admin perlu mengatur koordinat kantor terlebih dahulu.';
        card.classList.add('is-error'); return;
    }
    const rad = value => value * Math.PI / 180;
    const dLat = rad(officeLat - latitude), dLng = rad(officeLng - longitude);
    const a = Math.sin(dLat/2)**2 + Math.cos(rad(latitude))*Math.cos(rad(officeLat))*Math.sin(dLng/2)**2;
    const distance = 6371000 * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
    const radius = Number(attendanceSection.dataset.officeRadius || 100);
    document.getElementById('officeDistance').textContent = Math.round(distance) + ' meter';
    card.classList.remove('is-error', 'is-success');
    card.classList.add(distance <= radius ? 'is-success' : 'is-error');
    document.getElementById('locationStatusTitle').textContent = distance <= radius ? 'Lokasi dalam radius kantor' : 'Lokasi di luar radius kantor';
    document.getElementById('locationStatusText').textContent = 'Jarak ' + Math.round(distance) + ' meter dari ' + attendanceSection.dataset.officeName + '. Radius diizinkan ' + radius + ' meter.';
}
function showLocationError(message) {
    const messageBox = document.getElementById('attendanceMessage');
    if (messageBox) { messageBox.className = 'attendance-message error'; messageBox.textContent = message; }
    const card = document.getElementById('locationStatusCard');
    if (card) { card.classList.remove('is-success'); card.classList.add('is-error'); }
    const title = document.getElementById('locationStatusTitle'), detail = document.getElementById('locationStatusText');
    if (title) title.textContent = 'Lokasi tidak tersedia';
    if (detail) detail.textContent = message;
}
function periksaLokasi() {
    const title = document.getElementById('locationStatusTitle');
    const detail = document.getElementById('locationStatusText');
    if (!navigator.geolocation) { showLocationError('Browser tidak mendukung GPS.'); return; }
    title.textContent = 'Sedang memeriksa lokasi...';
    detail.textContent = 'Mohon tunggu, perangkat sedang menentukan posisi kamu.';
    navigator.geolocation.getCurrentPosition(posisi => {
        updateLocationDisplay(posisi.coords.latitude, posisi.coords.longitude);
    }, error => {
        const message = error.code === 1 ? 'Izin lokasi ditolak. Aktifkan izin lokasi pada browser.' : (error.code === 2 ? 'Lokasi tidak ditemukan. Pastikan GPS perangkat aktif.' : 'Permintaan lokasi terlalu lama. Coba lagi.');
        showLocationError(message);
    }, {enableHighAccuracy:true, timeout:15000, maximumAge:0});
}
async function kirimPresensi(aksi) {
    const tombol = document.getElementById(aksi === 'masuk' ? 'clockInButton' : 'clockOutButton');
    const pesan = document.getElementById('attendanceMessage');
    if (!tombol || !pesan) return;
    if (!navigator.geolocation) { showLocationError('Browser tidak mendukung GPS.'); return; }
    tombol.disabled = true; tombol.textContent = 'Mengambil lokasi GPS...'; pesan.textContent = '';
    navigator.geolocation.getCurrentPosition(async posisi => {
        const lat = posisi.coords.latitude, lng = posisi.coords.longitude;
        updateLocationDisplay(lat, lng);
        try {
            const response = await fetch(aksi === 'masuk' ? @json(route('karyawan.presensi.masuk')) : @json(route('karyawan.presensi.pulang')), {
                method: 'POST',
                headers: {'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':@json(csrf_token())},
                body: JSON.stringify({latitude:lat, longitude:lng})
            });
            const data = await response.json();
            if (!response.ok) throw new Error(data.message || Object.values(data.errors || {}).flat()[0] || 'Presensi gagal disimpan.');
            document.getElementById('attendanceModalTitle').textContent = aksi === 'masuk' ? 'Presensi masuk berhasil' : 'Presensi pulang berhasil';
            document.getElementById('attendanceModalMessage').textContent = data.message;
            document.getElementById('attendanceModalTime').textContent = (data.waktu || '--:--') + ' WIB';
            document.getElementById('attendanceModalStatus').textContent = data.status || 'Tercatat';
            bukaModal('attendanceModal');
        } catch (error) {
            pesan.className = 'attendance-message error'; pesan.textContent = error.message;
            document.getElementById('locationStatusTitle').textContent = 'Presensi belum berhasil';
            document.getElementById('locationStatusText').textContent = error.message;
            document.getElementById('locationStatusCard').classList.add('is-error');
            tombol.disabled = false; tombol.textContent = aksi === 'masuk' ? '◎ Presensi Masuk' : '◎ Presensi Pulang';
        }
    }, error => {
        const message = error.code === 1 ? 'Izin lokasi ditolak. Aktifkan izin lokasi pada browser untuk melanjutkan presensi.' : (error.code === 2 ? 'Lokasi tidak ditemukan. Pastikan GPS perangkat aktif.' : 'Permintaan lokasi terlalu lama. Coba lagi.');
        showLocationError(message);
        tombol.disabled = false; tombol.textContent = aksi === 'masuk' ? '◎ Presensi Masuk' : '◎ Presensi Pulang';
    }, {enableHighAccuracy:true, timeout:15000, maximumAge:0});
}
function escapeSummary(value) {
    return String(value || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}
function bukaKonfirmasiCuti() {
    const form = document.querySelector('.leave-form');
    if (!form.reportValidity()) return;
    const data = new FormData(form), mulai = data.get('tanggal_mulai'), selesai = data.get('tanggal_selesai');
    if (selesai < mulai) { alert('Tanggal selesai harus sama atau setelah tanggal mulai.'); return; }
    const durasi = Math.round((new Date(selesai+'T00:00:00') - new Date(mulai+'T00:00:00')) / 86400000) + 1;
    const format = value => new Intl.DateTimeFormat('id-ID', {day:'2-digit', month:'short', year:'numeric'}).format(new Date(value+'T00:00:00'));
    document.getElementById('leaveConfirmSummary').innerHTML =
        '<div><span>Jenis cuti</span><strong>'+escapeSummary(data.get('jenis_cuti'))+'</strong></div>' +
        '<div><span>Durasi</span><strong>'+durasi+' hari kalender</strong></div>' +
        '<div><span>Tanggal</span><strong>'+format(mulai)+' – '+format(selesai)+'</strong></div>' +
        '<div><span>Alasan</span><strong>'+escapeSummary(data.get('alasan'))+'</strong></div>';
    bukaModal('leaveConfirmModal');
}
document.addEventListener('keydown', event => {
    if (event.key === 'Escape') {
        const openModal = [...document.querySelectorAll('.simpeka-modal.is-open')].at(-1);
        if (openModal) tutupModal(openModal.id);
    }
    jagaFokusModal(event);
});
</script>
@endsection
