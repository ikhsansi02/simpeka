@extends('layouts.dashboard')

@section('title', 'Data Karyawan - SIMPEKA')
@section('page-title', 'Data Karyawan')

@section('content')
    <section class="employee-page-heading page-intro">
        <div><h1>Kelola Data Karyawan</h1><p>Kelola identitas, jabatan, peran, dan akses akun karyawan.</p></div>
        <button class="employee-button employee-button-primary" type="button" id="openEmployeeModal">＋ Tambah Karyawan</button>
    </section>
    @if (session('success'))<div class="employee-alert employee-alert-success">{{ session('success') }}</div>@endif

    <section class="employee-search-panel">
        <form method="GET" action="{{ route('admin.karyawan.index') }}" class="employee-filters">
            <label class="employee-field employee-search-field"><span>Nama / Email</span><input type="search" name="search" value="{{ $search }}" placeholder="Cari nama atau email karyawan..."></label>
            <label class="employee-field"><span>Status Akun</span><select name="status_akun"><option value="">Semua status</option><option value="Aktif" @selected($statusAkun === 'Aktif')>Aktif</option><option value="Nonaktif" @selected($statusAkun === 'Nonaktif')>Nonaktif</option></select></label>
            <div class="employee-filter-actions"><button class="employee-button employee-button-primary" type="submit">Cari</button>@if ($search !== '' || $statusAkun)<a class="employee-button employee-button-light" href="{{ route('admin.karyawan.index') }}">Reset</a>@endif</div>
        </form>
    </section>

    <section class="employee-stats">
        <article class="employee-stat-card"><span>Total Karyawan</span><div><strong>{{ $totalKaryawan }}</strong><small>Seluruh akun terdaftar</small></div></article>
        <article class="employee-stat-card"><span>Akun Aktif</span><div><strong class="stat-active">{{ $karyawanAktif }}</strong><small>Dapat melakukan presensi</small></div></article>
        <article class="employee-stat-card"><span>Akun Nonaktif</span><div><strong class="stat-inactive">{{ $karyawanNonaktif }}</strong><small>Akses presensi dinonaktifkan</small></div></article>
    </section>

    <section class="panel employee-list-panel">
        <div class="employee-list-heading"><div><h2>Daftar Karyawan</h2><p>{{ $totalKaryawan }} karyawan terdaftar · {{ $karyawanAktif }} aktif · {{ $karyawanNonaktif }} nonaktif</p></div></div>
        <div class="employee-table-wrap">
            <table class="employee-table">
                <thead><tr><th>Nama</th><th>Email / Identitas</th><th>Jabatan</th><th>No. Telepon</th><th>Peran</th><th>Status Akun</th><th>Aksi</th></tr></thead>
                <tbody>
                    @forelse ($karyawan as $item)
                        <tr>
                            <td class="employee-name">{{ $item->nama }}</td>
                            <td><div>{{ $item->email }}</div><small class="employee-id">KRY-{{ str_pad($item->id, 3, '0', STR_PAD_LEFT) }}</small></td>
                            <td>{{ $item->jabatan ?: '—' }}</td>
                            <td>@if ($item->no_telp)<a class="employee-phone" href="tel:{{ preg_replace('/[^0-9+]/', '', $item->no_telp) }}">{{ $item->no_telp }}</a>@else<span class="employee-muted">—</span>@endif</td>
                            <td><span class="employee-role">{{ ucfirst($item->role) }}</span></td>
                            <td><span class="employee-status employee-status-{{ $item->status_akun === 'Aktif' ? 'success' : 'inactive' }}">{{ $item->status_akun }}</span></td>
                            <td><div class="employee-row-actions"><button type="button" class="employee-detail-link" data-employee-modal-url="{{ route('admin.karyawan.show', $item->id) }}" data-modal-title="Detail Karyawan">Detail</button><button type="button" class="employee-edit-link" data-employee-modal-url="{{ route('admin.karyawan.edit', $item->id) }}" data-modal-title="Ubah Karyawan">Ubah</button></div></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="employee-empty">{{ $search !== '' || $statusAkun ? 'Tidak ada karyawan yang sesuai dengan pencarian.' : 'Belum ada data karyawan.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="employee-pagination"><span>Menampilkan {{ $karyawan->firstItem() ?? 0 }}–{{ $karyawan->lastItem() ?? 0 }} dari {{ $karyawan->total() }} karyawan</span>{{ $karyawan->onEachSide(1)->links() }}</div>
        <p class="employee-footnote">Akun nonaktif tidak dapat masuk atau melakukan presensi. Riwayat presensi tetap tersimpan.</p>
    </section>

    <div class="employee-modal-backdrop" id="employeeModal" aria-hidden="true" data-reopen="{{ $errors->any() ? 'true' : 'false' }}">
        <section class="employee-modal" role="dialog" aria-modal="true" aria-labelledby="employeeModalTitle">
            <div class="employee-modal-header"><div><h3 id="employeeModalTitle">Tambah Karyawan</h3><p>Lengkapi informasi untuk membuat akun karyawan baru.</p></div><button type="button" class="employee-modal-close" id="closeEmployeeModal" aria-label="Tutup">&times;</button></div>
            @if ($errors->any())<div class="employee-form-alert"><strong>Data belum berhasil disimpan.</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
            <form action="{{ route('admin.karyawan.store') }}" method="POST">
                @csrf
                <div class="employee-form-grid">
                    <label class="employee-input-group"><span>Nama Lengkap <b>*</b></span><input type="text" name="nama" value="{{ old('nama') }}" placeholder="Masukkan nama lengkap" required maxlength="100"></label>
                    <label class="employee-input-group"><span>Jabatan</span><input type="text" name="jabatan" value="{{ old('jabatan') }}" placeholder="Contoh: Staf Administrasi" maxlength="100"></label>
                    <label class="employee-input-group"><span>Nomor Telepon</span><input type="tel" name="no_telp" value="{{ old('no_telp') }}" placeholder="Contoh: 081234567890" maxlength="20"></label>
                    <label class="employee-input-group"><span>Email <b>*</b></span><input type="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" required maxlength="150"></label>
                    <label class="employee-input-group"><span>Peran</span><input type="text" value="Karyawan" disabled><small>Peran ditetapkan sebagai Karyawan untuk akun yang dibuat melalui menu ini.</small></label>
                    <label class="employee-input-group"><span>Password <b>*</b></span><input type="password" name="password" placeholder="Minimal 8 karakter" required minlength="8" autocomplete="new-password"><small>Password digunakan untuk login ke SIMPEKA.</small></label>
                </div>
                <div class="employee-modal-actions"><button type="button" class="employee-button employee-button-light" id="cancelEmployeeModal">Batal</button><button type="submit" class="employee-button employee-button-primary">Simpan Karyawan</button></div>
            </form>
        </section>
    </div>

    <div class="employee-modal-backdrop" id="employeeActionModal" aria-hidden="true">
        <section class="employee-modal employee-action-modal" role="dialog" aria-modal="true" aria-labelledby="employeeActionModalTitle">
            <div class="employee-modal-header"><div><h3 id="employeeActionModalTitle">Informasi Karyawan</h3><p id="employeeActionModalDescription">Memuat informasi karyawan...</p></div><button type="button" class="employee-modal-close" id="closeEmployeeActionModal" aria-label="Tutup">&times;</button></div>
            <div id="employeeActionModalContent"><div class="employee-modal-loading">Memuat...</div></div>
        </section>
    </div>

    <link rel="stylesheet" href="{{ asset('css/admin-karyawan.css') }}">
    <script src="{{ asset('js/admin-karyawan.js') }}" defer></script>
@endsection