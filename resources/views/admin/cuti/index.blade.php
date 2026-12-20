@extends('layouts.dashboard')

@section('title', 'Pengajuan Cuti - SIMPEKA')

@section('content')
    <header class="page-intro">
        <h1>Pengajuan Cuti</h1>
        <p>Kelola dan tinjau permohonan cuti yang diajukan oleh karyawan.</p>
    </header>

    <link rel="stylesheet" href="{{ asset('css/admin-cuti.css') }}">

    <div class="panel admin-cuti-panel">
        <h3 class="admin-cuti-heading">Daftar Pengajuan Cuti</h3>

        @if (session('success'))
            <div class="admin-cuti-alert admin-cuti-alert--success">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="admin-cuti-alert admin-cuti-alert--error">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="admin-cuti-table-wrap">
            <table class="admin-cuti-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Karyawan</th>
                        <th>Tanggal Pengajuan</th>
                        <th>Mulai Cuti</th>
                        <th>Selesai Cuti</th>
                        <th>Jenis Cuti</th>
                        <th>Alasan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($cuti as $item)
                        <tr>
                            <td>{{ $cuti->firstItem() + $loop->index }}</td>
                            <td>{{ $item->pengguna?->nama ?? 'Pengguna tidak ditemukan' }}</td>
                            <td class="admin-cuti-nowrap">{{ $item->tanggal_diajukan?->format('d-m-Y H:i') ?? '-' }}</td>
                            <td class="admin-cuti-nowrap">{{ $item->tanggal_mulai?->format('d-m-Y') ?? '-' }}</td>
                            <td class="admin-cuti-nowrap">{{ $item->tanggal_selesai?->format('d-m-Y') ?? '-' }}</td>
                            <td class="admin-cuti-nowrap">{{ $item->jenis_cuti ?? "Cuti tahunan" }}</td>
                            <td class="admin-cuti-reason">{{ $item->alasan }}</td>
                            <td>
                                <span @class([
                                    'admin-cuti-status',
                                    'admin-cuti-status--approved' => $item->status === 'Disetujui',
                                    'admin-cuti-status--rejected' => $item->status === 'Ditolak',
                                    'admin-cuti-status--pending' => !in_array($item->status, ['Disetujui', 'Ditolak'], true),
                                ])>
                                    {{ $item->status }}
                                </span>
                            </td>
                            <td>
                                @if ($item->status === 'Menunggu')
                                    <form action="{{ route('admin.cuti.updateStatus', $item->id) }}" method="POST" class="admin-cuti-review-form">
                                        @csrf
                                        @method('PUT')

                                        <textarea
                                            name="catatan_admin"
                                            rows="2"
                                            placeholder="Catatan admin (opsional)"
                                            maxlength="5000"
                                        ></textarea>

                                        <div class="admin-cuti-actions">
                                            <button type="submit" name="status" value="Disetujui" class="admin-cuti-button admin-cuti-button--approve">
                                                Setujui
                                            </button>
                                            <button type="submit" name="status" value="Ditolak" class="admin-cuti-button admin-cuti-button--reject">
                                                Tolak
                                            </button>
                                        </div>
                                    </form>
                                @else
                                    <span class="admin-cuti-reviewed">Sudah ditinjau</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="admin-cuti-empty">
                                Belum ada pengajuan cuti dari karyawan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="admin-cuti-pagination">
            {{ $cuti->links() }}
        </div>
    </div>
@endsection
