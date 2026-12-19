<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('presensi', function (Blueprint $table) {
            $table->id();

            $table->foreignId('pengguna_id')
                ->constrained('pengguna')
                ->cascadeOnDelete();

            $table->foreignId('pengaturan_jam_kerja_id')
                ->constrained('pengaturan_jam_kerja')
                ->restrictOnDelete();

            $table->date('tanggal');

            $table->dateTime('waktu_masuk');
            $table->dateTime('waktu_pulang')->nullable();

            $table->decimal('latitude_masuk', 10, 7);
            $table->decimal('longitude_masuk', 10, 7);

            $table->decimal('latitude_pulang', 10, 7)->nullable();
            $table->decimal('longitude_pulang', 10, 7)->nullable();

            $table->string('status_kehadiran', 20)
                ->default('Hadir');

            $table->unsignedInteger('menit_terlambat')
                ->default(0);

            $table->timestamps();

            $table->unique(['pengguna_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('presensi');
    }
};
