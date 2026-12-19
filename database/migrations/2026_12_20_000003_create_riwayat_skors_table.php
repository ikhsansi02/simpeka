<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_skors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengguna_id')->constrained('pengguna')->cascadeOnDelete();
            $table->date('tanggal_mulai');
            $table->date('tanggal_akhir');
            $table->text('alasan');
            $table->timestamps();

            $table->index(['pengguna_id', 'tanggal_mulai']);
        });

        // Migrasikan catatan skors lama, termasuk karyawan yang sudah aktif kembali.
        DB::table('pengguna')
            ->where('role', 'karyawan')
            ->whereNotNull('tanggal_mulai_skors')
            ->whereNotNull('tanggal_akhir_skors')
            ->whereNotNull('alasan_skors')
            ->orderBy('id')
            ->get(['id', 'tanggal_mulai_skors', 'tanggal_akhir_skors', 'alasan_skors'])
            ->each(function ($employee) {
                DB::table('riwayat_skors')->insert([
                    'pengguna_id' => $employee->id,
                    'tanggal_mulai' => $employee->tanggal_mulai_skors,
                    'tanggal_akhir' => $employee->tanggal_akhir_skors,
                    'alasan' => $employee->alasan_skors,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_skors');
    }
};
