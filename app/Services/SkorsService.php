<?php

namespace App\Services;

use App\Models\Pengguna;
use Illuminate\Support\Facades\DB;

class SkorsService
{
    public function aktifkanSkorsSelesai(): int
    {
        $karyawanSelesaiSkors = Pengguna::query()
            ->where('role', 'karyawan')
            ->where('status_kepegawaian', 'Skors')
            ->whereNotNull('tanggal_akhir_skors')
            ->whereDate('tanggal_akhir_skors', '<', now()->toDateString())
            ->get();

        foreach ($karyawanSelesaiSkors as $karyawan) {
            DB::transaction(function () use ($karyawan) {
                $karyawan->riwayatStatusKepegawaian()->create([
                    'status_sebelumnya' => 'Skors',
                    'status_baru' => 'Aktif',
                    'keterangan' => 'Masa skors selesai otomatis pada '.now()->format('d-m-Y').'.',
                    'diubah_oleh' => null,
                ]);

                $karyawan->update([
                    'status_kepegawaian' => 'Aktif',
                    'status_akun' => 'Aktif',
                ]);
            });
        }

        return $karyawanSelesaiSkors->count();
    }
}
