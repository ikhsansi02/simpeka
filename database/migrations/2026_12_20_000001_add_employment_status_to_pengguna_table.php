<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengguna', function (Blueprint $table) {
            $table->string('status_kepegawaian', 30)->default('Aktif')->after('status_akun');
            $table->date('tanggal_keluar')->nullable()->after('status_kepegawaian');
            $table->text('alasan_keluar')->nullable()->after('tanggal_keluar');
        });
    }

    public function down(): void
    {
        Schema::table('pengguna', function (Blueprint $table) {
            $table->dropColumn(['status_kepegawaian', 'tanggal_keluar', 'alasan_keluar']);
        });
    }
};
