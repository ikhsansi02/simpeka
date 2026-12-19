<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Backfill aman untuk database yang sudah lebih dulu menjalankan
        // migration riwayat skors versi awal.
        DB::table('pengguna')
            ->where('role', 'karyawan')
            ->whereNotNull('tanggal_mulai_skors')
            ->whereNotNull('tanggal_akhir_skors')
            ->whereNotNull('alasan_skors')
            ->orderBy('id')
            ->get(['id', 'tanggal_mulai_skors', 'tanggal_akhir_skors', 'alasan_skors'])
            ->each(function ($employee) {
                $alreadyRecorded = DB::table('riwayat_skors')
                    ->where('pengguna_id', $employee->id)
                    ->where('tanggal_mulai', $employee->tanggal_mulai_skors)
                    ->where('tanggal_akhir', $employee->tanggal_akhir_skors)
                    ->where('alasan', $employee->alasan_skors)
                    ->exists();

                if (! $alreadyRecorded) {
                    DB::table('riwayat_skors')->insert([
                        'pengguna_id' => $employee->id,
                        'tanggal_mulai' => $employee->tanggal_mulai_skors,
                        'tanggal_akhir' => $employee->tanggal_akhir_skors,
                        'alasan' => $employee->alasan_skors,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            });
    }

    public function down(): void
    {
        // Data riwayat tidak dihapus agar rollback tidak menghilangkan catatan.
    }
};
