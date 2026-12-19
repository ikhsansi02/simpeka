@extends('layouts.dashboard')

@section('title', 'Data Karyawan - SIMPEKA')

@section('content')
    <div class="welcome">
        <h2>Data Karyawan</h2>
        <p>Kelola data karyawan yang terdaftar di sistem SIMPEKA.</p>
    </div>

    <div class="panel">
        <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 20px;">
            <h3 style="margin: 0;">Daftar Karyawan</h3>
            <a href="{{ route('admin.karyawan.create') }}"
               style="background: #2563eb; color: white; padding: 10px 16px; border-radius: 8px; text-decoration: none;">
                + Tambah Karyawan
            </a>
        </div>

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
            <table style="width: 100%; border-collapse: collapse; min-width: 820px;">
                <thead>
                    <tr style="background: #f1f5f9; text-align: left;">
                        <th style="padding: 12px;">No.</th>
                        <th style="padding: 12px;">Nama</th>
                        <th style="padding: 12px;">Email</th>
                        <th style="padding: 12px;">Status Kepegawaian</th>
                        <th style="padding: 12px;">Status Akun</th>
                        <th style="padding: 12px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($karyawan as $item)
                        <tr style="border-bottom: 1px solid #e2e8f0;">
                            <td style="padding: 12px;">{{ $karyawan->firstItem() + $loop->index }}</td>
                            <td style="padding: 12px;">{{ $item->nama }}</td>
                            <td style="padding: 12px;">{{ $item->email }}</td>
                            <td style="padding: 12px;">
                                <span style="padding: 5px 10px; border-radius: 20px; background: {{ ($item->status_kepegawaian ?? 'Aktif') === 'Aktif' ? '#dcfce7' : '#fef3c7' }}; color: {{ ($item->status_kepegawaian ?? 'Aktif') === 'Aktif' ? '#166534' : '#92400e' }};">
                                    {{ $item->status_kepegawaian ?? 'Aktif' }}
                                </span>
                                @if ($item->tanggal_keluar)
                                    <small style="display: block; margin-top: 5px; color: #64748b;">
                                        Keluar: {{ $item->tanggal_keluar->format('d/m/Y') }}
                                    </small>
                                @endif
                            </td>
                            <td style="padding: 12px;">
                                <span style="padding: 5px 10px; border-radius: 20px; background: {{ $item->status_akun === 'Aktif' ? '#dcfce7' : '#fee2e2' }}; color: {{ $item->status_akun === 'Aktif' ? '#166534' : '#991b1b' }};">
                                    {{ $item->status_akun }}
                                </span>
                            </td>
                            <td style="padding: 12px; white-space: nowrap;">
                                <a href="{{ route('admin.karyawan.edit', $item->id) }}"
                                   style="color: #2563eb; text-decoration: none; margin-right: 10px;">Edit</a>
                                <form action="{{ route('admin.karyawan.destroy', $item->id) }}" method="POST"
                                      style="display: inline;"
                                      onsubmit="return confirm('Yakin ingin menonaktifkan akun karyawan ini? Riwayat tetap tersimpan.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            style="background: #dc2626; color: white; border: none; padding: 6px 10px; border-radius: 6px; cursor: pointer;">
                                        Nonaktifkan
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="padding: 24px; text-align: center; color: #64748b;">
                                Belum ada data karyawan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div style="margin-top: 20px;">
            {{ $karyawan->links() }}
        </div>
    </div>
@endsection
