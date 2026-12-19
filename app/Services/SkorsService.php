<?php

namespace App\Services;

use App\Models\Pengguna;

class SkorsService
{
    public function aktifkanSkorsSelesai(): int
    {
        return Pengguna::query()
            ->where('role', 'karyawan')
            ->where('status_kepegawaian', 'Skors')
            ->whereNotNull('tanggal_akhir_skors')
            ->whereDate('tanggal_akhir_skors', '<', now()->toDateString())
            ->update([
                'status_kepegawaian' => 'Aktif',
                'status_akun' => 'Aktif',
            ]);
    }
}
