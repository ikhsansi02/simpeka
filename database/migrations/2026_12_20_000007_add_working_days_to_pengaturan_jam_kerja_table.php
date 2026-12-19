<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengaturan_jam_kerja', function (Blueprint $table) {
            $table->json('hari_kerja')->nullable()->after('zona_waktu');
        });
    }

    public function down(): void
    {
        Schema::table('pengaturan_jam_kerja', function (Blueprint $table) {
            $table->dropColumn('hari_kerja');
        });
    }
};
