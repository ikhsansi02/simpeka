@extends('layouts.dashboard')

@section('title', 'Pengaturan Kantor - SIMPEKA')

@section('content')
    <link rel="stylesheet" href="{{ asset('css/admin-pengaturan.css') }}">
    <header class="page-intro">
        <h1>Pengaturan Kantor</h1>
        <p>Atur lokasi kantor, radius validasi GPS, dan jadwal kerja karyawan.</p>
    </header>

    @if (session('success'))
        <div class="panel settings-alert settings-alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="panel settings-alert settings-alert-error">
            <strong>Periksa kembali data berikut:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.pengaturan.update') }}">
        @csrf
        @method('PUT')

        <section class="panel">
            <h2>Lokasi Presensi</h2>
            <p class="muted">Koordinat kantor harus diisi sesuai lokasi sebenarnya. Karyawan hanya dapat presensi dalam radius yang ditentukan.</p>

            <label for="nama_lokasi">Nama lokasi</label>
            <input id="nama_lokasi" name="nama_lokasi" required maxlength="100"
                   value="{{ old('nama_lokasi', $lokasi?->nama_lokasi ?? 'Kantor Utama') }}"
                   class="settings-input">

            <div class="settings-grid">
                <div>
                    <label for="latitude">Latitude kantor</label>
                    <input id="latitude" name="latitude" type="number" step="any" min="-90" max="90" required
                           value="{{ old('latitude', $lokasi?->latitude) }}"
                           placeholder="-7.xxxxxxx"
                           class="settings-input">
                </div>
                <div>
                    <label for="longitude">Longitude kantor</label>
                    <input id="longitude" name="longitude" type="number" step="any" min="-180" max="180" required
                           value="{{ old('longitude', $lokasi?->longitude) }}"
                           placeholder="110.xxxxxxx"
                           class="settings-input">
                </div>
            </div>

            <label for="radius_meter">Radius presensi (meter)</label>
            <input id="radius_meter" name="radius_meter" type="number" min="10" max="1000" required
                   value="{{ old('radius_meter', $lokasi?->radius_meter ?? 100) }}"
                   class="settings-input">
            <p class="muted settings-helper">Nilai awal yang disarankan: 100 meter.</p>
        </section>

        <section class="panel">
            <h2>Jam Kerja</h2>

            <label for="nama_pengaturan">Nama pengaturan</label>
            <input id="nama_pengaturan" name="nama_pengaturan" required maxlength="100"
                   value="{{ old('nama_pengaturan', $jamKerja?->nama_pengaturan ?? 'Jam Kerja Reguler') }}"
                   class="settings-input">

            <div class="settings-grid">
                <div>
                    <label for="jam_masuk">Jam masuk</label>
                    <input id="jam_masuk" name="jam_masuk" type="time" required
                           value="{{ old('jam_masuk', substr($jamKerja?->jam_masuk ?? '08:00', 0, 5)) }}"
                           class="settings-input">
                </div>
                <div>
                    <label for="jam_pulang">Jam pulang</label>
                    <input id="jam_pulang" name="jam_pulang" type="time" required
                           value="{{ old('jam_pulang', substr($jamKerja?->jam_pulang ?? '17:00', 0, 5)) }}"
                           class="settings-input">
                </div>
            </div>

            <div class="settings-grid">
                <div>
                    <label for="toleransi_menit">Toleransi keterlambatan (menit)</label>
                    <input id="toleransi_menit" name="toleransi_menit" type="number" min="0" max="180" required
                           value="{{ old('toleransi_menit', $jamKerja?->toleransi_menit ?? 10) }}"
                           class="settings-input">
                </div>
                <div>
                    <label for="zona_waktu">Zona waktu</label>
                    <select id="zona_waktu" name="zona_waktu" required
                            class="settings-input">
                        @foreach (['Asia/Jakarta' => 'WIB - Asia/Jakarta', 'Asia/Makassar' => 'WITA - Asia/Makassar', 'Asia/Jayapura' => 'WIT - Asia/Jayapura'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('zona_waktu', $jamKerja?->zona_waktu ?? 'Asia/Jakarta') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            @php
                $hariPilihan = old('hari_kerja', $jamKerja?->hari_kerja ?? [1, 2, 3, 4, 5]);
                $daftarHari = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
            @endphp
            <div class="working-days-section">
                <label class="working-days-title">Hari kerja</label>
                <p class="muted working-days-description">Pilih hari ketika karyawan dijadwalkan bekerja. Hari yang tidak dipilih tidak akan dihitung sebagai ketidakhadiran.</p>
                <div class="working-days-grid">
                    @foreach ($daftarHari as $nomorHari => $namaHari)
                        <label class="working-day-option">
                            <input type="checkbox" name="hari_kerja[]" value="{{ $nomorHari }}" @checked(in_array($nomorHari, array_map('intval', $hariPilihan), true))>
                            <span>{{ $namaHari }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
        </section>

        <button type="submit" class="logout-button settings-submit">
            Simpan Pengaturan
        </button>
    </form>

@endsection
