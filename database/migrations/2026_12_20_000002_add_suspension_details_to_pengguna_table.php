<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengguna', function (Blueprint $table) {
            $table->date('tanggal_mulai_skors')->nullable()->after('alasan_keluar');
            $table->date('tanggal_akhir_skors')->nullable()->after('tanggal_mulai_skors');
            $table->text('alasan_skors')->nullable()->after('tanggal_akhir_skors');
        });
    }

    public function down(): void
    {
        Schema::table('pengguna', function (Blueprint $table) {
            $table->dropColumn([
                'tanggal_mulai_skors',
                'tanggal_akhir_skors',
                'alasan_skors',
            ]);
        });
    }
};
