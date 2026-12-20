<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Pengguna extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'pengguna';

    protected $fillable = [
        'nama',
        'jabatan',
        'email',
        'no_telp',
        'password',
        'role',
        'status_akun',
        'status_kepegawaian',
        'tanggal_keluar',
        'alasan_keluar',
        'tanggal_mulai_skors',
        'tanggal_akhir_skors',
        'alasan_skors',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'tanggal_keluar' => 'date',
            'tanggal_mulai_skors' => 'date',
            'tanggal_akhir_skors' => 'date',
        ];
    }

    public function riwayatSkors()
    {
        return $this->hasMany(RiwayatSkors::class, 'pengguna_id');
    }

    public function riwayatStatusKepegawaian()
    {
        return $this->hasMany(RiwayatStatusKepegawaian::class, 'pengguna_id');
    }

    public function presensi()
    {
        return $this->hasMany(Presensi::class, 'pengguna_id');
    }

    public function cuti()
    {
        return $this->hasMany(Cuti::class, 'pengguna_id');
    }
}
