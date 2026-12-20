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
    <section class="employee-attendance" id="presensi" data-timezone="{{ $jamKerja?->zona_waktu ?: config('app.timezone') }}" data-server-now="{{ now()->timestamp }}" data-office-lat="{{ $lokasiKantor?->latitude }}" data-office-lng="{{ $lokasiKantor?->longitude }}" data-office-radius="{{ $lokasiKantor?->radius_meter ?? 100 }}" data-office-name="{{ $lokasiKantor?->nama_lokasi ?? 'Lokasi kantor belum diatur' }}" data-clock-in-url="{{ route('karyawan.presensi.masuk') }}" data-clock-out-url="{{ route('karyawan.presensi.pulang') }}" data-csrf-token="{{ csrf_token() }}" data-clock-in-title="Presensi masuk berhasil" data-clock-out-title="Presensi pulang berhasil">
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
                @if ($presensiPulangTersediaHariIni)
                    <button type="button" class="primary-action" id="clockOutButton" onclick="kirimPresensi('pulang')"><span>◎</span> Presensi Pulang</button>
                    <div class="attendance-message">Batas presensi pulang sampai pukul {{ $batasPresensiPulangHariIni?->format('H:i') }}.</div>
                @elseif ($belumPresensiPulang)
                    <div class="attendance-message error">Batas presensi pulang telah lewat. Presensimu menunggu verifikasi admin.</div>
                @else
                    <div class="attendance-message">Presensi pulang tersedia mulai pukul {{ $jamKerja?->jam_pulang ? substr($jamKerja->jam_pulang, 0, 5) : '--:--' }}.</div>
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
<link rel="stylesheet" href="{{ asset('css/karyawan-dashboard.css') }}">

<script src="{{ asset('js/karyawan-dashboard.js') }}" defer></script>
@endsection
