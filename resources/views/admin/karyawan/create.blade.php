@extends('layouts.dashboard')

@section('title', 'Tambah Karyawan - SIMPEKA')
@section('page-title', 'Tambah Karyawan')

@section('content')
    <div class="welcome">
        <h2>Tambah Karyawan</h2>
        <p>Masukkan informasi karyawan baru ke dalam sistem SIMPEKA.</p>
    </div>

    <div class="panel">
        <h2>Formulir Data Karyawan</h2>

        @if ($errors->any())
            <div style="padding: 12px 16px; margin-bottom: 20px; border-radius: 8px; background: #fee2e2; color: #991b1b;">
                <strong>Data belum berhasil disimpan.</strong>
                <ul style="margin-bottom: 0;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('admin.karyawan.store') }}" method="POST">
            @csrf

            <div style="margin-bottom: 20px;">
                <label for="nama" style="display: block; margin-bottom: 8px; font-weight: 600;">
                    Nama Lengkap
                </label>
                <input
                    type="text"
                    id="nama"
                    name="nama"
                    value="{{ old('nama') }}"
                    placeholder="Masukkan nama lengkap"
                    required
                    maxlength="100"
                    style="width: 100%; padding: 12px; border: 1px solid #cbd5e1; border-radius: 8px;"
                >
            </div>

            <div style="margin-bottom: 20px;">
                <label for="email" style="display: block; margin-bottom: 8px; font-weight: 600;">
                    Email
                </label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="{{ old('email') }}"
                    placeholder="contoh@email.com"
                    required
                    maxlength="150"
                    style="width: 100%; padding: 12px; border: 1px solid #cbd5e1; border-radius: 8px;"
                >
            </div>

            <div style="margin-bottom: 20px;">
                <label for="password" style="display: block; margin-bottom: 8px; font-weight: 600;">
                    Password
                </label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Minimal 8 karakter"
                    required
                    minlength="8"
                    autocomplete="new-password"
                    style="width: 100%; padding: 12px; border: 1px solid #cbd5e1; border-radius: 8px;"
                >
                <small style="display: block; margin-top: 6px; color: #64748b;">
                    Password digunakan karyawan untuk login ke SIMPEKA.
                </small>
            </div>

            <div style="margin-bottom: 24px;">
                <label for="status_akun" style="display: block; margin-bottom: 8px; font-weight: 600;">
                    Status Akun
                </label>
                <select
                    id="status_akun"
                    name="status_akun"
                    required
                    style="width: 100%; padding: 12px; border: 1px solid #cbd5e1; border-radius: 8px; background: white;"
                >
                    <option value="Aktif" {{ old('status_akun', 'Aktif') === 'Aktif' ? 'selected' : '' }}>
                        Aktif
                    </option>
                    <option value="Nonaktif" {{ old('status_akun') === 'Nonaktif' ? 'selected' : '' }}>
                        Nonaktif
                    </option>
                </select>
            </div>

            <div style="display: flex; flex-wrap: wrap; gap: 12px;">
                <button
                    type="submit"
                    style="padding: 12px 20px; border: none; border-radius: 8px; background: #2563eb; color: white; cursor: pointer;"
                >
                    Simpan Karyawan
                </button>

                <a
                    href="{{ route('admin.karyawan.index') }}"
                    style="padding: 12px 20px; border-radius: 8px; background: #e2e8f0; color: #334155;"
                >
                    Batal
                </a>
            </div>
        </form>
    </div>
@endsection
