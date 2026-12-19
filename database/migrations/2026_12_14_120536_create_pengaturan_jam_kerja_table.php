<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaturan_jam_kerja', function (Blueprint $table) {
            $table->id();
            $table->string('nama_pengaturan');
            $table->time('jam_masuk');
            $table->time('jam_pulang');
            $table->unsignedInteger('toleransi_menit')->default(0);
            $table->string('zona_waktu', 50)->default('Asia/Jakarta');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan_jam_kerja');
    }
};
