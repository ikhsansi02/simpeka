<?php

namespace App\Http\Controllers\Karyawan;

use App\Http\Controllers\Controller;
use App\Models\Pengguna;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CutiController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'jenis_cuti' => ['required', 'in:Cuti tahunan,Izin,Sakit,Keperluan mendesak'],
            'tanggal_mulai' => ['required', 'date', 'after_or_equal:today'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'alasan' => ['required', 'string', 'min:5', 'max:2000'],
        ], [
            'tanggal_mulai.after_or_equal' => 'Tanggal mulai tidak boleh sebelum hari ini.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
            'alasan.min' => 'Alasan minimal 5 karakter.',
        ]);

        DB::transaction(function () use ($request, $data) {
            // Lock baris karyawan agar dua pengajuan bersamaan tidak lolos
            // dari pemeriksaan bentrok pada database yang mendukung row-level locking.
            $employee = Pengguna::query()
                ->whereKey($request->user()->id)
                ->lockForUpdate()
                ->firstOrFail();

            $bentrok = $employee->cuti()
                ->whereIn('status', ['Menunggu', 'Disetujui'])
                ->whereDate('tanggal_mulai', '<=', $data['tanggal_selesai'])
                ->whereDate('tanggal_selesai', '>=', $data['tanggal_mulai'])
                ->exists();

            if ($bentrok) {
                throw ValidationException::withMessages([
                    'tanggal_mulai' => 'Tanggal tersebut bertabrakan dengan pengajuan cuti yang masih menunggu atau sudah disetujui.',
                ]);
            }

            $employee->cuti()->create([
                'jenis_cuti' => $data['jenis_cuti'],
                'tanggal_mulai' => $data['tanggal_mulai'],
                'tanggal_selesai' => $data['tanggal_selesai'],
                'alasan' => trim($data['alasan']),
                'status' => 'Menunggu',
                'tanggal_diajukan' => now(),
            ]);
        });

        return redirect()->route('karyawan.cuti.index')
            ->with('success', 'Pengajuan cuti berhasil dikirim dan menunggu persetujuan admin.');
    }
}
