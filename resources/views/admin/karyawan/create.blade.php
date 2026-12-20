@extends('layouts.dashboard')

@section('title', 'Tambah Karyawan - SIMPEKA')
@section('page-title', 'Tambah Karyawan')

@section('content')
    <div class="welcome">
        <h2>Tambah Karyawan</h2>
        <p>Masukkan informasi karyawan baru ke dalam sistem SIMPEKA.</p>
    </div>

    <div class="panel employee-form-panel">
        <div class="employee-form-heading">
            <h3>Informasi Karyawan</h3>
            <p>Lengkapi data identitas dan akun untuk karyawan baru.</p>
        </div>

        @if ($errors->any())
            <div class="employee-form-alert">
                <strong>Data belum berhasil disimpan.</strong>
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <form action="{{ route('admin.karyawan.store') }}" method="POST">
            @csrf
            <div class="employee-form-grid">
                <label class="employee-input-group">
                    <span>Nama Lengkap <b>*</b></span>
                    <input type="text" name="nama" value="{{ old('nama') }}" placeholder="Masukkan nama lengkap" required maxlength="100">
                </label>
                <label class="employee-input-group">
                    <span>Jabatan</span>
                    <input type="text" name="jabatan" value="{{ old('jabatan') }}" placeholder="Contoh: Staf Administrasi" maxlength="100">
                </label>
                <label class="employee-input-group">
                    <span>Nomor Telepon</span>
                    <input type="tel" name="no_telp" value="{{ old('no_telp') }}" placeholder="Contoh: 081234567890" maxlength="20">
                </label>
                <label class="employee-input-group">
                    <span>Email <b>*</b></span>
                    <input type="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" required maxlength="150">
                </label>
                <label class="employee-input-group">
                    <span>Peran</span>
                    <input type="text" value="Karyawan" disabled>
                    <small>Peran ditetapkan sebagai Karyawan untuk akun yang dibuat melalui menu ini.</small>
                </label>
                <label class="employee-input-group">
                    <span>Password <b>*</b></span>
                    <input type="password" name="password" placeholder="Minimal 8 karakter" required minlength="8" autocomplete="new-password">
                    <small>Password digunakan untuk login ke SIMPEKA.</small>
                </label>
            </div>
            <div class="employee-form-actions">
                <button type="submit" class="employee-form-primary">Simpan Karyawan</button>
                <a href="{{ route('admin.karyawan.index') }}" class="employee-form-secondary">Batal</a>
            </div>
        </form>
    </div>

    <style>
        .employee-form-panel{max-width:900px;padding:26px}.employee-form-heading{margin-bottom:24px}.employee-form-heading h3{margin:0 0 6px;font-size:18px}.employee-form-heading p{margin:0;color:#64748b;font-size:13px}
        .employee-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:20px}
        .employee-input-group{display:grid;align-content:start;gap:8px;min-width:0}.employee-input-group>span{font-size:13px;font-weight:600;color:#334155}.employee-input-group b{color:#dc2626}
        .employee-input-group input{width:100%;height:44px;padding:0 13px;border:1px solid #dbe2ea;border-radius:8px;font:inherit;font-size:13px;box-sizing:border-box}.employee-input-group input:focus{outline:none;border-color:#60a5fa;box-shadow:0 0 0 3px #dbeafe}.employee-input-group input:disabled{background:#f8fafc;color:#64748b}
        .employee-input-group small{font-size:11px;line-height:1.5;color:#94a3b8}.employee-form-alert{padding:13px 16px;margin-bottom:20px;border-radius:8px;background:#fef2f2;color:#991b1b;font-size:13px}.employee-form-alert ul{margin:7px 0 0;padding-left:20px}
        .employee-form-actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:28px;padding-top:20px;border-top:1px solid #eef2f6}.employee-form-primary,.employee-form-secondary{display:inline-flex;justify-content:center;align-items:center;min-height:42px;padding:10px 17px;border:0;border-radius:8px;font:inherit;font-size:13px;font-weight:600;text-decoration:none;cursor:pointer}.employee-form-primary{background:#2563eb;color:#fff}.employee-form-secondary{background:#f1f5f9;color:#475569}
        @media(max-width:640px){.employee-form-panel{padding:18px}.employee-form-grid{grid-template-columns:1fr;gap:16px}.employee-form-actions>*{flex:1}}
    </style>
@endsection