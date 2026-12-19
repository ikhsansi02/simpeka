<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cuti', function (Blueprint $table) {
            $table->id();

            $table->foreignId('pengguna_id')
                ->constrained('pengguna')
                ->cascadeOnDelete();

            $table->foreignId('id_peninjau')
                ->nullable()
                ->constrained('pengguna')
                ->nullOnDelete();

            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');

            $table->text('alasan');

            $table->string('status', 20)
                ->default('Menunggu');

            $table->text('catatan_admin')->nullable();

            $table->dateTime('tanggal_diajukan');
            $table->dateTime('tanggal_ditinjau')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cuti');
    }
};
