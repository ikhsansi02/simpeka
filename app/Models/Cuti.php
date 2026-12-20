<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Cuti extends Model
{
    use HasFactory;

    protected $table = 'cuti';

    protected $fillable = [
        'pengguna_id',
        'jenis_cuti',
        'id_peninjau',
        'tanggal_mulai',
        'tanggal_selesai',
        'alasan',
        'status',
        'catatan_admin',
        'tanggal_diajukan',
        'tanggal_ditinjau',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'tanggal_diajukan' => 'datetime',
            'tanggal_ditinjau' => 'datetime',
        ];
    }

    public function pengguna()
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id');
    }

    public function peninjau()
    {
        return $this->belongsTo(Pengguna::class, 'id_peninjau');
    }
}
