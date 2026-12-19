@extends('layouts.dashboard')

@section('title', 'Pengaturan Kantor - SIMPEKA')

@section('content')
    <div class="welcome">
        <h1>Pengaturan Kantor</h1>
        <p>Atur lokasi presensi, radius GPS, dan jam kerja karyawan.</p>
    </div>

    @if (session('success'))
        <div class="panel" style="border-left:4px solid #16a34a;color:#166534;">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="panel" style="border-left:4px solid #dc2626;color:#b91c1c;">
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
                   style="width:100%;padding:12px;border:1px solid #cbd5e1;border-radius:8px;margin:8px 0 16px;">

            <div class="settings-grid">
                <div>
                    <label for="latitude">Latitude kantor</label>
                    <input id="latitude" name="latitude" type="number" step="any" min="-90" max="90" required
                           value="{{ old('latitude', $lokasi?->latitude) }}"
                           placeholder="-7.xxxxxxx"
                           style="width:100%;padding:12px;border:1px solid #cbd5e1;border-radius:8px;margin:8px 0 16px;">
                </div>
                <div>
                    <label for="longitude">Longitude kantor</label>
                    <input id="longitude" name="longitude" type="number" step="any" min="-180" max="180" required
                           value="{{ old('longitude', $lokasi?->longitude) }}"
                           placeholder="110.xxxxxxx"
                           style="width:100%;padding:12px;border:1px solid #cbd5e1;border-radius:8px;margin:8px 0 16px;">
                </div>
            </div>

            <label for="radius_meter">Radius presensi (meter)</label>
            <input id="radius_meter" name="radius_meter" type="number" min="10" max="1000" required
                   value="{{ old('radius_meter', $lokasi?->radius_meter ?? 100) }}"
                   style="width:100%;padding:12px;border:1px solid #cbd5e1;border-radius:8px;margin:8px 0 16px;">
            <p class="muted" style="font-size:13px;">Nilai awal yang disarankan: 100 meter.</p>
        </section>

        <section class="panel">
            <h2>Jam Kerja</h2>

            <label for="nama_pengaturan">Nama pengaturan</label>
            <input id="nama_pengaturan" name="nama_pengaturan" required maxlength="100"
                   value="{{ old('nama_pengaturan', $jamKerja?->nama_pengaturan ?? 'Jam Kerja Reguler') }}"
                   style="width:100%;padding:12px;border:1px solid #cbd5e1;border-radius:8px;margin:8px 0 16px;">

            <div class="settings-grid">
                <div>
                    <label for="jam_masuk">Jam masuk</label>
                    <input id="jam_masuk" name="jam_masuk" type="time" required
                           value="{{ old('jam_masuk', $jamKerja?->jam_masuk?->format('H:i') ?? '08:00') }}"
                           style="width:100%;padding:12px;border:1px solid #cbd5e1;border-radius:8px;margin:8px 0 16px;">
                </div>
                <div>
                    <label for="jam_pulang">Jam pulang</label>
                    <input id="jam_pulang" name="jam_pulang" type="time" required
                           value="{{ old('jam_pulang', $jamKerja?->jam_pulang?->format('H:i') ?? '17:00') }}"
                           style="width:100%;padding:12px;border:1px solid #cbd5e1;border-radius:8px;margin:8px 0 16px;">
                </div>
            </div>

            <div class="settings-grid">
                <div>
                    <label for="toleransi_menit">Toleransi keterlambatan (menit)</label>
                    <input id="toleransi_menit" name="toleransi_menit" type="number" min="0" max="180" required
                           value="{{ old('toleransi_menit', $jamKerja?->toleransi_menit ?? 10) }}"
                           style="width:100%;padding:12px;border:1px solid #cbd5e1;border-radius:8px;margin:8px 0 16px;">
                </div>
                <div>
                    <label for="zona_waktu">Zona waktu</label>
                    <select id="zona_waktu" name="zona_waktu" required
                            style="width:100%;padding:12px;border:1px solid #cbd5e1;border-radius:8px;margin:8px 0 16px;">
                        @foreach (['Asia/Jakarta' => 'WIB - Asia/Jakarta', 'Asia/Makassar' => 'WITA - Asia/Makassar', 'Asia/Jayapura' => 'WIT - Asia/Jayapura'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('zona_waktu', $jamKerja?->zona_waktu ?? 'Asia/Jakarta') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </section>

        <button type="submit" class="logout-button" style="background:#2563eb;padding:13px 22px;">
            Simpan Pengaturan
        </button>
    </form>

    <style>
        .settings-grid { display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px; }
        @media(max-width:600px) { .settings-grid { grid-template-columns:1fr;gap:0; } }
    </style>
@endsection
