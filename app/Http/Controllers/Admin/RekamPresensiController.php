<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengguna;
use App\Models\Presensi;
use Illuminate\Http\Request;

class RekamPresensiController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'pengguna_id' => ['nullable', 'integer', 'exists:pengguna,id'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
        ]);

        $tanggalSelesai = $filters['tanggal_selesai'] ?? now()->toDateString();
        $tanggalMulai = $filters['tanggal_mulai'] ?? now()->startOfMonth()->toDateString();

        $query = Presensi::query()
            ->with('pengguna')
            ->whereDate('tanggal', '>=', $tanggalMulai)
            ->whereDate('tanggal', '<=', $tanggalSelesai)
            ->when($filters['pengguna_id'] ?? null, fn ($builder, $id) => $builder->where('pengguna_id', $id));

        $ringkasan = [
            'total' => (clone $query)->count(),
            'hadir' => (clone $query)->whereNotNull('waktu_masuk')->count(),
            'terlambat' => (clone $query)->where('menit_terlambat', '>', 0)->count(),
            'tidak_hadir' => (clone $query)->where('status_kehadiran', 'Tidak Hadir')->count(),
            'menit_terlambat' => (clone $query)->sum('menit_terlambat'),
        ];

        $presensi = $query
            ->orderByDesc('tanggal')
            ->orderBy('pengguna_id')
            ->paginate(15)
            ->withQueryString();

        $karyawan = Pengguna::query()
            ->where('role', 'karyawan')
            ->orderBy('nama')
            ->get(['id', 'nama', 'email']);

        $filters = array_merge($filters, [
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_selesai' => $tanggalSelesai,
        ]);

        return view('admin.rekam-presensi.index', compact('presensi', 'karyawan', 'filters', 'ringkasan'));
    }
}
