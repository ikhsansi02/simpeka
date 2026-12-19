<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Notifications\Notifiable;
use App\Models\Presensi;
use App\Models\Cuti;

class Pengguna extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'pengguna';

    protected $fillable = [
    'nama',
    'email',
    'password',
    'role',
    'status_akun',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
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
