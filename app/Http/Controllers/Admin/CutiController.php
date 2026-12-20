<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cuti;
use App\Models\Pengguna;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CutiController extends Controller
{
    public function index()
    {
        abort_unless(auth()->user()?->role === 'admin', 403);

        $cuti = Cuti::with('pengguna')
            ->orderByDesc('tanggal_diajukan')
            ->paginate(10);

        return view('admin.cuti.index', compact('cuti'));
    }

    public function updateStatus(Request $request, Cuti $cuti)
    {
        abort_unless(auth()->user()?->role === 'admin', 403);

        if ($cuti->status !== 'Menunggu') {
            throw ValidationException::withMessages([
                'status' => 'Pengajuan cuti ini sudah ditinjau dan tidak dapat diubah lagi.',
            ]);
        }

        $validated = $request->validate([
            'status' => ['required', 'in:Disetujui,Ditolak'],
            'catatan_admin' => ['nullable', 'string', 'max:5000'],
        ]);

        DB::transaction(function () use ($cuti, $validated) {
            // Gunakan urutan lock yang sama dengan pengajuan cuti dan verifikasi Tidak Hadir:
            // kunci karyawan lebih dulu agar perubahan status cuti tersinkronisasi.
            Pengguna::query()
                ->whereKey($cuti->pengguna_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedCuti = Cuti::query()
                ->lockForUpdate()
                ->findOrFail($cuti->id);

            if ($lockedCuti->status !== 'Menunggu') {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan cuti ini sudah ditinjau dan tidak dapat diubah lagi.',
                ]);
            }

            $lockedCuti->update([
                'status' => $validated['status'],
                'catatan_admin' => $validated['catatan_admin'] ?? null,
                'id_peninjau' => auth()->id(),
                'tanggal_ditinjau' => now(),
            ]);
        });

        return redirect()
            ->route('admin.cuti.index')
            ->with('success', 'Status pengajuan cuti berhasil diperbarui.');
    }
}
