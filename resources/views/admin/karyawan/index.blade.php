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

    <div class="employee-modal-backdrop" id="employeeModal" aria-hidden="true">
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

    <style>
        .employee-page-heading{display:flex;justify-content:space-between;align-items:center;gap:18px;margin:0 0 13px}
        .employee-page-heading h1{margin:0 0 6px;font-size:21px;letter-spacing:-.5px;color:#111827}.employee-page-heading p{margin:0;color:#94a3b8;font-size:11px}
        .employee-button{display:inline-flex;justify-content:center;align-items:center;min-height:40px;padding:10px 15px;border:0;border-radius:7px;font-size:12px;font-weight:600;text-decoration:none;cursor:pointer;white-space:nowrap}
        .employee-button-primary{background:#2563eb;color:#fff}.employee-button-primary:hover{background:#1d4ed8}.employee-button-light{background:#f1f5f9;color:#475569}
        .employee-alert{padding:12px 15px;margin-bottom:16px;border-radius:8px;font-size:12px}.employee-alert-success{background:#ecfdf5;color:#047857;border:1px solid #a7f3d0}
        .employee-search-panel{padding:10px 12px;margin-bottom:10px;border:1px solid #e8edf3;border-radius:9px;background:#fff}
        .employee-filters{display:grid;grid-template-columns:minmax(220px,1.8fr) minmax(160px,.7fr) minmax(110px,.6fr);gap:9px;align-items:end}
        .employee-field{display:grid;gap:6px;min-width:0}.employee-field span{font-size:10px;color:#64748b}
        .employee-field input,.employee-field select{width:100%;height:38px;padding:0 11px;border:1px solid #e2e8f0;border-radius:6px;background:#fff;color:#1e293b;font:inherit;font-size:11px;outline:none}
        .employee-field input:focus,.employee-field select:focus{border-color:#60a5fa;box-shadow:0 0 0 3px #dbeafe}.employee-filter-actions{display:flex;gap:7px}.employee-filter-actions .employee-button{width:100%;height:38px}
        .employee-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin-bottom:10px}
        .employee-stat-card{padding:12px;border:1px solid #e8edf3;border-radius:9px;background:#fff}.employee-stat-card>span{display:block;margin-bottom:5px;color:#64748b;font-size:10px}
        .employee-stat-card>div{display:flex;align-items:baseline;gap:9px;flex-wrap:wrap}.employee-stat-card strong{font-size:22px;line-height:1;color:#111827}.employee-stat-card small{color:#94a3b8;font-size:9px}
        .employee-stat-card .stat-active{color:#16834a}.employee-stat-card .stat-inactive{color:#64748b}
        .employee-list-panel{padding:18px 0 14px;margin-bottom:0}.employee-list-heading{padding:0 18px 16px}.employee-list-heading h2{margin:0 0 6px;font-size:18px;color:#1e293b}.employee-list-heading p{margin:0;color:#64748b;font-size:12px}
        .employee-table-wrap{overflow-x:auto}.employee-table{width:100%;min-width:960px;border-collapse:collapse;text-align:left;font-size:12px}
        .employee-table th{padding:13px 15px;background:#f8fafc;color:#64748b;font-size:10px;font-weight:700;letter-spacing:.04em;text-transform:uppercase;white-space:nowrap}
        .employee-table td{padding:13px 15px;border-bottom:1px solid #eef2f6;color:#334155;vertical-align:middle}.employee-table tbody tr:last-child td{border-bottom:0}.employee-table tbody tr:hover{background:#fbfdff}
        .employee-name{font-weight:650;color:#1e293b;white-space:nowrap;font-size:13px}.employee-id{display:block;margin-top:4px;color:#94a3b8;font-size:10px}
        .employee-muted{color:#94a3b8}.employee-phone{color:#64748b;text-decoration:none;white-space:nowrap}.employee-phone:hover{color:#2563eb}
        .employee-role{display:inline-flex;padding:5px 9px;border-radius:5px;background:#f1f5f9;color:#475569;font-size:11px}
        .employee-status{display:inline-flex;padding:5px 9px;border-radius:5px;font-size:11px;font-weight:650;white-space:nowrap}.employee-status-success{background:#ecfdf5;color:#16834a}.employee-status-inactive{background:#f1f5f9;color:#64748b}
        .employee-row-actions{display:flex;align-items:center;gap:6px;white-space:nowrap}.employee-edit-link,.employee-detail-link{display:inline-flex;padding:7px 11px;border:0;border-radius:5px;font-size:11px;font-weight:650;cursor:pointer;text-decoration:none}.employee-edit-link{background:#eff6ff;color:#2563eb}.employee-detail-link{background:#f1f5f9;color:#475569}.employee-detail-link:hover{background:#e2e8f0}.employee-modal-loading{padding:35px;text-align:center;color:#64748b}.employee-action-modal{width:min(100%,900px)}.employee-action-modal #employeeActionModalContent{max-height:calc(100vh - 190px);overflow-y:auto}.employee-action-modal #employeeActionModalContent .welcome{display:none}.employee-action-modal #employeeActionModalContent .panel{margin-bottom:14px!important}.employee-action-modal #employeeActionModalContent .panel:last-child{margin-bottom:0!important}.employee-action-modal #employeeActionModalContent form{margin:0}.employee-action-modal #employeeActionModalContent input,.employee-action-modal #employeeActionModalContent select,.employee-action-modal #employeeActionModalContent textarea{max-width:100%}.employee-modal-inline-error{padding:12px 14px;margin-bottom:16px;border:1px solid #fecaca;border-radius:8px;background:#fef2f2;color:#991b1b;font-size:12px}.employee-modal-inline-error ul{margin:6px 0 0;padding-left:18px}
        .employee-empty{text-align:center!important;padding:30px!important;color:#94a3b8!important}
        .employee-pagination{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;padding:14px 18px 0;color:#64748b;font-size:11px}
        .employee-pagination nav{display:flex;align-items:center;gap:5px}.employee-pagination nav a,.employee-pagination nav span{display:inline-flex;align-items:center;justify-content:center;min-width:30px;height:30px;padding:0 9px;border:1px solid #e2e8f0;border-radius:6px;color:#475569;background:#fff;font-size:10px}
        .employee-pagination nav [aria-current="page"] span{background:#2563eb;color:#fff;border-color:#2563eb}.employee-pagination nav [aria-disabled="true"] span{color:#cbd5e1;background:#f8fafc}
        .employee-footnote{margin:7px 12px 0;color:#94a3b8;font-size:9px}
        .employee-modal-backdrop{position:fixed;inset:0;z-index:1000;display:none;align-items:center;justify-content:center;padding:20px;background:rgba(15,23,42,.55);backdrop-filter:blur(3px)}.employee-modal-backdrop.is-open{display:flex}
        .employee-modal{width:min(100%,720px);max-height:calc(100vh - 40px);overflow-y:auto;padding:26px;background:#fff;border-radius:14px;box-shadow:0 24px 70px rgba(15,23,42,.24)}
        .employee-modal-header{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;margin-bottom:24px}.employee-modal-header h3{margin:0 0 6px;color:#1e293b;font-size:19px}.employee-modal-header p{margin:0;color:#64748b;font-size:13px}
        .employee-modal-close{width:34px;height:34px;border:0;border-radius:8px;background:#f1f5f9;color:#64748b;font-size:25px;line-height:1;cursor:pointer}
        .employee-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px}.employee-input-group{display:grid;align-content:start;gap:8px;min-width:0}
        .employee-input-group>span{font-size:13px;font-weight:600;color:#334155}.employee-input-group b{color:#dc2626}
        .employee-input-group input{box-sizing:border-box;width:100%;height:43px;padding:0 12px;border:1px solid #dbe2ea;border-radius:8px;background:#fff;color:#1e293b;font:inherit;font-size:13px}
        .employee-input-group input:focus{outline:none;border-color:#60a5fa;box-shadow:0 0 0 3px #dbeafe}.employee-input-group input:disabled{background:#f8fafc;color:#64748b}
        .employee-input-group small{font-size:11px;line-height:1.5;color:#94a3b8}.employee-form-alert{padding:12px 14px;margin-bottom:18px;border:1px solid #fecaca;border-radius:8px;background:#fef2f2;color:#991b1b;font-size:13px}.employee-form-alert ul{margin:7px 0 0;padding-left:20px}
        .employee-modal-actions{display:flex;justify-content:flex-end;gap:9px;margin-top:25px;padding-top:18px;border-top:1px solid #eef2f6}body.employee-modal-open{overflow:hidden}
        @media(max-width:900px){.employee-filters{grid-template-columns:1fr 1fr}.employee-search-field{grid-column:1/-1}.employee-filter-actions{grid-column:1/-1}}
        @media(max-width:640px){.employee-page-heading{align-items:flex-start;flex-direction:column}.employee-page-heading .employee-button{width:100%}.employee-stats{grid-template-columns:1fr}.employee-search-panel{padding:12px}.employee-filters{grid-template-columns:1fr}.employee-search-field,.employee-filter-actions{grid-column:auto}.employee-modal-backdrop{padding:10px}.employee-modal{padding:19px;max-height:calc(100vh - 20px)}.employee-form-grid{grid-template-columns:1fr;gap:15px}.employee-modal-actions>*{flex:1}}
    </style>
    <script>
        (() => {
            const addModal = document.getElementById('employeeModal');
            const actionModal = document.getElementById('employeeActionModal');
            const openAdd = document.getElementById('openEmployeeModal');
            const closeAddButton = document.getElementById('closeEmployeeModal');
            const closeActionButton = document.getElementById('closeEmployeeActionModal');
            let addReturnFocus = null;
            let actionReturnFocus = null;

            const focusableSelector = 'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';
            const focusFirst = modal => {
                const target = modal.querySelector('.employee-modal-close') || modal.querySelector(focusableSelector) || modal.querySelector('[role="dialog"]');
                target?.focus();
            };
            const trapFocus = (event, modal) => {
                if (event.key !== 'Tab' || !modal?.classList.contains('is-open')) return;
                const dialog = modal.querySelector('[role="dialog"]');
                const items = [...dialog.querySelectorAll(focusableSelector)].filter(item => item.getClientRects().length > 0);
                if (!items.length) {
                    event.preventDefault();
                    dialog?.focus();
                    return;
                }
                const first = items[0], last = items[items.length - 1];
                if (event.shiftKey && (document.activeElement === first || !dialog.contains(document.activeElement))) {
                    event.preventDefault(); last.focus();
                } else if (!event.shiftKey && (document.activeElement === last || !dialog.contains(document.activeElement))) {
                    event.preventDefault(); first.focus();
                }
            };
            const restoreFocus = element => {
                if (element?.isConnected) element.focus();
            };
            const closeAdd = () => {
                if (!addModal?.classList.contains('is-open')) return;
                addModal.classList.remove('is-open');
                addModal.setAttribute('aria-hidden', 'true');
                document.body.classList.remove('employee-modal-open');
                restoreFocus(addReturnFocus);
                addReturnFocus = null;
            };
            const closeAction = () => {
                if (!actionModal?.classList.contains('is-open')) return;
                actionModal.classList.remove('is-open');
                actionModal.setAttribute('aria-hidden', 'true');
                document.body.classList.remove('employee-modal-open');
                restoreFocus(actionReturnFocus);
                actionReturnFocus = null;
            };
            const openAction = async (url, title, trigger) => {
                actionReturnFocus = trigger || document.activeElement;
                actionModal.classList.add('is-open');
                actionModal.setAttribute('aria-hidden', 'false');
                document.body.classList.add('employee-modal-open');
                document.getElementById('employeeActionModalTitle').textContent = title;
                document.getElementById('employeeActionModalDescription').textContent = 'Informasi karyawan';
                const content = document.getElementById('employeeActionModalContent');
                content.innerHTML = '<div class="employee-modal-loading" role="status">Memuat...</div>';
                focusFirst(actionModal);
                try {
                    const response = await fetch(url, {headers: {'X-Requested-With': 'XMLHttpRequest'}});
                    if (!response.ok) throw new Error('Gagal memuat data karyawan.');
                    const html = await response.text();
                    const doc = new DOMParser().parseFromString(html, 'text/html');
                    const main = doc.querySelector('.admin-main main.container, main.container, main');
                    if (!main) throw new Error('Konten tidak ditemukan.');
                    content.innerHTML = main.innerHTML;
                    content.querySelectorAll('a[href*="/admin/karyawan/"][href$="/edit"]').forEach(link => {
                        const button = document.createElement('button');
                        button.type = 'button';
                        button.className = 'employee-button employee-button-primary';
                        button.textContent = 'Ubah Data';
                        button.dataset.employeeModalUrl = link.href;
                        button.dataset.modalTitle = 'Ubah Karyawan';
                        link.replaceWith(button);
                    });
                    content.querySelectorAll('script').forEach(old => {
                        const script = document.createElement('script');
                        script.textContent = old.textContent;
                        old.replaceWith(script);
                    });
                    content.querySelectorAll('form').forEach(form => {
                        form.addEventListener('submit', async event => {
                            event.preventDefault();
                            content.querySelector('.employee-modal-inline-error')?.remove();
                            const submit = form.querySelector('[type="submit"]');
                            if (submit) {
                                submit.disabled = true;
                                submit.dataset.originalText = submit.textContent;
                                submit.textContent = 'Menyimpan...';
                            }
                            try {
                                const result = await fetch(form.action, {
                                    method: 'POST',
                                    body: new FormData(form),
                                    headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'}
                                });
                                if (result.ok) {
                                    window.location.reload();
                                    return;
                                }
                                if (result.status === 422) {
                                    const data = await result.json();
                                    const box = document.createElement('div');
                                    box.className = 'employee-modal-inline-error';
                                    box.setAttribute('role', 'alert');
                                    const heading = document.createElement('strong');
                                    heading.textContent = 'Periksa kembali data yang diisi.';
                                    const list = document.createElement('ul');
                                    Object.values(data.errors || {}).flat().forEach(message => {
                                        const item = document.createElement('li');
                                        item.textContent = message;
                                        list.appendChild(item);
                                    });
                                    box.append(heading, list);
                                    form.prepend(box);
                                    box.tabIndex = -1;
                                    box.focus();
                                } else {
                                    throw new Error('Data gagal disimpan. Coba lagi.');
                                }
                            } catch (error) {
                                const box = document.createElement('div');
                                box.className = 'employee-modal-inline-error';
                                box.setAttribute('role', 'alert');
                                box.textContent = error.message;
                                form.prepend(box);
                                box.tabIndex = -1;
                                box.focus();
                            } finally {
                                if (submit) {
                                    submit.disabled = false;
                                    submit.textContent = submit.dataset.originalText;
                                }
                            }
                        });
                    });
                    const status = content.querySelector('#status_kepegawaian');
                    if (status) {
                        const exit = content.querySelector('#exit-details');
                        const suspension = content.querySelector('#suspension-details');
                        const exitInputs = [content.querySelector('#tanggal_keluar'), content.querySelector('#alasan_keluar')];
                        const suspensionInputs = [content.querySelector('#tanggal_mulai_skors'), content.querySelector('#tanggal_akhir_skors'), content.querySelector('#alasan_skors')];
                        const toggle = () => {
                            const leaving = ['Resign', 'Diberhentikan', 'Kontrak Berakhir'].includes(status.value);
                            const suspended = status.value === 'Skors';
                            if (exit) exit.style.display = leaving ? 'grid' : 'none';
                            if (suspension) suspension.style.display = suspended ? 'grid' : 'none';
                            exitInputs.forEach(input => { if (input) input.required = leaving; });
                            suspensionInputs.forEach(input => { if (input) input.required = suspended; });
                        };
                        status.addEventListener('change', toggle);
                        toggle();
                    }
                } catch (error) {
                    content.textContent = '';
                    const box = document.createElement('div');
                    box.className = 'employee-modal-inline-error';
                    box.setAttribute('role', 'alert');
                    box.textContent = error.message;
                    content.appendChild(box);
                    box.tabIndex = -1;
                    box.focus();
                }
            };

            openAdd?.addEventListener('click', () => {
                addReturnFocus = openAdd;
                addModal.classList.add('is-open');
                addModal.setAttribute('aria-hidden', 'false');
                document.body.classList.add('employee-modal-open');
                focusFirst(addModal);
            });
            closeAddButton?.addEventListener('click', closeAdd);
            document.getElementById('cancelEmployeeModal')?.addEventListener('click', closeAdd);
            addModal?.addEventListener('click', event => { if (event.target === addModal) closeAdd(); });
            closeActionButton?.addEventListener('click', closeAction);
            actionModal?.addEventListener('click', event => { if (event.target === actionModal) closeAction(); });
            document.addEventListener('click', event => {
                const button = event.target.closest('[data-employee-modal-url]');
                if (button) openAction(button.dataset.employeeModalUrl, button.dataset.modalTitle || 'Informasi Karyawan', button);
            });
            document.addEventListener('keydown', event => {
                if (event.key === 'Escape') {
                    if (actionModal?.classList.contains('is-open')) closeAction();
                    else if (addModal?.classList.contains('is-open')) closeAdd();
                }
                if (actionModal?.classList.contains('is-open')) trapFocus(event, actionModal);
                else if (addModal?.classList.contains('is-open')) trapFocus(event, addModal);
            });
            @if ($errors->any())
                addReturnFocus = openAdd;
                addModal.classList.add('is-open');
                addModal.setAttribute('aria-hidden', 'false');
                document.body.classList.add('employee-modal-open');
                focusFirst(addModal);
            @endif
        })();
    </script>
@endsection