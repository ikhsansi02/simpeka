@extends(request()->boolean('modal') ? 'layouts.modal-fragment' : 'layouts.dashboard')

@section('title', 'Edit Karyawan - SIMPEKA')

@section('content')
    <div class="welcome"><h2>Edit Karyawan</h2><p>Perbarui informasi dan status kepegawaian karyawan.</p></div>
    <div class="panel employee-edit-panel">
        <h3 class="employee-edit-title">Form Edit Karyawan</h3>
        @if ($errors->any())
            <div class="employee-edit-alert" role="alert">
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        <form action="{{ route('admin.karyawan.update', $karyawan->id) }}" method="POST" class="employee-edit-form">
            @csrf
            @method('PUT')
            <div class="employee-edit-field">
                <label for="nama">Nama Karyawan</label>
                <input type="text" id="nama" name="nama" value="{{ old('nama', $karyawan->nama) }}" required maxlength="100">
            </div>
            <div class="employee-edit-grid employee-edit-field">
                <div class="employee-edit-field">
                    <label for="jabatan">Jabatan</label>
                    <input type="text" id="jabatan" name="jabatan" value="{{ old('jabatan', $karyawan->jabatan) }}" maxlength="100" placeholder="Contoh: Staf Administrasi">
                </div>
                <div class="employee-edit-field">
                    <label for="no_telp">Nomor Telepon</label>
                    <input type="tel" id="no_telp" name="no_telp" value="{{ old('no_telp', $karyawan->no_telp) }}" maxlength="20" placeholder="Contoh: 081234567890">
                </div>
            </div>
            <div class="employee-edit-field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email', $karyawan->email) }}" required maxlength="150">
            </div>
            <div class="employee-edit-field">
                <label for="peran">Peran</label>
                <input type="text" id="peran" value="{{ ucfirst($karyawan->role) }}" disabled>
                <small>Peran akun dikelola berdasarkan jenis akun dan tidak diubah dari formulir data karyawan.</small>
            </div>
            <div class="employee-edit-field">
                <label for="password">Password Baru (Opsional)</label>
                <input type="password" id="password" name="password" minlength="8" autocomplete="new-password" placeholder="Kosongkan jika tidak diubah">
                <small>Minimal 8 karakter jika ingin mengganti password.</small>
            </div>
            <div class="employee-edit-field">
                <label for="status_kepegawaian">Status Kepegawaian</label>
                <select id="status_kepegawaian" name="status_kepegawaian" required>
                    @foreach (['Aktif', 'Skors', 'Resign', 'Diberhentikan', 'Kontrak Berakhir'] as $status)
                        <option value="{{ $status }}" {{ old('status_kepegawaian', $karyawan->status_kepegawaian ?? 'Aktif') === $status ? 'selected' : '' }}>{{ $status }}</option>
                    @endforeach
                </select>
                <small>Status selain Aktif otomatis menonaktifkan akses login.</small>
            </div>
            <div id="exit-details" class="employee-edit-grid employee-edit-conditional">
                <div class="employee-edit-field">
                    <label for="tanggal_keluar">Tanggal Keluar</label>
                    <input type="date" id="tanggal_keluar" name="tanggal_keluar" value="{{ old('tanggal_keluar', optional($karyawan->tanggal_keluar)->format('Y-m-d')) }}">
                </div>
                <div class="employee-edit-field">
                    <label for="alasan_keluar">Alasan Keluar</label>
                    <textarea id="alasan_keluar" name="alasan_keluar" rows="3" maxlength="2000" placeholder="Contoh: Mengundurkan diri atau kontrak selesai">{{ old('alasan_keluar', $karyawan->alasan_keluar) }}</textarea>
                </div>
            </div>
            <div id="suspension-details" class="employee-edit-grid employee-edit-conditional">
                <div class="employee-edit-field">
                    <label for="tanggal_mulai_skors">Tanggal Mulai Skors</label>
                    <input type="date" id="tanggal_mulai_skors" name="tanggal_mulai_skors" value="{{ old('tanggal_mulai_skors', optional($karyawan->tanggal_mulai_skors)->format('Y-m-d')) }}">
                </div>
                <div class="employee-edit-field">
                    <label for="tanggal_akhir_skors">Tanggal Akhir Skors</label>
                    <input type="date" id="tanggal_akhir_skors" name="tanggal_akhir_skors" value="{{ old('tanggal_akhir_skors', optional($karyawan->tanggal_akhir_skors)->format('Y-m-d')) }}">
                </div>
                <div class="employee-edit-field employee-edit-full">
                    <label for="alasan_skors">Alasan Skors</label>
                    <textarea id="alasan_skors" name="alasan_skors" rows="3" maxlength="2000" placeholder="Jelaskan alasan pemberian skors">{{ old('alasan_skors', $karyawan->alasan_skors) }}</textarea>
                </div>
            </div>
            <div class="employee-edit-note">
                Status akun login dikelola otomatis. <strong>Status akun saat ini: {{ $karyawan->status_akun }}</strong>
            </div>
            <div class="employee-edit-actions">
                <button type="submit" class="employee-edit-submit">Simpan Perubahan</button>
                @if (request()->boolean('modal'))
                    <button type="button" data-close-employee-modal class="employee-edit-cancel">Batal</button>
                @else
                    <a href="{{ route('admin.karyawan.index') }}" class="employee-edit-cancel">Batal</a>
                @endif
            </div>
        </form>
    </div>
@endsection
