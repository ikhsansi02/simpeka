<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('presensi', function (Blueprint $table) {
            $table->dateTime('waktu_masuk')->nullable()->change();
            $table->decimal('latitude_masuk', 10, 7)->nullable()->change();
            $table->decimal('longitude_masuk', 10, 7)->nullable()->change();

            $table->foreignId('diverifikasi_oleh')
                ->nullable()
                ->after('menit_terlambat')
                ->constrained('pengguna')
                ->nullOnDelete();

            $table->dateTime('diverifikasi_pada')->nullable()->after('diverifikasi_oleh');
            $table->text('catatan_verifikasi')->nullable()->after('diverifikasi_pada');
        });
    }

    public function down(): void
    {
        Schema::table('presensi', function (Blueprint $table) {
            $table->dropConstrainedForeignId('diverifikasi_oleh');
            $table->dropColumn(['diverifikasi_pada', 'catatan_verifikasi']);

            $table->dateTime('waktu_masuk')->nullable(false)->change();
            $table->decimal('latitude_masuk', 10, 7)->nullable(false)->change();
            $table->decimal('longitude_masuk', 10, 7)->nullable(false)->change();
        });
    }
};
