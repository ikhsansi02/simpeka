@extends('layouts.dashboard')

@section('title', 'Pengajuan Cuti - SIMPEKA')

@section('content')
    <header class="page-intro">
        <h1>Pengajuan Cuti</h1>
        <p>Kelola dan tinjau permohonan cuti yang diajukan oleh karyawan.</p>
    </header>

    <div class="panel">
        <h3 style="margin-top: 0; margin-bottom: 20px;">
            Daftar Pengajuan Cuti
        </h3>

        @if (session('success'))
            <div style="padding: 12px; margin-bottom: 16px; background: #dcfce7; color: #166534; border-radius: 8px;">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div style="padding: 12px; margin-bottom: 16px; background: #fee2e2; color: #991b1b; border-radius: 8px;">
                <ul style="margin: 0; padding-left: 20px;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; min-width: 950px;">
                <thead>
                    <tr style="background: #f1f5f9; text-align: left;">
                        <th style="padding: 12px;">No.</th>
                        <th style="padding: 12px;">Nama Karyawan</th>
                        <th style="padding: 12px;">Tanggal Pengajuan</th>
                        <th style="padding: 12px;">Mulai Cuti</th>
                        <th style="padding: 12px;">Selesai Cuti</th>
                        <th style="padding: 12px;">Jenis Cuti</th>
                        <th style="padding: 12px;">Alasan</th>
                        <th style="padding: 12px;">Status</th>
                        <th style="padding: 12px;">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($cuti as $item)
                        <tr style="border-bottom: 1px solid #e2e8f0;">
                            <td style="padding: 12px;">
                                {{ $cuti->firstItem() + $loop->index }}
                            </td>

                            <td style="padding: 12px;">
                                {{ $item->pengguna?->nama ?? 'Pengguna tidak ditemukan' }}
                            </td>

                            <td style="padding: 12px; white-space: nowrap;">
                                {{ $item->tanggal_diajukan?->format('d-m-Y H:i') ?? '-' }}
                            </td>

                            <td style="padding: 12px; white-space: nowrap;">
                                {{ $item->tanggal_mulai?->format('d-m-Y') ?? '-' }}
                            </td>

                            <td style="padding: 12px; white-space: nowrap;">
                                {{ $item->tanggal_selesai?->format('d-m-Y') ?? '-' }}
                            </td>

                            <td style="padding: 12px; white-space: nowrap;">
                                {{ $item->jenis_cuti ?? "Cuti tahunan" }}
                            </td>

                            <td style="padding: 12px; max-width: 200px;">
                                {{ $item->alasan }}
                            </td>

                            <td style="padding: 12px;">
                                <span style="display: inline-block; padding: 5px 10px; border-radius: 20px; white-space: nowrap;
                                    background: {{ $item->status === 'Disetujui' ? '#dcfce7' : ($item->status === 'Ditolak' ? '#fee2e2' : '#fef3c7') }};
                                    color: {{ $item->status === 'Disetujui' ? '#166534' : ($item->status === 'Ditolak' ? '#991b1b' : '#92400e') }};">
                                    {{ $item->status }}
                                </span>
                            </td>

                            <td style="padding: 12px;">
                                @if ($item->status === 'Menunggu')
                                    <form action="{{ route('admin.cuti.updateStatus', $item->id) }}"
                                          method="POST">
                                        @csrf
                                        @method('PUT')

                                        <textarea
                                            name="catatan_admin"
                                            rows="2"
                                            placeholder="Catatan admin (opsional)"
                                            maxlength="5000"
                                            style="width: 180px; padding: 8px; border: 1px solid #cbd5e1; border-radius: 6px; margin-bottom: 8px;"
                                        ></textarea>

                                        <div style="display: flex; gap: 6px;">
                                            <button
                                                type="submit"
                                                name="status"
                                                value="Disetujui"
                                                style="background: #16a34a; color: white; border: none; padding: 7px 10px; border-radius: 6px; cursor: pointer;"
                                            >
                                                Setujui
                                            </button>

                                            <button
                                                type="submit"
                                                name="status"
                                                value="Ditolak"
                                                style="background: #dc2626; color: white; border: none; padding: 7px 10px; border-radius: 6px; cursor: pointer;"
                                            >
                                                Tolak
                                            </button>
                                        </div>
                                    </form>
                                @else
                                    <span style="color: #64748b;">
                                        Sudah ditinjau
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" style="padding: 24px; text-align: center; color: #64748b;">
                                Belum ada pengajuan cuti dari karyawan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div style="margin-top: 20px;">
            {{ $cuti->links() }}
        </div>
    </div>
@endsection
