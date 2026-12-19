<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Pengguna;

class PenggunaSeeder extends Seeder
{
    public function run(): void
    {
        Pengguna::updateOrCreate(
            ['email' => 'adminsimpeka@gmail.com'],
            [
                'nama' => 'Admin SIMPEKA',
                'password' => 'adminsimpeka',
                'role' => 'admin',
            ]
        );

        Pengguna::updateOrCreate(
            ['email' => 'aldowijaya@gmail.com'],
            [
                'nama' => 'Karyawan SIMPEKA',
                'password' => 'aldowijaya123',
                'role' => 'karyawan',
            ]
        );
    }
}
