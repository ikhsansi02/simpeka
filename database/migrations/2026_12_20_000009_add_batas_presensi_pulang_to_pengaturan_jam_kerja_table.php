<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengaturan_jam_kerja', function (Blueprint $table) {
            $table->unsignedInteger('batas_presensi_pulang_menit')
                ->default(60)
                ->after('jam_pulang');
        });
    }

    public function down(): void
    {
        Schema::table('pengaturan_jam_kerja', function (Blueprint $table) {
            $table->dropColumn('batas_presensi_pulang_menit');
        });
    }
};
