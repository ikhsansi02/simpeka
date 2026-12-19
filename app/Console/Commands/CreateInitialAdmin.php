<?php

namespace App\Console\Commands;

use App\Models\Pengguna;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateInitialAdmin extends Command
{
    protected $signature = 'simpeka:admin';

    protected $description = 'Create the initial SIMPEKA administrator from environment configuration';

    public function handle(): int
    {
        $data = config('simpeka.admin');

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150'],
            'password' => ['required', 'string', 'min:12'],
        ]);

        if ($validator->fails()) {
            $this->error('Konfigurasi SIMPEKA_ADMIN_NAME, SIMPEKA_ADMIN_EMAIL, dan SIMPEKA_ADMIN_PASSWORD belum valid.');
            $this->line('Password admin minimal 12 karakter.');

            return self::FAILURE;
        }

        if (Pengguna::where('email', $data['email'])->exists()) {
            $this->error('Email tersebut sudah terdaftar. Tidak ada data yang diubah.');

            return self::FAILURE;
        }

        Pengguna::create([
            'nama' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => 'admin',
            'status_akun' => 'Aktif',
        ]);

        $this->info('Akun admin SIMPEKA berhasil dibuat.');

        return self::SUCCESS;
    }
}
