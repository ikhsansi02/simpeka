@extends('layouts.dashboard')

@section('title', 'Edit Karyawan - SIMPEKA')

@section('content')
    <div class="welcome">
        <h2>Edit Karyawan</h2>
        <p>Perbarui informasi data karyawan yang terdaftar di SIMPEKA.</p>
    </div>

    <div class="panel">
        <h3 style="margin-top: 0; margin-bottom: 20px;">Form Edit Karyawan</h3>

        @if ($errors->any())
            <div style="padding: 12px; margin-bottom: 20px; background: #fee2e2; color: #991b1b; border-radius: 8px;">
                <ul style="margin: 0; padding-left: 20px;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('admin.karyawan.update', $karyawan->id) }}" method="POST">
            @csrf
            @method('PUT')

            <div style="margin-bottom: 18px;">
                <label for="nama" style="display: block; margin-bottom: 8px; font-weight: 600;">Nama Karyawan</label>
                <input type="text" id="nama" name="nama" value="{{ old('nama', $karyawan->nama) }}" required maxlength="100"
                       style="width: 100%; box-sizing: border-box; padding: 12px; border: 1px solid #cbd5e1; border-radius: 8px;">
            </div>

            <div style="margin-bottom: 18px;">
                <label for="email" style="display: block; margin-bottom: 8px; font-weight: 600;">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email', $karyawan->email) }}" required maxlength="150"
                       style="width: 100%; box-sizing: border-box; padding: 12px; border: 1px solid #cbd5e1; border-radius: 8px;">
            </div>

            <div style="margin-bottom: 18px;">
                <label for="password" style="display: block; margin-bottom: 8px; font-weight: 600;">Password Baru (Opsional)</label>
                <input type="password" id="password" name="password" minlength="8" autocomplete="new-password"
                       placeholder="Kosongkan jika tidak diubah"
                       style="width: 100%; box-sizing: border-box; padding: 12px; border: 1px solid #cbd5e1; border-radius: 8px;">
                <small style="display: block; margin-top: 6px; color: #64748b;">Minimal 8 karakter jika ingin mengganti password.</small>
            </div>

            <div style="margin-bottom: 18px;">
                <label for="status_kepegawaian" style="display: block; margin-bottom: 8px; font-weight: 600;">Status Kepegawaian</label>
                <select id="status_kepegawaian" name="status_kepegawaian" required
                        style="width: 100%; box-sizing: border-box; padding: 12px; border: 1px solid #cbd5e1; border-radius: 8px;">
                    @foreach (['Aktif', 'Resign', 'Diberhentikan', 'Kontrak Berakhir'] as $status)
                        <option value="{{ $status }}" {{ old('status_kepegawaian', $karyawan->status_kepegawaian ?? 'Aktif') === $status ? 'selected' : '' }}>
                            {{ $status }}
                        </option>
                    @endforeach
                </select>
                <small style="display: block; margin-top: 6px; color: #64748b;">
                    Jika status bukan Aktif, akun login otomatis dinonaktifkan.
                </small>
            </div>

            <div id="exit-details" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 18px;">
                <div>
                    <label for="tanggal_keluar" style="display: block; margin-bottom: 8px; font-weight: 600;">Tanggal Keluar</label>
                    <input type="date" id="tanggal_keluar" name="tanggal_keluar"
                           value="{{ old('tanggal_keluar', optional($karyawan->tanggal_keluar)->format('Y-m-d')) }}"
                           style="width: 100%; box-sizing: border-box; padding: 12px; border: 1px solid #cbd5e1; border-radius: 8px;">
                </div>
                <div>
                    <label for="alasan_keluar" style="display: block; margin-bottom: 8px; font-weight: 600;">Alasan Keluar</label>
                    <textarea id="alasan_keluar" name="alasan_keluar" rows="3" maxlength="2000"
                              placeholder="Contoh: Mengundurkan diri atau kontrak selesai"
                              style="width: 100%; box-sizing: border-box; padding: 12px; border: 1px solid #cbd5e1; border-radius: 8px;">{{ old('alasan_keluar', $karyawan->alasan_keluar) }}</textarea>
                </div>
            </div>

            <div style="margin-bottom: 24px;">
                <label for="status_akun" style="display: block; margin-bottom: 8px; font-weight: 600;">Status Akun</label>
                <select id="status_akun" name="status_akun" required
                        style="width: 100%; box-sizing: border-box; padding: 12px; border: 1px solid #cbd5e1; border-radius: 8px;">
                    <option value="Aktif" {{ old('status_akun', $karyawan->status_akun) === 'Aktif' ? 'selected' : '' }}>Aktif</option>
                    <option value="Nonaktif" {{ old('status_akun', $karyawan->status_akun) === 'Nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                </select>
                <small style="display: block; margin-top: 6px; color: #64748b;">Akun karyawan yang sudah keluar akan tetap Nonaktif.</small>
            </div>

            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                <button type="submit" style="background: #2563eb; color: white; border: none; padding: 11px 18px; border-radius: 8px; cursor: pointer;">
                    Simpan Perubahan
                </button>
                <a href="{{ route('admin.karyawan.index') }}" style="background: #e2e8f0; color: #334155; padding: 11px 18px; border-radius: 8px; text-decoration: none;">Batal</a>
            </div>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const employmentStatus = document.getElementById('status_kepegawaian');
            const exitDetails = document.getElementById('exit-details');
            const exitDate = document.getElementById('tanggal_keluar');
            const exitReason = document.getElementById('alasan_keluar');

            function toggleExitDetails() {
                const hasLeft = employmentStatus.value !== 'Aktif';
                exitDetails.style.display = hasLeft ? 'grid' : 'none';
                exitDate.required = hasLeft;
                exitReason.required = hasLeft;
            }

            employmentStatus.addEventListener('change', toggleExitDetails);
            toggleExitDetails();
        });
    </script>
@endsection
