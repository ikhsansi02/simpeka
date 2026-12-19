<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_status_kepegawaian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengguna_id')->constrained('pengguna')->cascadeOnDelete();
            $table->string('status_sebelumnya', 30)->nullable();
            $table->string('status_baru', 30);
            $table->text('keterangan')->nullable();
            $table->foreignId('diubah_oleh')->nullable()->constrained('pengguna')->nullOnDelete();
            $table->timestamps();

            $table->index(['pengguna_id', 'created_at']);
        });

        // Catat status saat fitur riwayat pertama kali diaktifkan sebagai titik awal.
        DB::table('pengguna')
            ->where('role', 'karyawan')
            ->orderBy('id')
            ->get(['id', 'status_kepegawaian'])
            ->each(function ($employee) {
                DB::table('riwayat_status_kepegawaian')->insert([
                    'pengguna_id' => $employee->id,
                    'status_sebelumnya' => null,
                    'status_baru' => $employee->status_kepegawaian ?: 'Aktif',
                    'keterangan' => 'Status awal saat pencatatan riwayat diaktifkan.',
                    'diubah_oleh' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_status_kepegawaian');
    }
};
