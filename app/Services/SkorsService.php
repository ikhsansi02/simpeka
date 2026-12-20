<?php

namespace App\Services;

use App\Models\Pengguna;
use Illuminate\Support\Facades\DB;

class SkorsService
{
    public function aktifkanSkorsSelesai(): int
    {
        $tanggalHariIni = now()->toDateString();
        $waktuSelesai = now()->format('d-m-Y');

        $karyawanIds = Pengguna::query()
            ->where('role', 'karyawan')
            ->where('status_kepegawaian', 'Skors')
            ->whereNotNull('tanggal_akhir_skors')
            ->whereDate('tanggal_akhir_skors', '<', $tanggalHariIni)
            ->pluck('id');

        $jumlahDiaktifkan = 0;

        foreach ($karyawanIds as $karyawanId) {
            DB::transaction(function () use ($karyawanId, $tanggalHariIni, $waktuSelesai, &$jumlahDiaktifkan) {
                $karyawan = Pengguna::query()
                    ->whereKey($karyawanId)
                    ->lockForUpdate()
                    ->first();

                // Cek ulang setelah memperoleh lock agar pemanggilan bersamaan
                // tidak membuat riwayat aktivasi ganda.
                if (
                    ! $karyawan ||
                    $karyawan->role !== 'karyawan' ||
                    $karyawan->status_kepegawaian !== 'Skors' ||
                    ! $karyawan->tanggal_akhir_skors ||
                    $karyawan->tanggal_akhir_skors->toDateString() >= $tanggalHariIni
                ) {
                    return;
                }

                $karyawan->update([
                    'status_kepegawaian' => 'Aktif',
                    'status_akun' => 'Aktif',
                ]);

                $karyawan->riwayatStatusKepegawaian()->create([
                    'status_sebelumnya' => 'Skors',
                    'status_baru' => 'Aktif',
                    'keterangan' => 'Masa skors selesai otomatis pada '.$waktuSelesai.'.',
                    'diubah_oleh' => null,
                ]);

                $jumlahDiaktifkan++;
            });
        }

        return $jumlahDiaktifkan;
    }
}
