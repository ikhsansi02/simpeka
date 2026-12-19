<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaturan_lokasi', function (Blueprint $table) {
            $table->id();
            $table->string('nama_lokasi')->default('Kantor Utama');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedInteger('radius_meter')->default(100);
            $table->timestamps();
        });

        DB::table('pengaturan_lokasi')->insert([
            'id' => 1,
            'nama_lokasi' => 'Kantor Utama',
            'radius_meter' => 100,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan_lokasi');
    }
};
