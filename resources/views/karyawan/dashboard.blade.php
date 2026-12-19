
@extends('layouts.dashboard')

@section('title', 'Dashboard Karyawan - SIMPEKA')

@section('content')
    <section class="welcome">
        <h1>Dashboard Karyawan</h1>
        <p>Selamat datang, {{ $pengguna->nama }}!</p>
        <p class="muted">
            Pantau presensi, jam kerja, dan pengajuan cuti kamu di sini.
        </p>
    </section>

    {{-- Informasi presensi hari ini --}}
    <section class="panel">
        <h2>Presensi Hari Ini</h2>

        <div class="stats-grid">
            <div class="stat-card">
                <p>Tanggal</p>
                <h2 style="font-size: 20px;">
                    {{ now()->format('d/m/Y') }}
                </h2>
            </div>

            <div class="stat-card">
                <p>Jam Masuk</p>
                <h2 style="font-size: 20px;">
                    {{ $presensiHariIni?->waktu_masuk?->format('H:i') ?? '--:--' }}
                </h2>
            </div>

            <div class="stat-card">
                <p>Jam Pulang</p>
                <h2 style="font-size: 20px;">
                    {{ $presensiHariIni?->waktu_pulang?->format('H:i') ?? '--:--' }}
                </h2>
            </div>

            <div class="stat-card">
                <p>Status</p>
                <h2 style="font-size: 18px;">
                    {{ $presensiHariIni?->status_kehadiran ?? 'Belum Presensi' }}
                </h2>
            </div>
        </div>

        <button type="button"
                class="logout-button"
                style="background: #2563eb;"
                disabled>
            Presensi Belum Tersedia
        </button>

        <p class="muted" style="font-size: 12px; margin-top: 12px;">
            Fitur presensi GPS akan diaktifkan setelah proses presensi dibuat.
        </p>
    </section>

    {{-- Ringkasan cuti --}}
    <section class="stats-grid">
        <div class="stat-card">
            <p>Pengajuan Cuti Menunggu</p>
            <h2>{{ $jumlahCutiMenunggu }}</h2>
        </div>

        <div class="stat-card">
            <p>Total Riwayat Presensi</p>
            <h2>{{ $riwayatPresensi->count() }}</h2>
        </div>
    </section>

    {{-- Riwayat presensi --}}
    <section class="panel">
        <h2>Riwayat Presensi Terbaru</h2>

        @forelse ($riwayatPresensi as $presensi)
            <div class="list-item">
                <strong>
                    {{ $presensi->tanggal->format('d/m/Y') }}
                </strong>

                <p>
                    Masuk:
                    {{ $presensi->waktu_masuk?->format('H:i') ?? '--:--' }}
                </p>

                <p>
                    Pulang:
                    {{ $presensi->waktu_pulang?->format('H:i') ?? '--:--' }}
                </p>

                <span>{{ $presensi->status_kehadiran }}</span>
            </div>
        @empty
            <p class="muted">
                Belum ada riwayat presensi.
            </p>
        @endforelse
    </section>

    {{-- Riwayat pengajuan cuti --}}
    <section class="panel">
        <h2>Pengajuan Cuti Saya</h2>

        @forelse ($cutiTerbaru as $cuti)
            <div class="list-item">
                <strong>
                    {{ $cuti->tanggal_mulai->format('d/m/Y') }}
                    –
                    {{ $cuti->tanggal_selesai->format('d/m/Y') }}
                </strong>

                <p>{{ $cuti->alasan }}</p>

                <span>{{ $cuti->status }}</span>
            </div>
        @empty
            <p class="muted">
                Belum ada pengajuan cuti.
            </p>
        @endforelse
    </section>
@endsection
