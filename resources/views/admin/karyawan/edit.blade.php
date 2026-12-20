@extends(request()->boolean('modal') ? 'layouts.modal-fragment' : 'layouts.dashboard')

@section('title', 'Edit Karyawan - SIMPEKA')

@section('content')
    <div class="welcome"><h2>Edit Karyawan</h2><p>Perbarui informasi dan status kepegawaian karyawan.</p></div>
    <div class="panel">
        <h3 style="margin-top:0;margin-bottom:20px;">Form Edit Karyawan</h3>
        @if ($errors->any())
            <div style="padding:12px;margin-bottom:20px;background:#fee2e2;color:#991b1b;border-radius:8px;">
                <ul style="margin:0;padding-left:20px;">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        <form action="{{ route('admin.karyawan.update', $karyawan->id) }}" method="POST">
            @csrf @method('PUT')
            <div style="margin-bottom:18px;">
                <label for="nama" style="display:block;margin-bottom:8px;font-weight:600;">Nama Karyawan</label>
                <input type="text" id="nama" name="nama" value="{{ old('nama', $karyawan->nama) }}" required maxlength="100" style="width:100%;box-sizing:border-box;padding:12px;border:1px solid #cbd5e1;border-radius:8px;">
            </div>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:16px;margin-bottom:18px;">
                <div>
                    <label for="jabatan" style="display:block;margin-bottom:8px;font-weight:600;">Jabatan</label>
                    <input type="text" id="jabatan" name="jabatan" value="{{ old('jabatan', $karyawan->jabatan) }}" maxlength="100" placeholder="Contoh: Staf Administrasi" style="width:100%;box-sizing:border-box;padding:12px;border:1px solid #cbd5e1;border-radius:8px;">
                </div>
                <div>
                    <label for="no_telp" style="display:block;margin-bottom:8px;font-weight:600;">Nomor Telepon</label>
                    <input type="tel" id="no_telp" name="no_telp" value="{{ old('no_telp', $karyawan->no_telp) }}" maxlength="20" placeholder="Contoh: 081234567890" style="width:100%;box-sizing:border-box;padding:12px;border:1px solid #cbd5e1;border-radius:8px;">
                </div>
            </div>
            <div style="margin-bottom:18px;">
                <label for="email" style="display:block;margin-bottom:8px;font-weight:600;">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email', $karyawan->email) }}" required maxlength="150" style="width:100%;box-sizing:border-box;padding:12px;border:1px solid #cbd5e1;border-radius:8px;">
            </div>
            <div style="margin-bottom:18px;">
                <label for="peran" style="display:block;margin-bottom:8px;font-weight:600;">Peran</label>
                <input type="text" id="peran" value="{{ ucfirst($karyawan->role) }}" disabled style="width:100%;box-sizing:border-box;padding:12px;border:1px solid #cbd5e1;border-radius:8px;background:#f8fafc;color:#64748b;">
                <small style="display:block;margin-top:6px;color:#64748b;">Peran akun dikelola berdasarkan jenis akun dan tidak diubah dari formulir data karyawan.</small>
            </div>
            <div style="margin-bottom:18px;">
                <label for="password" style="display:block;margin-bottom:8px;font-weight:600;">Password Baru (Opsional)</label>
                <input type="password" id="password" name="password" minlength="8" autocomplete="new-password" placeholder="Kosongkan jika tidak diubah" style="width:100%;box-sizing:border-box;padding:12px;border:1px solid #cbd5e1;border-radius:8px;">
                <small style="display:block;margin-top:6px;color:#64748b;">Minimal 8 karakter jika ingin mengganti password.</small>
            </div>
            <div style="margin-bottom:18px;">
                <label for="status_kepegawaian" style="display:block;margin-bottom:8px;font-weight:600;">Status Kepegawaian</label>
                <select id="status_kepegawaian" name="status_kepegawaian" required style="width:100%;box-sizing:border-box;padding:12px;border:1px solid #cbd5e1;border-radius:8px;">
                    @foreach (['Aktif', 'Skors', 'Resign', 'Diberhentikan', 'Kontrak Berakhir'] as $status)
                        <option value="{{ $status }}" {{ old('status_kepegawaian', $karyawan->status_kepegawaian ?? 'Aktif') === $status ? 'selected' : '' }}>{{ $status }}</option>
                    @endforeach
                </select>
                <small style="display:block;margin-top:6px;color:#64748b;">Status selain Aktif otomatis menonaktifkan akses login.</small>
            </div>
            <div id="exit-details" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:16px;margin-bottom:18px;">
                <div>
                    <label for="tanggal_keluar" style="display:block;margin-bottom:8px;font-weight:600;">Tanggal Keluar</label>
                    <input type="date" id="tanggal_keluar" name="tanggal_keluar" value="{{ old('tanggal_keluar', optional($karyawan->tanggal_keluar)->format('Y-m-d')) }}" style="width:100%;box-sizing:border-box;padding:12px;border:1px solid #cbd5e1;border-radius:8px;">
                </div>
                <div>
                    <label for="alasan_keluar" style="display:block;margin-bottom:8px;font-weight:600;">Alasan Keluar</label>
                    <textarea id="alasan_keluar" name="alasan_keluar" rows="3" maxlength="2000" placeholder="Contoh: Mengundurkan diri atau kontrak selesai" style="width:100%;box-sizing:border-box;padding:12px;border:1px solid #cbd5e1;border-radius:8px;">{{ old('alasan_keluar', $karyawan->alasan_keluar) }}</textarea>
                </div>
            </div>
            <div id="suspension-details" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px;margin-bottom:18px;">
                <div>
                    <label for="tanggal_mulai_skors" style="display:block;margin-bottom:8px;font-weight:600;">Tanggal Mulai Skors</label>
                    <input type="date" id="tanggal_mulai_skors" name="tanggal_mulai_skors" value="{{ old('tanggal_mulai_skors', optional($karyawan->tanggal_mulai_skors)->format('Y-m-d')) }}" style="width:100%;box-sizing:border-box;padding:12px;border:1px solid #cbd5e1;border-radius:8px;">
                </div>
                <div>
                    <label for="tanggal_akhir_skors" style="display:block;margin-bottom:8px;font-weight:600;">Tanggal Akhir Skors</label>
                    <input type="date" id="tanggal_akhir_skors" name="tanggal_akhir_skors" value="{{ old('tanggal_akhir_skors', optional($karyawan->tanggal_akhir_skors)->format('Y-m-d')) }}" style="width:100%;box-sizing:border-box;padding:12px;border:1px solid #cbd5e1;border-radius:8px;">
                </div>
                <div style="grid-column:1/-1;">
                    <label for="alasan_skors" style="display:block;margin-bottom:8px;font-weight:600;">Alasan Skors</label>
                    <textarea id="alasan_skors" name="alasan_skors" rows="3" maxlength="2000" placeholder="Jelaskan alasan pemberian skors" style="width:100%;box-sizing:border-box;padding:12px;border:1px solid #cbd5e1;border-radius:8px;">{{ old('alasan_skors', $karyawan->alasan_skors) }}</textarea>
                </div>
            </div>
            <div style="padding:12px;margin-bottom:22px;background:#f1f5f9;color:#475569;border-radius:8px;">
                Status akun login dikelola otomatis. <strong>Status akun saat ini: {{ $karyawan->status_akun }}</strong>
            </div>
            <div style="display:flex;gap:10px;flex-wrap:wrap;">
                <button type="submit" style="background:#2563eb;color:white;border:0;padding:11px 18px;border-radius:8px;cursor:pointer;">Simpan Perubahan</button>
                @if (request()->boolean('modal'))
                    <button type="button" data-close-employee-modal style="background:#e2e8f0;color:#334155;padding:11px 18px;border:0;border-radius:8px;cursor:pointer;">Batal</button>
                @else
                                    <a href="{{ route('admin.karyawan.index') }}" style="background:#e2e8f0;color:#334155;padding:11px 18px;border-radius:8px;text-decoration:none;">Batal</a>
                @endif
            </div>
        </form>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const status = document.getElementById('status_kepegawaian');
            const exitDetails = document.getElementById('exit-details');
            const suspensionDetails = document.getElementById('suspension-details');
            const exitInputs = [document.getElementById('tanggal_keluar'), document.getElementById('alasan_keluar')];
            const suspensionInputs = [document.getElementById('tanggal_mulai_skors'), document.getElementById('tanggal_akhir_skors'), document.getElementById('alasan_skors')];
            function toggleStatusFields() {
                const isExit = ['Resign', 'Diberhentikan', 'Kontrak Berakhir'].includes(status.value);
                const isSuspended = status.value === 'Skors';
                exitDetails.style.display = isExit ? 'grid' : 'none';
                suspensionDetails.style.display = isSuspended ? 'grid' : 'none';
                exitInputs.forEach(input => input.required = isExit);
                suspensionInputs.forEach(input => input.required = isSuspended);
            }
            status.addEventListener('change', toggleStatusFields);
            toggleStatusFields();
        });
    </script>
@endsection
